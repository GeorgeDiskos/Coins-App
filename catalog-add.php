<?php

/**
 * Add a NEW coin to the catalog (a coin that just came out, e.g. this year's commemoratives).
 * Choose an image, Gemini fills in the form, I check it and save: the coin then shows up
 * in Global Coins like the others, and can be added to my collection.
 *
 * catalog-add.php?type=2euro   (the value preselected in the form)
 */

require __DIR__ . '/backend/lib/catalog.php';
require __DIR__ . '/backend/lib/view.php';
require __DIR__ . '/backend/lib/auth.php';
require __DIR__ . '/combonets/header.php';

requireLoginPage();

$type = isset(CATEGORIES[$_GET['type'] ?? '']) ? $_GET['type'] : '2euro';
$countries = [];

try {
    require __DIR__ . '/backend/db/config.php';
    $countries = $pdo->query('SELECT code, name FROM countries ORDER BY name')->fetchAll(PDO::FETCH_KEY_PAIR);
} catch (PDOException $e) {
    // the page shows that the database is not available
}

$maxYear = (int)date('Y') + 1;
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
    <link rel="stylesheet" href="<?= asset('style/catalog-add.css') ?>">
    <title>New Coin in the Catalog - Coin Vault</title>
</head>
<body>
    <?php renderHeader('coins'); ?>

    <main class="coinPage catalogAddPage">
        <p class="coinPageBack"><a href="coins.php?type=<?= e($type) ?>">&larr; Global Coins</a></p>

        <h1 class="coinTitle">New coin in the catalog</h1>
        <p class="pageHint">
            For coins that just came out, e.g. this year's commemoratives.
            Choose an image of the coin (a photo, or an image saved from the ECB website):
            the form is filled in automatically, check it and save.
        </p>

        <?php if (!$countries): ?>
            <p class="pageStatus error">The database is not available right now.</p>
        <?php else: ?>
            <div class="addLayout">
                <!-- Opens "new photo or from the gallery?" (choosePhoto in js/photo.js) -->
                <button type="button" class="imagePicker" id="imagePicker">
                    <img id="imagePreview" alt="Image of the new coin" hidden>
                    <span class="imagePickerText" id="imagePickerText">
                        <span class="galleryIcon" aria-hidden="true"></span>
                        Choose the image
                    </span>
                </button>

                <form class="catalogForm" id="catalogForm" novalidate>
                    <p class="pageStatus" id="formStatus" hidden></p>

                    <label for="type">Value</label>
                    <select id="type" name="type">
                        <?php foreach (CATEGORIES as $key => $cat): ?>
                            <option value="<?= e($key) ?>"<?= $key === $type ? ' selected' : '' ?>><?= e($cat['name']) ?></option>
                        <?php endforeach; ?>
                    </select>

                    <label for="country">Country</label>
                    <select id="country" name="country_code">
                        <option value="">Choose...</option>
                        <?php foreach ($countries as $code => $name): ?>
                            <option value="<?= e($code) ?>"><?= e($name) ?></option>
                        <?php endforeach; ?>
                    </select>

                    <label for="year">Year</label>
                    <input type="number" id="year" name="year" min="1999" max="<?= $maxYear ?>" inputmode="numeric" placeholder="e.g. <?= (int)date('Y') ?>">

                    <label class="checkboxLabel" id="commemorativeLabel">
                        <input type="checkbox" id="commemorative" name="is_commemorative">
                        Commemorative coin (2 Euro only)
                    </label>

                    <label for="title">Name <span class="optional">(optional)</span></label>
                    <input type="text" id="title" name="title" maxlength="255"
                        placeholder="Theme of a commemorative, or the name of a special issue">

                    <!-- Coins already in the catalog for this value / country / year, to avoid duplicates -->
                    <div class="similarCoins" id="similarCoins" hidden>
                        <p class="similarTitle" id="similarTitle"></p>
                        <div class="similarList" id="similarList"></div>
                    </div>

                    <button type="submit" class="pageButton primary" id="saveButton" disabled>Add to the catalog</button>
                    <p class="saveHint" id="saveHint">Choose the image of the coin first.</p>
                </form>
            </div>
        <?php endif; ?>
    </main>

    <script src="<?= asset('js/header.js') ?>"></script>
    <script src="<?= asset('js/photo.js') ?>"></script>
    <script src="<?= asset('js/catalog-add.js') ?>"></script>
</body>
</html>
