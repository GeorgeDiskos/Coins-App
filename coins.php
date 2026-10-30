<?php

require __DIR__ . '/backend/lib/catalog.php';
require __DIR__ . '/backend/lib/view.php';
require __DIR__ . '/backend/lib/auth.php';
require __DIR__ . '/combonets/header.php';

requireLoginPage();

$categories = CATEGORIES;
$type = $_GET['type'] ?? '';
$category = $categories[$type] ?? null;
$countries = loadCategoryCoins($type);
$catalogState = $category ? loadCatalogState($type) : [];

/**
 * For every catalog coin of the category: its id and whether it is in my collection.
 * Keyed by the catalog image path. (My own photos are shown on the coin page, coin.php.)
 * Returns an empty list when the database is not available, so the catalog still works
 * (only the "Add" buttons and the owned marks are missing).
 */
function loadCatalogState($type)
{
    try {
        require __DIR__ . '/backend/db/config.php';

        $query = $pdo->prepare(
            'SELECT cc.image_path, cc.id, c.id IS NOT NULL AS owned
             FROM catalog_coins cc
             LEFT JOIN coins c ON c.catalog_id = cc.id
             WHERE cc.image_path LIKE ?'
        );
        $query->execute([COINS_DIR . '/' . $type . '/%']);

        return $query->fetchAll(PDO::FETCH_UNIQUE);
    } catch (PDOException $e) {
        return [];
    }
}

$pageTitle = $category ? $category['name'] . ' Coins' : 'Coins';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="<?= asset('style/header.css') ?>">
    <link rel="stylesheet" href="<?= asset('style/main.css') ?>">
    <link rel="stylesheet" href="<?= asset('style/coins.css') ?>">
    <title><?= e($pageTitle) ?> - Coin Vault</title>
</head>
<body>
    <?php renderHeader('coins'); ?>

    <!-- Coin value filter: horizontal bar that stays right below the header -->
    <div class="categoryBar">
        <nav class="categoryNav">
            <?php foreach ($categories as $key => $cat): ?>
                <a href="coins.php?type=<?= e($key) ?>" class="<?= $key === $type ? 'active' : '' ?>">
                    <img src="assets/images/mainMenu/<?= e($cat['image']) ?>" alt="">
                    <?= e($cat['name']) ?>
                </a>
            <?php endforeach; ?>
        </nav>
    </div>

    <div class="pageLayout">
        <aside class="sidebar">
            <?php if (!empty($countries)): ?>
                <h3 class="sidebarTitle">Countries</h3>
                <nav class="countryNav">
                    <?php foreach ($countries as $name => $coins): ?>
                        <a href="#<?= e(countryId($name)) ?>">
                            <?= e($name) ?>
                            <span><?= count($coins) ?></span>
                        </a>
                    <?php endforeach; ?>
                </nav>
            <?php endif; ?>
        </aside>

        <main>
            <?php if (!$category): ?>
                <h1 class="sectionTitle">Category not found</h1>
            <?php elseif (empty($countries)): ?>
                <h1 class="sectionTitle"><?= e($category['name']) ?> Coins</h1>
                <p class="emptyMessage">No coins have been added to this category yet.</p>
            <?php else: ?>
                <h1 class="sectionTitle"><?= e($category['name']) ?> Coins</h1>

                <?php foreach ($countries as $name => $coins): ?>
                    <section class="countrySection" id="<?= e(countryId($name)) ?>">
                        <h2 class="countryTitle">
                            <?= e($name) ?>
                            <span class="countryCount"><?= count($coins) ?> <?= count($coins) === 1 ? 'coin' : 'coins' ?></span>
                        </h2>

                        <div class="coinList">
                            <?php foreach ($coins as $coin): ?>
                                <?php
                                $state = $catalogState[$coin['path']] ?? null;
                                $owned = $state && $state['owned'];
                                ?>
                                <div class="coinItem<?= $coin['highlight'] ? ' regular' : '' ?><?= $owned ? ' owned' : '' ?>"
                                    <?php if ($state): ?>data-catalog-id="<?= (int)$state['id'] ?>"<?php endif; ?>>
                                    <?php if ($owned): ?>
                                        <span class="ownedBadge" title="In my collection">&#10003;</span>
                                    <?php endif; ?>
                                    <?php // the link to the coin page only works for coins I own (see .coinLink in coins.css) ?>
                                    <a class="coinLink" <?php if ($state): ?>href="coin.php?id=<?= (int)$state['id'] ?>"<?php endif; ?>>
                                        <img src="<?= e(imageUrl($coin['path'])) ?>" alt="<?= e($name . ' ' . $coin['label']) ?>" loading="lazy">
                                        <span class="coinLabel"><?= e($coin['label']) ?></span>
                                        <span class="coinYear"><?= $coin['sub'] !== '' ? e($coin['sub']) : '&nbsp;' ?></span>
                                    </a>
                                    <?php if ($state && $owned): ?>
                                        <button type="button" class="removeButton">Remove</button>
                                    <?php elseif ($state): ?>
                                        <button type="button" class="addButton" title="Take a photo of your coin to add it">+ Add</button>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </section>
                <?php endforeach; ?>
            <?php endif; ?>
        </main>

        <!-- "+ Add" opens the camera through this input: a coin is added only with a photo -->
        <input type="file" id="addPhotoInput" accept="image/*" capture="environment" hidden>
    </div>

    <script src="<?= asset('js/photo.js') ?>"></script>
    <script src="<?= asset('js/coins.js') ?>"></script>
    <script src="<?= asset('js/header.js') ?>"></script>
</body>
</html>
