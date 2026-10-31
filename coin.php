<?php

/**
 * Coin page: one catalog coin, with the catalog image and, when the coin is in my
 * collection, my own photo next to it.
 *
 * coin.php?id=<catalog id>
 */

require __DIR__ . '/backend/lib/catalog.php';
require __DIR__ . '/backend/lib/view.php';
require __DIR__ . '/backend/lib/auth.php';
require __DIR__ . '/combonets/header.php';

requireLoginPage();

$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
$coin = null;
$databaseError = false;

if ($id) {
    try {
        require __DIR__ . '/backend/db/config.php';

        $query = $pdo->prepare(
            'SELECT cc.id, cc.nominal_value, cc.year, cc.issue_number, cc.is_commemorative, cc.title, cc.image_path,
                    co.name AS country,
                    c.id AS owned_id, c.image_path AS photo, c.description, c.created_at
             FROM catalog_coins cc
             JOIN countries co ON co.id = cc.country_id
             LEFT JOIN coins c ON c.catalog_id = cc.id
             WHERE cc.id = ?'
        );
        $query->execute([$id]);
        $coin = $query->fetch() ?: null;
    } catch (PDOException $e) {
        $databaseError = true;
    }
}

if ($coin) {
    $type = categoryOfValue($coin['nominal_value']);
    $category = CATEGORIES[$type];
    $info = describeCatalogCoin($coin);
    $owned = $coin['owned_id'] !== null;

    // Coins added from the app ("New coin in the catalog") have their image in uploads/catalog
    $addedFromApp = strpos($coin['image_path'], CATALOG_UPLOADS_DIR . '/') === 0;

    $title = $coin['country'] . ' · ' . $category['name'] . ' · ' . $info['label'];

    if ($type === '2euro') {
        $kind = $coin['is_commemorative'] ? 'Commemorative' : 'Regular coin';
    } else {
        $kind = $info['sub'];
    }

    $backLink = 'coins.php?type=' . rawurlencode($type) . '#' . countryId($coin['country']);
} else {
    http_response_code($databaseError ? 503 : 404);
    $title = 'Coin not found';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="<?= asset('style/header.css') ?>">
    <link rel="stylesheet" href="<?= asset('style/main.css') ?>">
    <link rel="stylesheet" href="<?= asset('style/coin.css') ?>">
    <link rel="stylesheet" href="<?= asset('style/photo-dialog.css') ?>">
    <title><?= e($title) ?> - Coin Vault</title>
</head>
<body>
    <?php renderHeader($coin && $owned ? 'collection' : 'coins'); ?>

    <main class="coinPage">
        <?php if (!$coin): ?>
            <h1 class="sectionTitle"><?= $databaseError ? 'The coin cannot be loaded right now' : 'Coin not found' ?></h1>
            <p class="coinPageBack"><a href="coins.php?type=2euro">&larr; Global Coins</a></p>
        <?php else: ?>
            <p class="coinPageBack">
                <a href="<?= e($backLink) ?>">&larr; <?= e($category['name']) ?> · <?= e($coin['country']) ?></a>
                <?php if ($owned): ?>
                    <span class="separator">|</span>
                    <a href="my-collection.php">My Collection</a>
                <?php endif; ?>
            </p>

            <h1 class="coinTitle"><?= e($title) ?></h1>

            <p class="ownedStatus <?= $owned ? 'yes' : 'no' ?>">
                <?php if ($owned): ?>
                    &#10003; In my collection since <?= e(date('j M Y', strtotime($coin['created_at']))) ?>
                <?php else: ?>
                    Not in my collection
                <?php endif; ?>
            </p>

            <!-- data-* tell js/coin.js which coin this page is about -->
            <div class="coinImages" id="coinPage" data-catalog-id="<?= (int)$coin['id'] ?>"
                data-name="<?= e($coin['country'] . ' ' . $info['label']) ?>" data-back-link="<?= e($backLink) ?>">
                <figure class="coinImage">
                    <img src="<?= e(imageUrl($coin['image_path'])) ?>" alt="<?= e($title) ?>">
                    <figcaption>Catalog image</figcaption>
                </figure>

                <?php if ($owned): ?>
                    <figure class="coinImage mine">
                        <img src="<?= e(imageUrl($coin['photo'])) ?>" alt="My photo of <?= e($title) ?>">
                        <figcaption>My photo</figcaption>

                        <div class="photoActions">
                            <button type="button" class="pageButton" id="replacePhotoButton">Replace photo</button>
                        </div>
                    </figure>
                <?php endif; ?>
            </div>

            <p class="pageStatus" id="pageStatus" hidden></p>

            <dl class="coinDetails">
                <dt>Country</dt>
                <dd><?= e($coin['country']) ?></dd>

                <dt>Value</dt>
                <dd><?= e($category['name']) ?></dd>

                <dt>Year</dt>
                <dd><?= $coin['year'] ? e($coin['year']) : '&ndash;' ?></dd>

                <dt>Type</dt>
                <dd><?= e($kind) ?><?= $info['sub'] && $type === '2euro' && $coin['is_commemorative'] ? ' · ' . e($info['sub']) : '' ?></dd>

                <?php if ($coin['title']): ?>
                    <dt>Name</dt>
                    <dd><?= e($coin['title']) ?></dd>
                <?php endif; ?>

                <?php if ($owned && $coin['description']): ?>
                    <dt>Description</dt>
                    <dd><?= e($coin['description']) ?></dd>
                <?php endif; ?>
            </dl>

            <div class="pageActions">
                <?php if ($owned): ?>
                    <button type="button" class="pageButton danger" id="removeButton">Remove from my collection</button>
                <?php else: ?>
                    <!-- A coin is added only with a photo of it: the button opens the camera -->
                    <label class="pageButton primary">
                        <input type="file" id="addPhotoInput" accept="image/*" capture="environment" hidden>
                        + Add to my collection (take a photo)
                    </label>

                    <?php if ($addedFromApp): ?>
                        <!-- Only coins I added to the catalog myself (e.g. by mistake) can be deleted -->
                        <button type="button" class="pageButton subtleDanger" id="deleteFromCatalogButton">Delete from the catalog</button>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </main>

    <script src="<?= asset('js/header.js') ?>"></script>
    <script src="<?= asset('js/photo.js') ?>"></script>
    <script src="<?= asset('js/coin.js') ?>"></script>
</body>
</html>
