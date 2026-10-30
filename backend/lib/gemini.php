<?php

/**
 * Minimal Gemini API client (plain cURL, no external libraries)
 * used to recognise euro coins from photos.
 */

// Tried in this order: when a model is overloaded or too slow the next one is used
const GEMINI_MODELS = ['gemini-3.5-flash', 'gemini-3.5-flash-lite', 'gemini-3.1-flash-lite'];
const GEMINI_ENDPOINT = 'https://generativelanguage.googleapis.com/v1beta/models/';

/**
 * Sends one request to Gemini and returns the JSON object it answered with.
 *
 * @param array $parts  Gemini "parts": ['text' => ...] or ['inline_data' => [...]]
 * @param array $schema JSON schema the answer must follow
 * @throws RuntimeException when the request fails or the answer is not valid JSON
 */
function geminiRequest(array $parts, array $schema)
{
    $secrets = require __DIR__ . '/../config/secrets.php';

    $body = [
        'contents' => [['role' => 'user', 'parts' => $parts]],
        'generationConfig' => [
            'responseMimeType' => 'application/json',
            'responseSchema'   => $schema,
            // recognising a coin needs little reasoning; keeps answers fast and cheap
            'thinkingConfig'   => ['thinkingLevel' => 'low'],
        ],
    ];

    $data = null;
    $lastError = 'no model available';

    foreach (GEMINI_MODELS as $model) {
        try {
            $data = geminiCall($model, $body, $secrets['gemini_api_key']);
            break;
        } catch (GeminiBusyException $e) {
            // overloaded or timed out: try the next model
            $lastError = $e->getMessage();
        }
    }

    if ($data === null) {
        throw new RuntimeException('Gemini is busy right now, please try again (' . $lastError . ')');
    }

    // The answer is the text of the last part (earlier parts may be thoughts)
    $answerParts = $data['candidates'][0]['content']['parts'] ?? [];
    $text = $answerParts ? end($answerParts)['text'] ?? '' : '';
    $answer = json_decode($text, true);

    if (!is_array($answer)) {
        throw new RuntimeException('Gemini returned an unreadable answer');
    }

    return $answer;
}

/**
 * Thrown when a model is temporarily unavailable, so another model can be tried.
 */
class GeminiBusyException extends RuntimeException
{
}

/**
 * Calls one model and returns the decoded response.
 *
 * @throws GeminiBusyException on timeouts, rate limits and server overload
 * @throws RuntimeException    on any other error (bad request, wrong key...)
 */
function geminiCall($model, array $body, $apiKey)
{
    $curl = curl_init(GEMINI_ENDPOINT . $model . ':generateContent');
    curl_setopt_array($curl, [
        CURLOPT_POST           => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 30,
        CURLOPT_HTTPHEADER     => [
            'Content-Type: application/json',
            // key in a header, not in the URL, so it never ends up in logs
            'x-goog-api-key: ' . $apiKey,
        ],
        CURLOPT_POSTFIELDS     => json_encode($body),
    ]);

    $response = curl_exec($curl);
    $status = curl_getinfo($curl, CURLINFO_HTTP_CODE);
    $error = curl_error($curl);

    if ($response === false) {
        throw new GeminiBusyException($model . ': ' . $error);
    }

    $data = json_decode($response, true);

    if ($status === 429 || $status >= 500) {
        throw new GeminiBusyException($model . ': HTTP ' . $status);
    }

    if ($status !== 200) {
        $message = $data['error']['message'] ?? 'HTTP ' . $status;
        throw new RuntimeException('Gemini error: ' . $message);
    }

    return $data;
}

/**
 * Builds an inline image part from a file on disk.
 */
function geminiImagePart($path)
{
    return [
        'inline_data' => [
            'mime_type' => mime_content_type($path),
            'data'      => base64_encode(file_get_contents($path)),
        ],
    ];
}

/**
 * Step 1: reads value, country and year from the photo of a coin.
 *
 * @return array ['is_coin', 'value_cents', 'country_code', 'year', 'is_commemorative', 'description']
 */
