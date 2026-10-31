<?php

/**
 * POST /backend/api/catalog-analyze.php   (multipart/form-data, field "photo")
 *
 * First step of adding a NEW coin to the catalog (e.g. a commemorative that just came out):
 * keeps the image as "pending" and asks Gemini what coin it is, to fill in the form.
 * Nothing is saved in the catalog yet: that is catalog.php, after I check the data.
 *
 * Response:
 * {
 *   "token": "...",                 // pending image, needed to save the coin
 *   "suggestion": {                 // what Gemini read, or null when it could not help
 *     "type": "2euro", "country_code": "GR", "year": 2027,
 *     "is_commemorative": true, "title": "..."
 *   },
 *   "message": "..."                // why there is no suggestion (optional)
 * }
 */

require __DIR__ . '/../lib/api.php';
require __DIR__ . '/../lib/catalog.php';
require __DIR__ . '/../lib/uploads.php';
require __DIR__ . '/../lib/gemini.php';

// Gemini may need some seconds, and a second look after cutting the coin out
set_time_limit(120);

requireMethod('POST');

try {
    $photo = savePendingPhoto($_FILES['photo'] ?? null);
} catch (RuntimeException $e) {
    jsonError($e->getMessage(), 422);
}

$result = ['token' => $photo['token'], 'suggestion' => null];

try {
    $ai = identifyCoin($photo['path']);

    // When the coin is small in the picture, cut it out (also gives a nicer catalog image)
    $cropPath = $ai['is_coin'] ? cropCoin($photo['path'], $ai['box_2d']) : null;

    if ($cropPath) {
        $ai = identifyCoin($cropPath);
    }
} catch (RuntimeException $e) {
    // Without Gemini the form is simply filled in by hand
    jsonResponse($result + ['message' => 'The coin could not be recognised automatically: ' . $e->getMessage()]);
}

if (!$ai['is_coin']) {
    jsonResponse($result + ['message' => 'This does not look like a euro coin. You can still fill in the data by hand.']);
}

$result['suggestion'] = [
    'type'             => categoryOfCents($ai['value_cents']),
    'country_code'     => $ai['country_code'],
    'year'             => $ai['year'],
    'is_commemorative' => (bool)$ai['is_commemorative'],
    'title'            => $ai['description'],
];

jsonResponse($result);
