<?php

/**
 * Home page: the coin categories.
 */

require __DIR__ . '/backend/lib/catalog.php';
require __DIR__ . '/backend/lib/view.php';
require __DIR__ . '/backend/lib/auth.php';
require __DIR__ . '/combonets/header.php';

requireLoginPage();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="<?= asset('style/header.css') ?>">
    <link rel="stylesheet" href="<?= asset('style/main.css') ?>">
    <title>Coin Vault</title>
</head>
<body>
    <?php renderHeader('home'); ?>

    <main>
        <h1 class="sectionTitle">Choose a coin category</h1>
        <div class="coinGrid">
            <a class="coinCard" href="coins.php?type=2euro">
                <img src="assets/images/mainMenu/2euro_common_new.jpg" alt="2 Euro coins">
                <span>2 Euro</span>
            </a>
            <a class="coinCard" href="coins.php?type=1euro">
                <img src="assets/images/mainMenu/1euro_common_new.jpg" alt="1 Euro coins">
                <span>1 Euro</span>
            </a>
            <a class="coinCard" href="coins.php?type=50cent">
                <img src="assets/images/mainMenu/50cent_common_new.jpg" alt="50 Cent coins">
                <span>50 Cent</span>
            </a>
            <a class="coinCard" href="coins.php?type=20cent">
                <img src="assets/images/mainMenu/20cent_common_new.jpg" alt="20 Cent coins">
                <span>20 Cent</span>
            </a>
            <a class="coinCard" href="coins.php?type=10cent">
                <img src="assets/images/mainMenu/10cent_common_new.png" alt="10 Cent coins">
                <span>10 Cent</span>
            </a>
            <a class="coinCard" href="coins.php?type=5cent">
                <img src="assets/images/mainMenu/5cent_common.jpg" alt="5 Cent coins">
                <span>5 Cent</span>
            </a>
            <a class="coinCard" href="coins.php?type=2cent">
                <img src="assets/images/mainMenu/2cent_common.jpg" alt="2 Cent coins">
                <span>2 Cent</span>
            </a>
            <a class="coinCard" href="coins.php?type=1cent">
                <img src="assets/images/mainMenu/1cent_common.jpg" alt="1 Cent coins">
                <span>1 Cent</span>
            </a>
        </div>
    </main>
    <script src="<?= asset('js/header.js') ?>"></script>
</body>
</html>
