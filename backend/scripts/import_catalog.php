<?php

/**
 * Fills the catalog_coins table from the images in assets/images/coins/.
 * Safe to run again: existing rows are updated, new images are added.
 *
 * Run from the project folder:  php backend/scripts/import_catalog.php
 */

if (PHP_SAPI !== 'cli') {
    exit('Run this script from the command line.');
}

require __DIR__ . '/../lib/catalog.php';
require __DIR__ . '/../db/config.php';

// Country name (as the parsers return it) => countries.id
$countryIds = $pdo->query('SELECT name, id FROM countries')->fetchAll(PDO::FETCH_KEY_PAIR);

$insert = $pdo->prepare(
    'INSERT INTO catalog_coins (nominal_value, country_id, year, issue_number, is_commemorative, image_path)
     VALUES (:value, :country, :year, :issue, :commemorative, :path)
     ON DUPLICATE KEY UPDATE
        nominal_value = VALUES(nominal_value),
        country_id = VALUES(country_id),
        year = VALUES(year),
        issue_number = VALUES(issue_number),
        is_commemorative = VALUES(is_commemorative)'
);

$total = 0;
$pdo->beginTransaction();

foreach (CATEGORIES as $type => $category) {
    $count = 0;

    foreach (loadCategoryCoins($type) as $country => $coins) {
        if (!isset($countryIds[$country])) {
            echo "  ! Unknown country '$country' in $type, skipped\n";
            continue;
        }

        foreach ($coins as $coin) {
            $insert->execute([
                'value'         => $category['value'],
                'country'       => $countryIds[$country],
                'year'          => $coin['year'],
                'issue'         => $coin['issue'],
                'commemorative' => $coin['commemorative'] ? 1 : 0,
                'path'          => $coin['path'],
            ]);
            $count++;
        }
    }

    printf("%-8s %4d coins\n", $type, $count);
    $total += $count;
}

$pdo->commit();

echo "Done: $total coins in the catalog.\n";
