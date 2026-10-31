<?php

/**
 * The catalog: the coins that exist (not my collection).
 *
 * GET /backend/api/catalog.php?type=2euro&country=GR&year=2027
 *   Coins already in the catalog for a value / country / year, to avoid adding one twice.
 *   Response: {"coins": [{id, image, label, sub, country}, ...]}
 *
 * POST /backend/api/catalog.php   (JSON body) - add a NEW coin to the catalog
 * {
 *   "token": "...",              // pending image from catalog-analyze.php
 *   "type": "2euro",             // value (category key)
 *   "country_code": "GR",
 *   "year": 2027,                // required for commemoratives
 *   "is_commemorative": true,
 *   "title": "..."               // optional: theme of a commemorative, or the name of a
 * }                              // special national side (e.g. "Sede Vacante")
 * Responses: 201 {"status": "added", "id": 904}
 *
 * DELETE /backend/api/catalog.php?id=904 - remove a coin I added by mistake
 * Only coins added from the app (image in uploads/catalog) and not in my collection.
 * Responses: 200 {"status": "deleted"}, 409 when it cannot be deleted
 */

require __DIR__ . '/../lib/api.php';
require __DIR__ . '/../lib/catalog.php';
require __DIR__ . '/../lib/uploads.php';

$pdo = database();

switch ($_SERVER['REQUEST_METHOD']) {
    case 'GET':
        listSimilarCoins($pdo, $_GET);
        break;

    case 'POST':
        addCatalogCoin($pdo, jsonBody());
        break;

    case 'DELETE':
        deleteCatalogCoin($pdo, filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT));
        break;

    default:
        jsonError('Method not allowed', 405);
}


function listSimilarCoins(PDO $pdo, array $filter)
{
    $type = $filter['type'] ?? '';
    $year = filter_var($filter['year'] ?? null, FILTER_VALIDATE_INT);

    if (!isset(CATEGORIES[$type]) || empty($filter['country'])) {
        jsonResponse(['coins' => []]);
    }

    $sql = 'SELECT cc.id, cc.nominal_value, cc.year, cc.issue_number, cc.is_commemorative, cc.title,
                   cc.image_path, co.name AS country
            FROM catalog_coins cc
            JOIN countries co ON co.id = cc.country_id
            WHERE cc.nominal_value = ? AND co.code = ?';
    $params = [CATEGORIES[$type]['value'], strtoupper($filter['country'])];

    if ($year) {
        $sql .= ' AND cc.year = ?';
        $params[] = $year;
    }

    $query = $pdo->prepare($sql . ' ORDER BY cc.year, cc.issue_number');
    $query->execute($params);

    $coins = array_map(function ($coin) {
        $info = describeCatalogCoin($coin);

        return [
            'id'      => (int)$coin['id'],
            'image'   => implode('/', array_map('rawurlencode', explode('/', $coin['image_path']))),
            'label'   => $info['label'],
            'sub'     => $info['sub'],
            'country' => $coin['country'],
        ];
    }, $query->fetchAll());

    jsonResponse(['coins' => $coins]);
}

