<?php

/**
 * Creates the user account, or changes its password.
 * Run it from the project folder (the password is never written to a file or the code):
 *
 *     php backend/scripts/set_password.php <username>
 */

if (PHP_SAPI !== 'cli') {
    exit('Run this script from the command line.');
}

const MIN_PASSWORD_LENGTH = 8;

$username = trim($argv[1] ?? '');

if ($username === '' || !preg_match('/^[A-Za-z0-9_.-]{3,50}$/', $username)) {
    fwrite(STDERR, "Usage: php backend/scripts/set_password.php <username>\n");
    fwrite(STDERR, "The username: 3-50 letters, digits, _ . or -\n");
    exit(1);
}

require __DIR__ . '/../db/config.php';

$password = askPassword('New password: ');
$repeat = askPassword('Repeat password: ');

if ($password !== $repeat) {
    fwrite(STDERR, "The passwords are not the same. Nothing changed.\n");
    exit(1);
}

if (mb_strlen($password) < MIN_PASSWORD_LENGTH) {
    fwrite(STDERR, 'The password must have at least ' . MIN_PASSWORD_LENGTH . " characters. Nothing changed.\n");
    exit(1);
}

$query = $pdo->prepare(
    'INSERT INTO users (username, password_hash) VALUES (:username, :hash)
     ON DUPLICATE KEY UPDATE password_hash = VALUES(password_hash)'
);
$query->execute(['username' => $username, 'hash' => password_hash($password, PASSWORD_DEFAULT)]);

echo $query->rowCount() === 1 ? "User '$username' created.\n" : "Password of '$username' changed.\n";


/**
 * Reads a password from the keyboard. On Linux/macOS the typing is hidden;
 * the Windows console has no simple way to hide it, so make sure nobody is watching.
 */
function askPassword($prompt)
{
    echo $prompt;

    $hide = DIRECTORY_SEPARATOR === '/' && stream_isatty(STDIN);

    if ($hide) {
        shell_exec('stty -echo');
    }

    $password = rtrim((string)fgets(STDIN), "\r\n");

    if ($hide) {
        shell_exec('stty echo');
        echo "\n";
    }

    return $password;
}
