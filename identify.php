<?php

/**
 * Identify Coin: photo -> recognition (Gemini) -> add to my collection.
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
    <link rel="stylesheet" href="<?= asset('style/identify.css') ?>">
    <link rel="stylesheet" href="<?= asset('style/photo-dialog.css') ?>">
    <title>Identify Coin - Coin Vault</title>
</head>
<body>
    <?php renderHeader('identify'); ?>

    <main class="identifyPage">
        <h1 class="sectionTitle">Identify a coin</h1>
        <p class="hint">Photograph the <strong>national side</strong> of the coin (the side with the country design), close up and on a plain background.</p>

        <!-- Opens the pop-up "new photo or from the gallery?" (choosePhoto in js/photo.js) -->
        <button type="button" class="cameraButton" id="cameraButton">
            <span class="cameraIcon" aria-hidden="true"></span>
            <span id="cameraButtonText">Take photo</span>
        </button>

        <div class="preview" id="preview" hidden>
            <img id="previewImage" alt="Your photo">
        </div>

        <div class="status" id="status" hidden></div>

        <section class="result" id="result" hidden>
            <p class="resultMessage" id="resultMessage"></p>
            <div class="candidates" id="candidateGrid"></div>

            <div class="actions">
                <button type="button" class="primaryButton" id="addButton" disabled>Add to my collection</button>
            </div>
        </section>
    </main>

    <script src="<?= asset('js/photo.js') ?>"></script>
    <script src="<?= asset('js/identify.js') ?>"></script>
    <script src="<?= asset('js/header.js') ?>"></script>
</body>
</html>
