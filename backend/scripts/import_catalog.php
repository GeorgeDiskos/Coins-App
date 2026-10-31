<?php

/**
 * First filling of the catalog_coins table from the images in assets/images/coins/<value>/,
 * using their file names (country, year, issue). Safe to run again: existing rows are
 * updated, new images are added.
 *
 * New coins that come out later are added from the app ("Add coin to catalog"),
 * not with this script.
 *
 * Run from the project folder:  php backend/scripts/import_catalog.php
 */

if (PHP_SAPI !== 'cli') {
    exit('Run this script from the command line.');
}

require __DIR__ . '/../lib/catalog.php';
require __DIR__ . '/../db/config.php';

// The original image collection: assets/images/coins/<category key>/
const COINS_DIR = 'assets/images/coins';

// The image file name formats of each category
const PARSERS = [
    '2euro'  => 'parseTwoEuro',
    '1euro'  => 'parseNationalSide',
    '50cent' => 'parseNationalSide',
    '20cent' => 'parseNationalSide',
    '10cent' => 'parseNationalSide',
    '5cent'  => 'parseNationalSide',
    '2cent'  => 'parseNationalSide',
    '1cent'  => 'parseNationalSide',
];

// Each parser turns an image file name into a coin, or null if the name is not recognised:
// country, year, issue (several commemoratives in one year), commemorative, title (special issues).

// 2 euro file names use the German country names
// e.g. Griechenland2015.2.jpg, GriechenlandReg2002.jpg, BelgienReg.jpg
function parseTwoEuro($file)
{
    $countryNames = [
        'Andorra'      => 'Andorra',
        'Belgien'      => 'Belgium',
        'Bulgarien'    => 'Bulgaria',
        'Deutschland'  => 'Germany',
        'Estland'      => 'Estonia',
        'Finnland'     => 'Finland',
        'Frankreich'   => 'France',
        'Griechenland' => 'Greece',
        'Irland'       => 'Ireland',
        'Italien'      => 'Italy',
        'Kroatien'     => 'Croatia',
        'Lettland'     => 'Latvia',
        'Litauen'      => 'Lithuania',
        'Luxemburg'    => 'Luxembourg',
        'Malta'        => 'Malta',
        'Monaco'       => 'Monaco',
        'Niederlande'  => 'Netherlands',
        'Oesterreich'  => 'Austria',
        'Portugal'     => 'Portugal',
        'SanMarino'    => 'San Marino',
        'Slowakei'     => 'Slovakia',
        'Slowenien'    => 'Slovenia',
        'Spanien'      => 'Spain',
        'Vatikan'      => 'Vatican City',
        'Zypern'       => 'Cyprus',
    ];

    if (!preg_match('/^([A-Za-z]+?)(Reg)?(\d{4})?(?:\.(\d+))?\.jpg$/', $file, $m)) {
        return null;
    }

    $regular = !empty($m[2]);

    return [
        'country'       => $countryNames[$m[1]] ?? $m[1],
        'year'          => isset($m[3]) && $m[3] !== '' ? (int)$m[3] : null,
        'issue'         => isset($m[4]) && $m[4] !== '' ? (int)$m[4] : 0,
        'commemorative' => !$regular,
        'title'         => null,
    ];
}

// 1 euro, 50 cent ... file names use the English country names and the category key ($type)
// e.g. Belgium_1euro_2011.jpg, Andorra_50cent.jpg, San_Marino_1euro_2017.jpg, Vatican_City_50cent_SedeVacante.jpg
function parseNationalSide($file, $type)
{
    $pattern = '/^([A-Za-z_]+?)_' . preg_quote($type, '/') . '(?:_(\d{4}|SedeVacante))?\.(jpg|gif|png)$/i';

    if (!preg_match($pattern, $file, $m)) {
        return null;
    }

    $extra = $m[2] ?? '';

    return [
        'country'       => str_replace('_', ' ', $m[1]),
        'year'          => ctype_digit($extra) ? (int)$extra : null,
        'issue'         => 0,
        'commemorative' => false,
        'title'         => $extra === 'SedeVacante' ? 'Sede Vacante' : null,
    ];
}

// Country name (as the parsers return it) => countries.id
$countryIds = $pdo->query('SELECT name, id FROM countries')->fetchAll(PDO::FETCH_KEY_PAIR);

$insert = $pdo->prepare(
    'INSERT INTO catalog_coins (nominal_value, country_id, year, issue_number, is_commemorative, title, image_path)
     VALUES (:value, :country, :year, :issue, :commemorative, :title, :path)
     ON DUPLICATE KEY UPDATE
        nominal_value = VALUES(nominal_value),
        country_id = VALUES(country_id),
        year = VALUES(year),
        issue_number = VALUES(issue_number),
        is_commemorative = VALUES(is_commemorative),
        title = VALUES(title)'
);

$total = 0;
$pdo->beginTransaction();

foreach (CATEGORIES as $type => $category) {
    $folder = COINS_DIR . '/' . $type;
    $count = 0;

    foreach (is_dir(APP_ROOT . '/' . $folder) ? scandir(APP_ROOT . '/' . $folder) : [] as $file) {
        $coin = PARSERS[$type]($file, $type);

        if (!$coin) {
            continue;
        }

        if (!isset($countryIds[$coin['country']])) {
            echo "  ! Unknown country '{$coin['country']}' in $folder/$file, skipped\n";
            continue;
        }

        $insert->execute([
            'value'         => $category['value'],
            'country'       => $countryIds[$coin['country']],
            'year'          => $coin['year'],
            'issue'         => $coin['issue'],
            'commemorative' => $coin['commemorative'] ? 1 : 0,
            'title'         => $coin['title'],
            'path'          => $folder . '/' . $file,
        ]);
        $count++;
    }

    printf("%-8s %4d coins\n", $type, $count);
    $total += $count;
}

$pdo->commit();

echo "Done: $total coins in the catalog.\n";
