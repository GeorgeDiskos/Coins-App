<?php

/**
 * POST /backend/api/identify.php   (multipart/form-data, field "photo")
 *
 * Recognises the coin in the photo and returns the coins of the catalog it could be.
 * The photo is kept as "pending" until the user confirms it with collection.php.
 *
 * Response:
 * {
 *   "status": "found" | "choose" | "common_side" | "not_a_coin" | "unknown",
 *   "token": "...",              // pending photo, needed to add the coin
 *   "ai": {...},                 // what Gemini read from the photo
 *   "suggested_id": 12 | null,   // best matching catalog coin
 *   "confidence": 0-100 | null,
 *   "candidates": [              // best matches first (with "confidence"),
 *     {id, image, label, sub, country, value, owned, confidence}, ...   // then all other coins of
 *   ]                                                                   // the same country and value
 *                                                                       // (1 and 2 euro together)
 * }
 */

require __DIR__ . '/../lib/api.php';
require __DIR__ . '/../lib/catalog.php';
require __DIR__ . '/../lib/uploads.php';
require __DIR__ . '/../lib/gemini.php';

// Gemini may need some seconds, and the comparison is a second call
set_time_limit(120);

// Countries have at most ~45 coins of one value, all compared in a single request.
// Above this (should never happen) the list is narrowed first.
const MAX_COMPARED_CANDIDATES = 60;

// Below this confidence the best match is shown, but the user is asked to choose
const MIN_FOUND_CONFIDENCE = 60;

requireMethod('POST');
$pdo = database();

try {
    $photo = savePendingPhoto($_FILES['photo'] ?? null);
    $ai = identifyCoin($photo['path']);

    // When the coin is small in the photo, cut it out and look again at the details
    $cropPath = $ai['is_coin'] ? cropCoin($photo['path'], $ai['box_2d']) : null;

    if ($cropPath) {
        $photo['path'] = $cropPath;
        $ai = identifyCoin($cropPath);
        $ai['cropped'] = true;
    }
} catch (RuntimeException $e) {
    jsonError($e->getMessage(), 422);
}

$result = [
    'token'        => $photo['token'],
    'ai'           => $ai,
    'suggested_id' => null,
    'confidence'   => null,
    'candidates'   => [],
];

if (!$ai['is_coin']) {
    jsonResponse(['status' => 'not_a_coin'] + $result);
}

$type = categoryOfCents($ai['value_cents']);

if (!$type) {
    jsonResponse(['status' => 'unknown'] + $result);
}

// The common side (map of Europe) is the same for every country
if (empty($ai['country_code'])) {
    jsonResponse(['status' => 'common_side'] + $result);
}

// Many countries use the same design on 1 and 2 euro, and only the colours of ring and centre
// tell them apart, which a poor photo can get wrong: for these two values both are compared
$values = in_array($type, ['1euro', '2euro'], true)
    ? [CATEGORIES['2euro']['value'], CATEGORIES['1euro']['value']]
    : [CATEGORIES[$type]['value']];

// All catalog coins of this country and value(s)
$placeholders = implode(',', array_fill(0, count($values), '?'));
$query = $pdo->prepare(
    "SELECT cc.id, cc.nominal_value, cc.year, cc.issue_number, cc.is_commemorative, cc.title, cc.image_path,
            co.name AS country,
            EXISTS (SELECT 1 FROM coins c WHERE c.catalog_id = cc.id) AS owned
     FROM catalog_coins cc
     JOIN countries co ON co.id = cc.country_id
     WHERE co.code = ? AND cc.nominal_value IN ($placeholders)"
);
$query->execute(array_merge([$ai['country_code']], $values));
$candidates = array_map('withDisplayInfo', $query->fetchAll());

if (!$candidates) {
    jsonResponse(['status' => 'unknown'] + $result);
}

// The value Gemini read first, then the same order as the coins page
usort($candidates, function ($a, $b) use ($type) {
    return [$a['type'] !== $type, $a['info']['order']] <=> [$b['type'] !== $type, $b['info']['order']];
});

$compared = narrowCandidates($candidates, $ai);
$matches = [];

// Let Gemini compare the photo with the designs (one coin needs no comparison)
if (count($compared) === 1) {
    $matches = [['index' => 0, 'confidence' => 100]];
} else {
    try {
        $matches = rankMatchingCoins($photo['path'], array_map(function ($coin) {
            return [
                'path'  => APP_ROOT . '/' . $coin['image_path'],
                'label' => CATEGORIES[$coin['type']]['name'] . ', ' . trim($coin['info']['label'] . ' ' . $coin['info']['sub']),
            ];
        }, $compared), $ai['description']);
    } catch (RuntimeException $e) {
        // comparison failed: the user still gets every candidate to choose from
    }
}

// Best matches first, then every other coin of the country
$ordered = [];

foreach ($matches as $match) {
    $coin = $compared[$match['index']];
    $coin['confidence'] = $match['confidence'];
    $ordered[$coin['id']] = $coin;
}

foreach ($candidates as $coin) {
    if (!isset($ordered[$coin['id']])) {
        $coin['confidence'] = null;
        $ordered[$coin['id']] = $coin;
    }
}

if ($matches) {
    $best = reset($ordered);
    $result['suggested_id'] = (int)$best['id'];
    $result['confidence'] = $best['confidence'];
}

$result['candidates'] = array_map('candidateForClient', array_values($ordered));

$found = $result['suggested_id'] && $result['confidence'] >= MIN_FOUND_CONFIDENCE;
jsonResponse(['status' => $found ? 'found' : 'choose'] + $result);


/**
 * Adds the display data (label, sub, order) and the category key of a catalog coin.
 */
function withDisplayInfo(array $coin)
{
    $coin['info'] = describeCatalogCoin($coin);
    $coin['type'] = categoryOfValue($coin['nominal_value']);
    return $coin;
}

/**
 * Only for very long lists: keeps the coins that fit what Gemini read.
 * What Gemini reads from a blurry photo can be wrong, so normally every coin is compared.
 */
function narrowCandidates(array $candidates, array $ai)
{
    if (count($candidates) <= MAX_COMPARED_CANDIDATES) {
        return $candidates;
    }

    if ($ai['year']) {
        $sameYear = array_values(array_filter($candidates, function ($coin) use ($ai) {
            return (int)$coin['year'] === (int)$ai['year'];
        }));

        if ($sameYear) {
            return $sameYear;
        }
    }

    return array_slice($candidates, 0, MAX_COMPARED_CANDIDATES);
}

/**
 * The fields of a catalog coin the app needs to show it.
 */
function candidateForClient(array $coin)
{
    return [
        'id'         => (int)$coin['id'],
        'image'      => implode('/', array_map('rawurlencode', explode('/', $coin['image_path']))),
        'label'      => $coin['info']['label'] ?? '',
        'sub'        => $coin['info']['sub'] ?? '',
        'country'    => $coin['country'],
        'value'      => CATEGORIES[$coin['type']]['name'],
        'owned'      => (bool)$coin['owned'],
        'confidence' => $coin['confidence'],
    ];
}
