<?php

/**
 * My collection.
 *
 * POST /backend/api/collection.php - add a coin
 *
 * A photo is required: it is the proof that I really own the coin. Two ways to send it:
 *   - JSON body (Identify page, the photo was already uploaded to identify.php):
 *       { "catalog_id": 12, "token": "...", "description": "..." (optional) }
 *   - multipart/form-data ("+ Add" buttons): fields "catalog_id" and "photo"
 * Responses: 201 {"status": "added", "coin": {...}}
 *            409 {"status": "already_owned"}  (the photo is discarded)
 *            422 when the photo is missing or not an image
 *
 * DELETE /backend/api/collection.php?catalog_id=12 - remove a coin (e.g. it was lost)
 * Removes the coin from the collection and deletes the user's photo of it.
 * The catalog image is never touched.
 * Responses: 200 {"status": "removed"}
 *            404 {"status": "not_owned"}
 */

require __DIR__ . '/../lib/api.php';
require __DIR__ . '/../lib/catalog.php';
require __DIR__ . '/../lib/uploads.php';

$pdo = database();

switch ($_SERVER['REQUEST_METHOD']) {
    case 'POST':
        addCoin($pdo, isset($_FILES['photo']) ? $_POST : jsonBody());
        break;

    case 'DELETE':
        removeCoin($pdo, filter_var($_GET['catalog_id'] ?? null, FILTER_VALIDATE_INT));
        break;

    default:
        jsonError('Method not allowed', 405);
}


function addCoin(PDO $pdo, array $body)
{
    $catalogId = filter_var($body['catalog_id'] ?? null, FILTER_VALIDATE_INT);
    $description = trim((string)($body['description'] ?? ''));

    if (!$catalogId) {
        jsonError('catalog_id is required');
    }

    $pendingPath = receivePhoto($body);

    $query = $pdo->prepare(
        'SELECT cc.*, co.name AS country
         FROM catalog_coins cc
         JOIN countries co ON co.id = cc.country_id
         WHERE cc.id = ?'
    );
    $query->execute([$catalogId]);
    $catalogCoin = $query->fetch();

    if (!$catalogCoin) {
        jsonError('Unknown coin', 404);
    }

    $owned = $pdo->prepare('SELECT id FROM coins WHERE catalog_id = ?');
    $owned->execute([$catalogId]);

    if ($owned->fetch()) {
        unlink($pendingPath);
        jsonResponse(['status' => 'already_owned'], 409);
    }

    $imagePath = keepPhoto($pendingPath);

    $insert = $pdo->prepare(
        'INSERT INTO coins (catalog_id, nominal_value, country_id, year, is_commemorative, description, image_path)
         VALUES (:catalog, :value, :country, :year, :commemorative, :description, :image)'
    );
    $insert->execute([
        'catalog'       => $catalogId,
        'value'         => $catalogCoin['nominal_value'],
        'country'       => $catalogCoin['country_id'],
        'year'          => $catalogCoin['year'],
        'commemorative' => $catalogCoin['is_commemorative'],
        'description'   => $description !== '' ? mb_substr($description, 0, 1000) : null,
        'image'         => $imagePath,
    ]);

    jsonResponse([
        'status' => 'added',
        'coin'   => [
            'id'       => (int)$pdo->lastInsertId(),
            'image'    => $imagePath,
            'category' => categoryOfValue($catalogCoin['nominal_value']),
            'country'  => $catalogCoin['country'],
            'label'    => describeCatalogCoin($catalogCoin)['label'],
        ],
    ], 201);
}

/**
 * The pending photo sent with the request (uploaded file or Identify token).
 * Answers with an error when there is none: a coin cannot be added without a photo.
 *
 * @return string path of the pending photo
 */
function receivePhoto(array $body)
{
    if (isset($_FILES['photo'])) {
        try {
            return savePendingPhoto($_FILES['photo'])['path'];
        } catch (RuntimeException $e) {
            jsonError($e->getMessage(), 422);
        }
    }

    if (empty($body['token'])) {
        jsonError('A photo of the coin is required', 422);
    }

    $path = findPendingPhoto($body['token']);

    if (!$path) {
        jsonError('The photo has expired, please take it again', 410);
    }

    return $path;
}

function removeCoin(PDO $pdo, $catalogId)
{
    if (!$catalogId) {
        jsonError('catalog_id is required');
    }

    $query = $pdo->prepare('SELECT id, image_path FROM coins WHERE catalog_id = ?');
    $query->execute([$catalogId]);
    $coins = $query->fetchAll();

    if (!$coins) {
        jsonResponse(['status' => 'not_owned'], 404);
    }

    $delete = $pdo->prepare('DELETE FROM coins WHERE id = ?');

    foreach ($coins as $coin) {
        $delete->execute([$coin['id']]);

        // Database first: if deleting the file fails, no row points to a missing photo
        deletePhoto($coin['image_path']);
    }

    jsonResponse(['status' => 'removed']);
}
