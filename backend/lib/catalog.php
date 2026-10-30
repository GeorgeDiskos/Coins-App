<?php

/**
 * Coin catalog: the categories and the coin images that exist for each of them.
 * Used by the coins page and by the script that fills the catalog table.
 */

// Project root folder, so paths work no matter which file includes this one
const APP_ROOT = __DIR__ . '/../..';

// Every category keeps its coin images in assets/images/coins/<category key>/
const COINS_DIR = 'assets/images/coins';

// "image" is the picture of the category (in assets/images/mainMenu) used on the home page and in the sidebar
// "parser" is the function that reads the image file names of the category
// "value" is the face value in euro, as stored in the database
const CATEGORIES = [
    '2euro'  => ['name' => '2 Euro',  'value' => 2.00, 'image' => '2euro_common_new.jpg',  'parser' => 'parseTwoEuro'],
    '1euro'  => ['name' => '1 Euro',  'value' => 1.00, 'image' => '1euro_common_new.jpg',  'parser' => 'parseNationalSide'],
    '50cent' => ['name' => '50 Cent', 'value' => 0.50, 'image' => '50cent_common_new.jpg', 'parser' => 'parseNationalSide'],
    '20cent' => ['name' => '20 Cent', 'value' => 0.20, 'image' => '20cent_common_new.jpg', 'parser' => 'parseNationalSide'],
    '10cent' => ['name' => '10 Cent', 'value' => 0.10, 'image' => '10cent_common_new.png', 'parser' => 'parseNationalSide'],
    '5cent'  => ['name' => '5 Cent',  'value' => 0.05, 'image' => '5cent_common.jpg',      'parser' => 'parseNationalSide'],
    '2cent'  => ['name' => '2 Cent',  'value' => 0.02, 'image' => '2cent_common.jpg',      'parser' => 'parseNationalSide'],
    '1cent'  => ['name' => '1 Cent',  'value' => 0.01, 'image' => '1cent_common.jpg',      'parser' => 'parseNationalSide'],
];

// Each parser turns an image file name into a coin, or null if the name is not recognised.
// "label"/"sub"/"highlight" are for display, "order" decides the position inside its country,
// "year"/"issue"/"commemorative" are the data stored in the catalog table.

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
    $year = isset($m[3]) && $m[3] !== '' ? (int)$m[3] : null;
    $number = isset($m[4]) && $m[4] !== '' ? (int)$m[4] : 0;

    if ($regular) {
        $label = 'Regular';
        $sub = $year ? 'since ' . $year : '';
    } else {
        $label = (string)$year;
        $sub = $number ? 'Issue ' . $number : 'Commemorative';
    }

    // Regular coin first, then commemoratives by year
    return [
        'country'   => $countryNames[$m[1]] ?? $m[1],
        'label'     => $label,
        'sub'       => $sub,
        'highlight' => $regular,
        'order'     => [$regular ? 0 : 1, $year ?? 0, $number],
        'year'          => $year,
        'issue'         => $number,
        'commemorative' => !$regular,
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
    $sedeVacante = $extra === 'SedeVacante';
    $year = ctype_digit($extra) ? (int)$extra : null;

    if ($sedeVacante) {
        $label = 'Sede Vacante';
        $sub = 'Special issue';
    } elseif ($year) {
        $label = (string)$year;
        $sub = 'National side';
    } else {
        $label = 'Regular';
        $sub = 'National side';
    }

    // Designs by year, Sede Vacante last
    return [
        'country'   => str_replace('_', ' ', $m[1]),
        'label'     => $label,
        'sub'       => $sub,
        'highlight' => false,
        'order'     => [$sedeVacante ? 1 : 0, $year ?? 0],
        'year'          => $year,
        'issue'         => 0,
        'commemorative' => false,
    ];
}

/**
 * Reads all coin images of a category, grouped by country (A-Z) and sorted inside each country.
 *
 * @param string $type category key, e.g. "2euro"
 * @return array ['Greece' => [coin, coin...], ...]; each coin also has "path" (relative to APP_ROOT)
 */
function loadCategoryCoins($type)
{
    $category = CATEGORIES[$type] ?? null;
    $folder = COINS_DIR . '/' . $type;
    $countries = [];

    // the folder name comes only from known category keys, never straight from the URL
    if (!$category || !is_dir(APP_ROOT . '/' . $folder)) {
        return $countries;
    }

    foreach (scandir(APP_ROOT . '/' . $folder) as $file) {
        $coin = $category['parser']($file, $type);

        if (!$coin) {
            continue;
        }

        $coin['path'] = $folder . '/' . $file;
        $countries[$coin['country']][] = $coin;
    }

    ksort($countries);

    foreach ($countries as &$coins) {
        usort($coins, function ($a, $b) {
            return $a['order'] <=> $b['order'];
        });
    }
    unset($coins);

    return $countries;
}

/**
 * Display data (label, sub, country...) of one catalog image path,
 * e.g. "assets/images/coins/2euro/Griechenland2015.1.jpg".
 */
function describeCatalogImage($path)
{
    $type = basename(dirname($path));
    $category = CATEGORIES[$type] ?? null;

    return $category ? $category['parser'](basename($path), $type) : null;
}

/**
 * Category key of a face value in cents (200 => "2euro"), or null.
 */
function categoryOfCents($cents)
{
    foreach (CATEGORIES as $type => $category) {
        if ((int)round($category['value'] * 100) === (int)$cents) {
            return $type;
        }
    }

    return null;
}