function addCatalogCoin(PDO $pdo, array $body)
{
    // --- check the data
    $type = $body['type'] ?? '';
    $year = $body['year'] ?? null;
    $year = $year === null || $year === '' ? null : filter_var($year, FILTER_VALIDATE_INT);
    $commemorative = !empty($body['is_commemorative']);
    $title = trim((string)($body['title'] ?? ''));

    if (!isset(CATEGORIES[$type])) {
        jsonError('Choose the value of the coin');
    }

    if ($year === false || ($year !== null && ($year < 1999 || $year > (int)date('Y') + 1))) {
        jsonError('The year must be between 1999 and ' . ((int)date('Y') + 1));
    }

    if ($commemorative && $type !== '2euro') {
        jsonError('Only 2 euro coins can be commemorative');
    }

    if ($commemorative && !$year) {
        jsonError('A commemorative coin needs its year');
    }

    if (mb_strlen($title) > 255) {
        jsonError('The name is too long (max 255 characters)');
    }

    $country = $pdo->prepare('SELECT id FROM countries WHERE code = ?');
    $country->execute([strtoupper((string)($body['country_code'] ?? ''))]);
    $countryId = $country->fetchColumn();

    if (!$countryId) {
        jsonError('Choose the country of the coin');
    }

    $pendingPath = findPendingPhoto($body['token'] ?? null);

    if (!$pendingPath) {
        jsonError('The image has expired, please choose it again', 410);
    }

    $value = CATEGORIES[$type]['value'];

    // --- save
    $pdo->beginTransaction();

    // Several commemoratives of one country in one year are numbered "Issue 1, 2..."
    $issue = 0;

    if ($commemorative) {
        $sameYear = $pdo->prepare(
            'SELECT id, issue_number FROM catalog_coins
             WHERE country_id = ? AND nominal_value = ? AND year = ? AND is_commemorative = 1
             FOR UPDATE'
        );
        $sameYear->execute([$countryId, $value, $year]);
        $existing = $sameYear->fetchAll();

        if ($existing) {
            // the one that was alone so far becomes "Issue 1"
            $renumber = $pdo->prepare('UPDATE catalog_coins SET issue_number = 1 WHERE id = ?');

            foreach ($existing as $coin) {
                if ((int)$coin['issue_number'] === 0) {
                    $renumber->execute([$coin['id']]);
                }
            }

            $issue = max(1, ...array_map('intval', array_column($existing, 'issue_number'))) + 1;
        }
    }

    $imagePath = keepPhoto($pendingPath, 'catalog');

    try {
        $insert = $pdo->prepare(
            'INSERT INTO catalog_coins (nominal_value, country_id, year, issue_number, is_commemorative, title, image_path)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $insert->execute([$value, $countryId, $year, $issue, $commemorative ? 1 : 0, $title !== '' ? $title : null, $imagePath]);
        $id = (int)$pdo->lastInsertId();

        $pdo->commit();
    } catch (PDOException $e) {
        // Nothing was saved: the image must not stay behind without its coin
        $pdo->rollBack();
        deletePhoto($imagePath);
        throw $e;
    }

    jsonResponse(['status' => 'added', 'id' => $id], 201);
}

function deleteCatalogCoin(PDO $pdo, $id)
{
    if (!$id) {
        jsonError('id is required');
    }

    $query = $pdo->prepare(
        'SELECT cc.*, EXISTS (SELECT 1 FROM coins c WHERE c.catalog_id = cc.id) AS owned
         FROM catalog_coins cc WHERE cc.id = ?'
    );
    $query->execute([$id]);
    $coin = $query->fetch();

    if (!$coin) {
        jsonError('Unknown coin', 404);
    }

    // The original 903 coins (images in assets/) are never deleted from the app
    if (strpos($coin['image_path'], CATALOG_UPLOADS_DIR . '/') !== 0) {
        jsonError('Only coins added from the app can be deleted', 409);
    }

    if ($coin['owned']) {
        jsonError('This coin is in your collection: remove it from your collection first', 409);
    }

    $pdo->beginTransaction();

    $delete = $pdo->prepare('DELETE FROM catalog_coins WHERE id = ?');
    $delete->execute([$id]);

    // A commemorative left alone in its year is not "Issue 1" anymore
    if ($coin['is_commemorative']) {
        $renumber = $pdo->prepare(
            'UPDATE catalog_coins SET issue_number = 0
             WHERE country_id = ? AND nominal_value = ? AND year = ? AND is_commemorative = 1
               AND (SELECT n FROM (
                       SELECT COUNT(*) AS n FROM catalog_coins
                       WHERE country_id = ? AND nominal_value = ? AND year = ? AND is_commemorative = 1
                   ) AS same_year) = 1'
        );
        $renumber->execute([
            $coin['country_id'], $coin['nominal_value'], $coin['year'],
            $coin['country_id'], $coin['nominal_value'], $coin['year'],
        ]);
    }

    $pdo->commit();

    // Database first: if deleting the file fails, no row points to a missing image
    deletePhoto($coin['image_path']);

    jsonResponse(['status' => 'deleted']);
}
