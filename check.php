<?php

/**
 * Setup check for a new server (e.g. the hosting): shows with ✓ / ✗ whether everything
 * the app needs is there. It shows no passwords or keys.
 * It works without login (the login itself needs the database), so delete it from the
 * server once everything is green.
 */

require __DIR__ . '/backend/lib/catalog.php';
require __DIR__ . '/backend/lib/view.php';

$checks = [];

$checks['PHP 7.4 or newer (' . PHP_VERSION . ')'] = version_compare(PHP_VERSION, '7.4', '>=');
$checks['PDO MySQL extension'] = extension_loaded('pdo_mysql');
$checks['cURL extension (for Gemini)'] = function_exists('curl_init');
$checks['GD extension (cuts the coin out of photos)'] = function_exists('imagecreatefromstring');
$checks['fileinfo extension (checks uploaded photos)'] = class_exists('finfo');
$checks['backend/config/secrets.php exists'] = is_file(__DIR__ . '/backend/config/secrets.php');

// Database: connection and the tables with data
$dbOk = false;

if ($checks['backend/config/secrets.php exists']) {
    try {
        require __DIR__ . '/backend/db/config.php';
        $dbOk = true;
        $checks['Database connection'] = true;
        $checks['Catalog imported (' . $pdo->query('SELECT COUNT(*) FROM catalog_coins')->fetchColumn() . ' coins)']
            = $pdo->query('SELECT COUNT(*) FROM catalog_coins')->fetchColumn() > 0;
        $checks['User account exists'] = $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn() > 0;
    } catch (PDOException $e) {
        $checks['Database connection'] = false;
    }
}

// Folders PHP must write into
foreach (['uploads', 'backend/sessions'] as $folder) {
    $path = __DIR__ . '/' . $folder;
    $checks["Folder $folder is writable"] = is_dir($path) && is_writable($path);
}

// Every image the catalog table points to must exist on the server
if ($dbOk) {
    $missing = 0;

    foreach ($pdo->query('SELECT image_path FROM catalog_coins')->fetchAll(PDO::FETCH_COLUMN) as $image) {
        if (!is_file(__DIR__ . '/' . $image)) {
            $missing++;
        }
    }

    $checks["Catalog images uploaded ($missing missing)"] = $missing === 0;
}

// Outgoing connection to Gemini (a request without key: any HTTP answer means the server can reach it)
$curl = curl_init('https://generativelanguage.googleapis.com/v1beta/models');
curl_setopt_array($curl, [CURLOPT_NOBODY => true, CURLOPT_TIMEOUT => 10, CURLOPT_RETURNTRANSFER => true]);
curl_exec($curl);
$checks['Server can reach Gemini'] = curl_getinfo($curl, CURLINFO_HTTP_CODE) > 0;

$checks['Max execution time ≥ 60 s (now ' . ini_get('max_execution_time') . ' s)']
    = (int)ini_get('max_execution_time') === 0 || (int)ini_get('max_execution_time') >= 60;
$checks['Uploads up to 8 MB (now ' . ini_get('upload_max_filesize') . ')']
    = (int)ini_get('upload_max_filesize') >= 8 || stripos(ini_get('upload_max_filesize'), 'G') !== false;

$allOk = !in_array(false, $checks, true);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex">
    <title>Setup check - Coin Vault</title>
    <style>
        body{ font-family: "Segoe UI", Arial, sans-serif; max-width: 640px; margin: 30px auto; padding: 0 16px; color: #333; }
        li{ list-style: none; padding: 6px 0; border-bottom: 1px solid #eee; }
        .ok{ color: #27ae60; font-weight: 700; }
        .fail{ color: #c0392b; font-weight: 700; }
        .summary{ padding: 12px; border-radius: 10px; background: #eef6ee; }
        .summary.bad{ background: #fbeae8; }
    </style>
</head>
<body>
    <h1>Coin Vault: setup check</h1>
    <ul>
        <?php foreach ($checks as $label => $ok): ?>
            <li><span class="<?= $ok ? 'ok' : 'fail' ?>"><?= $ok ? '&#10003;' : '&#10007;' ?></span> <?= e($label) ?></li>
        <?php endforeach; ?>
    </ul>
    <p class="summary <?= $allOk ? '' : 'bad' ?>">
        <?= $allOk ? 'Everything is ready. Delete check.php from the server.' : 'Some checks failed (see the ✗ lines).' ?>
    </p>
</body>
</html>
