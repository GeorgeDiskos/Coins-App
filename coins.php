<?php

$categories = [
    '2euro'  => ['name' => '2 Euro',  'folder' => 'assets/images/2euroCollection/euro_coins_images'],
    '1euro'  => ['name' => '1 Euro',  'folder' => null],
    '50cent' => ['name' => '50 Cent', 'folder' => null],
    '20cent' => ['name' => '20 Cent', 'folder' => null],
    '10cent' => ['name' => '10 Cent', 'folder' => null],
    '5cent'  => ['name' => '5 Cent',  'folder' => null],
    '2cent'  => ['name' => '2 Cent',  'folder' => null],
    '1cent'  => ['name' => '1 Cent',  'folder' => null],
];

// Image file names use the German country names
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

$type = $_GET['type'] ?? '';
$category = $categories[$type] ?? null;

$countries = [];

if ($category && $category['folder']) {
    foreach (glob(__DIR__ . '/' . $category['folder'] . '/*.jpg') as $path) {
        $file = basename($path);

        // e.g. Griechenland2015.2.jpg, GriechenlandReg2002.jpg, BelgienReg.jpg
        if (!preg_match('/^([A-Za-z]+?)(Reg)?(\d{4})?(?:\.(\d+))?\.jpg$/', $file, $m)) {
            continue;
        }

        $key = $m[1];
        $name = $countryNames[$key] ?? $key;

        $countries[$name][] = [
            'src'     => $category['folder'] . '/' . rawurlencode($file),
            'regular' => !empty($m[2]),
            'year'    => isset($m[3]) && $m[3] !== '' ? (int)$m[3] : null,
            'number'  => isset($m[4]) && $m[4] !== '' ? (int)$m[4] : 0,
        ];
    }

    ksort($countries);

    // Regular coin first, then commemoratives by year
    foreach ($countries as &$coins) {
        usort($coins, function ($a, $b) {
            return [$b['regular'], $a['year'], $a['number']] <=> [$a['regular'], $b['year'], $b['number']];
        });
    }
    unset($coins);
}

function e($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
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
    <link rel="stylesheet" href="style/header.css">
    <link rel="stylesheet" href="style/main.css">
    <link rel="stylesheet" href="style/coins.css">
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

    <main>
        <a class="backLink" href="index.html">&larr; All categories</a>

        <?php if (!$category): ?>
            <h1 class="sectionTitle">Category not found</h1>
        <?php elseif (empty($countries)): ?>
            <h1 class="sectionTitle"><?= e($category['name']) ?> Coins</h1>
            <p class="emptyMessage">No coins have been added to this category yet.</p>
        <?php else: ?>
            <h1 class="sectionTitle"><?= e($category['name']) ?> Coins</h1>

            <nav class="countryNav">
                <?php foreach ($countries as $name => $coins): ?>
                    <a href="#<?= e(countryId($name)) ?>"><?= e($name) ?></a>
                <?php endforeach; ?>
            </nav>

            <?php foreach ($countries as $name => $coins): ?>
                <section class="countrySection" id="<?= e(countryId($name)) ?>">
                    <h2 class="countryTitle">
                        <?= e($name) ?>
                        <span class="countryCount"><?= count($coins) ?> coins</span>
                    </h2>

                    <div class="coinList">
                        <?php foreach ($coins as $coin): ?>
                            <div class="coinItem<?= $coin['regular'] ? ' regular' : '' ?>">
                                <img src="<?= e($coin['src']) ?>" alt="<?= e($name . ' ' . ($coin['regular'] ? 'regular coin' : $coin['year'])) ?>" loading="lazy">
                                <?php if ($coin['regular']): ?>
                                    <span class="coinLabel">Regular</span>
                                    <span class="coinYear"><?= $coin['year'] ? 'since ' . e($coin['year']) : '&nbsp;' ?></span>
                                <?php else: ?>
                                    <span class="coinLabel"><?= e($coin['year']) ?></span>
                                    <span class="coinYear"><?= $coin['number'] ? 'Issue ' . e($coin['number']) : 'Commemorative' ?></span>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php endforeach; ?>
        <?php endif; ?>
    </main>
</body>
</html>
