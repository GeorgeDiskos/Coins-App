<?php

/**
 * My Collection: the coins I own, grouped by value (2 Euro, 1 Euro...) and sorted by country,
 * with a few totals at the top. Coins can be removed from here.
 * The cards show the catalog image; my own photos are on the coin page (coin.php).
 */

require __DIR__ . '/backend/lib/catalog.php';
require __DIR__ . '/backend/lib/view.php';
require __DIR__ . '/backend/lib/auth.php';
require __DIR__ . '/combonets/header.php';

requireLoginPage();

$groups = [];          // category key => list of coins
$databaseError = false;

try {
    require __DIR__ . '/backend/db/config.php';

    $rows = $pdo->query(
        'SELECT c.id, c.catalog_id, c.quantity, c.nominal_value,
                cc.image_path AS catalog_image, co.name AS country
         FROM coins c
         JOIN countries co ON co.id = c.country_id
         LEFT JOIN catalog_coins cc ON cc.id = c.catalog_id
         ORDER BY c.nominal_value DESC, co.name'
    )->fetchAll();

    foreach ($rows as $row) {
        $info = $row['catalog_image'] ? describeCatalogImage($row['catalog_image']) : null;
        $type = $row['catalog_image'] ? basename(dirname($row['catalog_image'])) : categoryOfCents($row['nominal_value'] * 100);

        $row['label'] = $info['label'] ?? '';
        $row['sub'] = $info['sub'] ?? '';
        $row['order'] = $info['order'] ?? [];
        $groups[$type][] = $row;
    }

    // Inside a value: by country, then the same order as the catalog page
    foreach ($groups as &$coins) {
        usort($coins, function ($a, $b) {
            return [$a['country'], $a['order']] <=> [$b['country'], $b['order']];
        });
    }
    unset($coins);

    // Values in the order of the categories (2 Euro first)
    $groups = array_replace(array_intersect_key(CATEGORIES, $groups), $groups);
} catch (PDOException $e) {
    $databaseError = true;
}

// Totals for the summary at the top
$totalCoins = 0;
$faceValue = 0;
$countries = [];

foreach ($groups as $coins) {
    foreach ($coins as $coin) {
        $totalCoins += $coin['quantity'];
        $faceValue += $coin['quantity'] * $coin['nominal_value'];
        $countries[$coin['country']] = true;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="<?= asset('style/header.css') ?>">
    <link rel="stylesheet" href="<?= asset('style/main.css') ?>">
    <link rel="stylesheet" href="<?= asset('style/coins.css') ?>">
    <link rel="stylesheet" href="<?= asset('style/collection.css') ?>">
    <title>My Collection - Coin Vault</title>
</head>
<body>
    <?php renderHeader('collection'); ?>

    <main class="collectionPage">
        <h1 class="sectionTitle">My Collection</h1>

        <?php if ($databaseError): ?>
            <p class="emptyMessage">The collection cannot be loaded right now (database not available).</p>
        <?php else: ?>
            <div class="summary" id="summary" <?= $totalCoins ? '' : 'hidden' ?>>
                <div class="summaryItem">
                    <span class="summaryValue" id="totalCoins"><?= $totalCoins ?></span>
                    <span class="summaryLabel">coins</span>
                </div>
                <div class="summaryItem">
                    <span class="summaryValue" id="faceValue">&euro;<?= number_format($faceValue, 2) ?></span>
                    <span class="summaryLabel">face value</span>
                </div>
                <div class="summaryItem">
                    <span class="summaryValue" id="totalCountries"><?= count($countries) ?></span>
                    <span class="summaryLabel">countries</span>
                </div>
            </div>

            <div class="emptyCollection" id="emptyCollection" <?= $totalCoins ? 'hidden' : '' ?>>
                <p>Your collection is empty.</p>
                <p>
                    <a class="navButton identify" href="identify.php">Identify a coin</a>
                    or add coins from <a href="coins.php?type=2euro">Global Coins</a>.
                </p>
            </div>

            <?php foreach ($groups as $type => $coins): ?>
                <section class="valueSection">
                    <h2 class="countryTitle">
                        <?= e(CATEGORIES[$type]['name'] ?? 'Other') ?>
                        <span class="countryCount"><?= count($coins) ?> <?= count($coins) === 1 ? 'coin' : 'coins' ?></span>
                    </h2>

                    <div class="coinList">
                        <?php foreach ($coins as $coin): ?>
                            <div class="coinItem" data-catalog-id="<?= (int)$coin['catalog_id'] ?>"
                                data-value="<?= e($coin['nominal_value']) ?>" data-quantity="<?= (int)$coin['quantity'] ?>"
                                data-country="<?= e($coin['country']) ?>">
                                <a class="coinLink" href="coin.php?id=<?= (int)$coin['catalog_id'] ?>">
                                    <img src="<?= e(imageUrl($coin['catalog_image'])) ?>"
                                        alt="<?= e($coin['country'] . ' ' . $coin['label']) ?>" loading="lazy">
                                    <span class="coinCountry"><?= e($coin['country']) ?></span>
                                    <span class="coinLabel"><?= e($coin['label']) ?></span>
                                    <span class="coinYear"><?= $coin['sub'] !== '' ? e($coin['sub']) : '&nbsp;' ?></span>
                                </a>
                                <?php if ($coin['catalog_id']): ?>
                                    <button type="button" class="removeButton">Remove</button>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php endforeach; ?>
        <?php endif; ?>
    </main>

    <script src="<?= asset('js/header.js') ?>"></script>
    <script src="<?= asset('js/collection.js') ?>"></script>
</body>
</html>
