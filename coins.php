<?php

require __DIR__ . '/backend/lib/catalog.php';
require __DIR__ . '/backend/lib/view.php';
require __DIR__ . '/backend/lib/auth.php';
require __DIR__ . '/combonets/header.php';

requireLoginPage();

$categories = CATEGORIES;
$type = $_GET['type'] ?? '';
$category = $categories[$type] ?? null;
$countries = [];
$databaseError = false;

// The catalog comes from the database, with whether each coin is in my collection
if ($category) {
    try {
        require __DIR__ . '/backend/db/config.php';
        $countries = loadCatalog($pdo, $type);
    } catch (PDOException $e) {
        $databaseError = true;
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
            <?php elseif ($databaseError): ?>
                <h1 class="sectionTitle"><?= e($category['name']) ?> Coins</h1>
                <p class="emptyMessage">The catalog cannot be loaded right now (database not available).</p>
            <?php else: ?>
                <div class="catalogHeading">
                    <h1 class="sectionTitle"><?= e($category['name']) ?> Coins</h1>
                    <!-- New coins that come out (e.g. this year's commemoratives) are added here -->
                    <a class="newCoinLink" href="catalog-add.php?type=<?= e($type) ?>">+ New coin in the catalog</a>
                </div>

                <?php if (empty($countries)): ?>
                    <p class="emptyMessage">No coins have been added to this category yet.</p>
                <?php endif; ?>

                <?php foreach ($countries as $name => $coins): ?>
                    <section class="countrySection" id="<?= e(countryId($name)) ?>">
                        <h2 class="countryTitle">
                            <?= e($name) ?>
                            <span class="countryCount"><?= count($coins) ?> <?= count($coins) === 1 ? 'coin' : 'coins' ?></span>
                        </h2>

                        <div class="coinList">
                            <?php foreach ($coins as $coin): ?>
                                <?php $owned = (bool)$coin['owned']; ?>
                                <div class="coinItem<?= $coin['highlight'] ? ' regular' : '' ?><?= $owned ? ' owned' : '' ?>"
                                    data-catalog-id="<?= (int)$coin['id'] ?>">
                                    <?php if ($owned): ?>
                                        <span class="ownedBadge" title="In my collection">&#10003;</span>
                                    <?php endif; ?>
                                    <?php // the link to the coin page only works for coins I own (see .coinLink in coins.css) ?>
                                    <a class="coinLink" href="coin.php?id=<?= (int)$coin['id'] ?>">
                                        <img src="<?= e(imageUrl($coin['image_path'])) ?>" alt="<?= e($name . ' ' . $coin['label']) ?>" loading="lazy">
                                        <span class="coinLabel"><?= e($coin['label']) ?></span>
                                        <span class="coinYear"><?= $coin['sub'] !== '' ? e($coin['sub']) : '&nbsp;' ?></span>
                                    </a>
                                    <?php if ($owned): ?>
                                        <button type="button" class="removeButton">Remove</button>
                                    <?php else: ?>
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
