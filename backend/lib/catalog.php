<?php

/**
 * Coin catalog: the categories (values) and the coins that exist, read from the
 * catalog_coins table. The database is the only source: a coin added to the table
 * (e.g. a new commemorative, from the "Add coin to catalog" page) shows up everywhere.
 */

// Project root folder, so paths work no matter which file includes this one
const APP_ROOT = __DIR__ . '/../..';

// Images of the coins added to the catalog from the app (the first 903 are in assets/images/coins)
const CATALOG_UPLOADS_DIR = 'uploads/catalog';

// "image" is the picture of the category (in assets/images/mainMenu) used on the home page and in the menus
// "value" is the face value in euro, as stored in the database
const CATEGORIES = [
    '2euro'  => ['name' => '2 Euro',  'value' => 2.00, 'image' => '2euro_common_new.jpg'],
    '1euro'  => ['name' => '1 Euro',  'value' => 1.00, 'image' => '1euro_common_new.jpg'],
    '50cent' => ['name' => '50 Cent', 'value' => 0.50, 'image' => '50cent_common_new.jpg'],
    '20cent' => ['name' => '20 Cent', 'value' => 0.20, 'image' => '20cent_common_new.jpg'],
    '10cent' => ['name' => '10 Cent', 'value' => 0.10, 'image' => '10cent_common_new.png'],
    '5cent'  => ['name' => '5 Cent',  'value' => 0.05, 'image' => '5cent_common.jpg'],
    '2cent'  => ['name' => '2 Cent',  'value' => 0.02, 'image' => '2cent_common.jpg'],
    '1cent'  => ['name' => '1 Cent',  'value' => 0.01, 'image' => '1cent_common.jpg'],
];

/**
 * Category key of a face value in cents (200 => "2euro"), or null.
 */
function categoryOfCents($cents)
{
    foreach (CATEGORIES as $type => $category) {
        if ((int)round($category['value'] * 100) === (int)round($cents)) {
            return $type;
        }
    }

    return null;
}

/**
 * Category key of a face value in euro as stored in the database ("2.00" => "2euro"), or null.
 */
function categoryOfValue($value)
{
    return categoryOfCents((float)$value * 100);
}

/**
 * How a catalog coin is shown: "label" (big line), "sub" (small line), "highlight"
 * (the regular 2 euro coin gets a red border) and "order" (position inside its country).
 *
 * @param array $coin row of catalog_coins: nominal_value, year, issue_number, is_commemorative, title
 */
function describeCatalogCoin(array $coin)
{
    $year = $coin['year'] !== null ? (int)$coin['year'] : null;
    $issue = (int)$coin['issue_number'];
    $isTwoEuro = categoryOfValue($coin['nominal_value']) === '2euro';

    if ($coin['is_commemorative']) {
        // 2 euro commemoratives: by year, several in one year are "Issue 1, 2..."
        $label = (string)$year;
        $sub = $issue ? 'Issue ' . $issue : 'Commemorative';
        $group = 1;
    } elseif (!empty($coin['title'])) {
        // special national sides, e.g. Vatican "Sede Vacante": after the others
        $label = $coin['title'];
        $sub = 'Special issue';
        $group = 2;
    } elseif ($isTwoEuro) {
        $label = 'Regular';
        $sub = $year ? 'since ' . $year : '';
        $group = 0;
    } else {
        // 1 euro ... 1 cent: the national side, with the year of its design when it changed
        $label = $year ? (string)$year : 'Regular';
        $sub = 'National side';
        $group = 0;
    }

    return [
        'label'     => $label,
        'sub'       => $sub,
        'highlight' => $isTwoEuro && !$coin['is_commemorative'] && empty($coin['title']),
        'order'     => [$group, $year ?? 0, $issue],
    ];
}

/**
 * All catalog coins of a category, grouped by country (A-Z) and sorted inside each country,
 * with whether each one is in my collection.
 *
 * @param string $type category key, e.g. "2euro"
 * @return array ['Greece' => [coin, coin...], ...]; each coin: the table row
 *               (id, image_path, year...) + "owned" + the display fields of describeCatalogCoin()
 */
function loadCatalog(PDO $pdo, $type)
{
    $category = CATEGORIES[$type] ?? null;

    if (!$category) {
        return [];
    }

    $query = $pdo->prepare(
        'SELECT cc.id, cc.nominal_value, cc.year, cc.issue_number, cc.is_commemorative, cc.title,
                cc.image_path, co.name AS country, c.id IS NOT NULL AS owned
         FROM catalog_coins cc
         JOIN countries co ON co.id = cc.country_id
         LEFT JOIN coins c ON c.catalog_id = cc.id
         WHERE cc.nominal_value = ?
         ORDER BY co.name'
    );
    $query->execute([$category['value']]);

    $countries = [];

    foreach ($query->fetchAll() as $row) {
        $countries[$row['country']][] = $row + describeCatalogCoin($row);
    }

    foreach ($countries as &$coins) {
        usort($coins, function ($a, $b) {
            return $a['order'] <=> $b['order'];
        });
    }
    unset($coins);

    return $countries;
}
