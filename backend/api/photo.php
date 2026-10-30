<?php

/**
 * My photo of a coin I own (shown on the coin page).
 *
 * POST /backend/api/photo.php   (multipart/form-data: "catalog_id", "photo")
 *   Replaces the photo; the previous photo is deleted.
 *   Responses: 200 {"status": "saved", "image": "uploads/coins/..."}
 *              404 {"status": "not_owned"}
 *
 * There is no way to delete the photo alone: every coin of the collection must have one
 * (to delete it, remove the coin from the collection).
 */

require __DIR__ . '/../lib/api.php';
require __DIR__ . '/../lib/catalog.php';
require __DIR__ . '/../lib/uploads.php';

$pdo = database();

switch ($_SERVER['REQUEST_METHOD']) {
    case 'POST':
        savePhoto($pdo, filter_var($_POST['catalog_id'] ?? null, FILTER_VALIDATE_INT));
        break;

    default:
        jsonError('Method not allowed', 405);
}


/**
 * The coin of my collection for a catalog id, or a 404 answer.
 */
function findOwnedCoin(PDO $pdo, $catalogId)
{
    if (!$catalogId) {
        jsonError('catalog_id is required');
    }

    $query = $pdo->prepare('SELECT id, image_path FROM coins WHERE catalog_id = ?');
    $query->execute([$catalogId]);
    $coin = $query->fetch();

    if (!$coin) {
        jsonResponse(['status' => 'not_owned'], 404);
    }

    return $coin;
}

function savePhoto(PDO $pdo, $catalogId)
{
    $coin = findOwnedCoin($pdo, $catalogId);

    try {
        $photo = savePendingPhoto($_FILES['photo'] ?? null);
    } catch (RuntimeException $e) {
        jsonError($e->getMessage(), 422);
    }

    $imagePath = keepPhoto($photo['path']);

    $update = $pdo->prepare('UPDATE coins SET image_path = ? WHERE id = ?');
    $update->execute([$imagePath, $coin['id']]);

    // The old photo goes only after the database points to the new one
    deletePhoto($coin['image_path']);

    jsonResponse(['status' => 'saved', 'image' => $imagePath]);
}
