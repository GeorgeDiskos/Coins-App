<?php

/**
 * Login page. The form is sent to this same page (POST); after a successful login
 * the browser goes to the page it came from ("next"), or to the home page.
 */

require __DIR__ . '/backend/lib/catalog.php';
require __DIR__ . '/backend/lib/view.php';
require __DIR__ . '/backend/lib/auth.php';

$next = safeNextPage($_GET['next'] ?? $_POST['next'] ?? null);
$error = null;
$username = '';

if (currentUser()) {
    header('Location: ' . $next);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim((string)($_POST['username'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    try {
        require __DIR__ . '/backend/db/config.php';
        $error = attemptLogin($pdo, $username, $password);
    } catch (PDOException $e) {
        $error = 'The database is not available right now.';
    }

    if ($error === null) {
        // Redirect after POST: refreshing the next page does not send the password again
        header('Location: ' . $next);
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="<?= asset('style/header.css') ?>">
    <link rel="stylesheet" href="<?= asset('style/login.css') ?>">
    <title>Log In - Coin Vault</title>
</head>
<body class="loginPage">
    <main class="loginBox">
        <div class="loginBrand">
            <span class="brandMark" aria-hidden="true">&euro;</span>
            <span class="loginBrandName">Coin Vault</span>
        </div>

        <h1>Log in</h1>

        <?php if ($error): ?>
            <p class="loginError" role="alert"><?= e($error) ?></p>
        <?php endif; ?>

        <form method="post" action="login.php">
            <input type="hidden" name="next" value="<?= e($next) ?>">

            <label for="username">Username</label>
            <input type="text" id="username" name="username" value="<?= e($username) ?>"
                autocomplete="username" autocapitalize="none" required <?= $username === '' ? 'autofocus' : '' ?>>

            <label for="password">Password</label>
            <input type="password" id="password" name="password"
                autocomplete="current-password" required <?= $username !== '' ? 'autofocus' : '' ?>>

            <button type="submit">Log in</button>
        </form>
    </main>
</body>
</html>
