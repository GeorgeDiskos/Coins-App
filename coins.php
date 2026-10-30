<?php

// "image" is the picture of the category (in assets/images/mainMenu) used on the home page and in the sidebar
$categories = [
    '2euro'  => ['name' => '2 Euro',  'short' => '2€',  'image' => '2euro_common_new.jpg',  'folder' => 'assets/images/2euroCollection/euro_coins_images', 'parser' => 'parseTwoEuro'],
    '1euro'  => ['name' => '1 Euro',  'short' => '1€',  'image' => '1euro_common_new.jpg',  'folder' => 'assets/images/1euroCollection/euro_coins_images', 'parser' => 'parseOneEuro'],
    '50cent' => ['name' => '50 Cent', 'short' => '50c', 'image' => '50cent_common_new.jpg', 'folder' => null, 'parser' => null],
    '20cent' => ['name' => '20 Cent', 'short' => '20c', 'image' => '20cent_common_new.jpg', 'folder' => null, 'parser' => null],
    '10cent' => ['name' => '10 Cent', 'short' => '10c', 'image' => '10cent_common_new.png', 'folder' => null, 'parser' => null],
    '5cent'  => ['name' => '5 Cent',  'short' => '5c',  'image' => '5cent_common.jpg',      'folder' => null, 'parser' => null],
    '2cent'  => ['name' => '2 Cent',  'short' => '2c',  'image' => null,                    'folder' => null, 'parser' => null],
    '1cent'  => ['name' => '1 Cent',  'short' => '1c',  'image' => null,                    'folder' => null, 'parser' => null],
];

// Each parser turns an image file name into a coin, or null if the name is not recognised.
// "order" decides the position of the coin inside its country.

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
    ];
}

// 1 euro file names use the English country names
// e.g. Belgium_1euro_2011.jpg, Andorra_1euro.jpg, San_Marino_1euro_2017.jpg, Vatican_City_1euro_SedeVacante.jpg
function parseOneEuro($file)
{
    if (!preg_match('/^([A-Za-z_]+?)_1euro(?:_(\d{4}|SedeVacante))?\.(jpg|gif|png)$/i', $file, $m)) {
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
    ];
}

$type = $_GET['type'] ?? '';
$category = $categories[$type] ?? null;

$countries = [];

if ($category && $category['folder']) {
    foreach (scandir(__DIR__ . '/' . $category['folder']) as $file) {
        $coin = $category['parser']($file);

        if (!$coin) {
            continue;
        }

        $coin['src'] = $category['folder'] . '/' . rawurlencode($file);
        $countries[$coin['country']][] = $coin;
    }

    ksort($countries);

    foreach ($countries as &$coins) {
        usort($coins, function ($a, $b) {
            return $a['order'] <=> $b['order'];
        });
    }
    unset($coins);
}

function e($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

// Adds the file's modification time to the URL so the browser never uses an old cached version
function asset($path)
{
    return e($path . '?v=' . filemtime(__DIR__ . '/' . $path));
}

function countryId($name)
{
    return 'country-' . strtolower(str_replace(' ', '-', $name));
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
    <header>
        <div class="logo">
            <img src="" alt="Coin Vault logo">
        </div>

        <div class="title">
            <h2>Coin Vault</h2>
        </div>

        <nav>
            <ul class="menu">
                <li class="menuItem"><a href="index.html">Home Page</a></li>
                <li class="menuItem"><a href="#">My Collection</a></li>
                <li class="menuItem"><a href="#">Global Coins</a></li>
            </ul>
        </nav>

        <div class="loginbtn">
            <a href="#">Log In</a>
        </div>

        <div class="registerbtn">
            <a href="#">Register</a>
        </div>
    </header>

    <div class="pageLayout">
        <aside class="sidebar">
            <h3 class="sidebarTitle">Categories</h3>
            <nav class="categoryNav">
                <?php foreach ($categories as $key => $cat): ?>
                    <a href="coins.php?type=<?= e($key) ?>" class="<?= $key === $type ? 'active' : '' ?>">
                        <?php if ($cat['image']): ?>
                            <img src="assets/images/mainMenu/<?= e($cat['image']) ?>" alt="">
                        <?php else: ?>
                            <span class="coinPlaceholder"><?= e($cat['short']) ?></span>
                        <?php endif; ?>
                        <?= e($cat['name']) ?>
                    </a>
                <?php endforeach; ?>
            </nav>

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
                                <div class="coinItem<?= $coin['highlight'] ? ' regular' : '' ?>">
                                    <img src="<?= e($coin['src']) ?>" alt="<?= e($name . ' ' . $coin['label']) ?>" loading="lazy">
                                    <span class="coinLabel"><?= e($coin['label']) ?></span>
                                    <span class="coinYear"><?= $coin['sub'] !== '' ? e($coin['sub']) : '&nbsp;' ?></span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </section>
                <?php endforeach; ?>
            <?php endif; ?>
        </main>
    </div>

    <script src="<?= asset('js/coins.js') ?>"></script>
</body>
</html>