function identifyCoin($photoPath)
{
    $prompt = <<<TEXT
You are an expert in euro coins. Look at the photo and identify the coin.
- is_coin: false if the photo does not show a euro coin.
- value_cents: 200 for 2 euro, 100 for 1 euro, 50, 20, 10, 5, 2 or 1 for cents.
  The 2 euro coin has a silver outer ring and a gold centre; the 1 euro coin has a gold outer ring and a silver centre.
  Many countries use the same design on both, so look carefully at the colours of the ring and the centre.
- country_code: ISO 3166-1 alpha-2 code of the issuing country (GR for Greece, DE for Germany, VA for Vatican City...).
  If the photo shows the common side (map of Europe) the country cannot be known: use null.
- year: the minting year if it is readable, otherwise null.
- is_commemorative: true only for 2 euro commemorative coins.
- description: one short English sentence describing the design. Describe only what you can see, do not guess.
- box_2d: where the coin is in the photo, as [ymin, xmin, ymax, xmax] scaled to 0-1000.
TEXT;

    $schema = [
        'type' => 'object',
        'properties' => [
            'is_coin'          => ['type' => 'boolean'],
            'value_cents'      => ['type' => 'integer', 'nullable' => true],
            'country_code'     => ['type' => 'string', 'nullable' => true],
            'year'             => ['type' => 'integer', 'nullable' => true],
            'is_commemorative' => ['type' => 'boolean'],
            'description'      => ['type' => 'string'],
            'box_2d'           => ['type' => 'array', 'items' => ['type' => 'integer'], 'nullable' => true],
        ],
        'required' => ['is_coin', 'value_cents', 'country_code', 'year', 'is_commemorative', 'description', 'box_2d'],
    ];

    $coin = geminiRequest([geminiImagePart($photoPath), ['text' => $prompt]], $schema);

    // Models sometimes answer "gr" instead of "GR"
    if (!empty($coin['country_code'])) {
        $coin['country_code'] = strtoupper($coin['country_code']);
    }

    return $coin;
}

/**
 * Step 2: compares the photo with the catalog coins of its country and value,
 * and returns the best matches, best first.
 *
 * @param string $photoPath   the user's photo
 * @param array  $candidates  [['path' => catalog image, 'label' => e.g. "2015 Issue 2"], ...]
 * @param string $description what step 1 saw on the coin, as a hint
 * @return array [['index' => position in $candidates, 'confidence' => 0-100], ...] (at most 3)
 */
function rankMatchingCoins($photoPath, array $candidates, $description = '')
{
    $parts = [
        ['text' => 'PHOTO of the coin to identify (it may be blurry, small in the frame or held in a hand):'],
        geminiImagePart($photoPath),
    ];

    foreach ($candidates as $index => $candidate) {
        $parts[] = ['text' => "CANDIDATE $index ({$candidate['label']}):"];
        $parts[] = geminiImagePart($candidate['path']);
    }

    $parts[] = ['text' => "A first look at the photo described it as: \"$description\"
"
        . 'Which candidates show the same national side design as the coin in the PHOTO? '
        . 'Compare the main motif (building, portrait, symbol), its layout and the inscriptions, '
        . 'not the colour, wear or lighting. '
        . 'Return up to 3 candidates, best match first, each with your confidence (0-100). '
        . 'Return an empty list if none of them matches.'];

    $schema = [
        'type' => 'object',
        'properties' => [
            'matches' => [
                'type' => 'array',
                'items' => [
                    'type' => 'object',
                    'properties' => [
                        'index'      => ['type' => 'integer'],
                        'confidence' => ['type' => 'integer'],
                    ],
                    'required' => ['index', 'confidence'],
                ],
            ],
        ],
        'required' => ['matches'],
    ];

    $answer = geminiRequest($parts, $schema);

    // Keep only valid, distinct indexes
    $matches = [];

    foreach ($answer['matches'] as $match) {
        if (isset($candidates[$match['index']]) && !isset($matches[$match['index']])) {
            $matches[$match['index']] = [
                'index'      => $match['index'],
                'confidence' => max(0, min(100, (int)$match['confidence'])),
            ];
        }
    }

    return array_slice(array_values($matches), 0, 3);
}
