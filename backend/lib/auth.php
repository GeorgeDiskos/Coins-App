<?php

/**
 * Login of the (single) user, with PHP sessions.
 *
 * Pages call requireLoginPage(), API endpoints get requireLoginApi() through api.php.
 */

// Stay logged in for 30 days (no need to type the password on the phone every time)
const SESSION_LIFETIME = 30 * 24 * 60 * 60;

// Password guessing: after this many failures from one IP address, wait this long
const MAX_FAILED_LOGINS = 5;
const FAILED_LOGIN_WINDOW_MINUTES = 15;

/**
 * Starts the session once, with safe cookie settings.
 */
function startSession()
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    // Our own session folder: the 30-day lifetime is not cut short by other sites on the same
    // server, which may clean the shared folder much more often. Protected by its .htaccess.
    $sessionDir = __DIR__ . '/../sessions';

    if (!is_dir($sessionDir)) {
        mkdir($sessionDir, 0700, true);
    }

    session_save_path($sessionDir);
    ini_set('session.gc_maxlifetime', (string)SESSION_LIFETIME);
    ini_set('session.use_strict_mode', '1');

    session_name('coinvault_session');
    session_set_cookie_params([
        'lifetime' => SESSION_LIFETIME,
        'path'     => '/',
        'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',  // HTTPS only, when online
        'httponly' => true,     // JavaScript cannot read the cookie
        'samesite' => 'Lax',    // other sites cannot send POST/DELETE requests with my cookie
    ]);

    session_start();
}

/**
 * The logged-in user (['id' => ..., 'username' => ...]) or null.
 */
function currentUser()
{
    startSession();
    return $_SESSION['user'] ?? null;
}

/**
 * For pages: sends a visitor who is not logged in to the login page,
 * which brings them back here afterwards.
 */
function requireLoginPage()
{
    if (currentUser()) {
        return;
    }

    $next = basename($_SERVER['SCRIPT_NAME']) . (empty($_SERVER['QUERY_STRING']) ? '' : '?' . $_SERVER['QUERY_STRING']);
    header('Location: login.php?next=' . rawurlencode($next));
    exit;
}

/**
 * For the API: answers 401 when not logged in (the app then shows the login page).
 */
function requireLoginApi()
{
    if (currentUser()) {
        return;
    }

    http_response_code(401);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['status' => 'error', 'message' => 'Please log in']);
    exit;
}

/**
 * Checks the username and password and starts the logged-in session.
 *
 * @return string|null null when logged in, otherwise the message to show
 */
function attemptLogin(PDO $pdo, $username, $password)
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';

    if (tooManyFailedLogins($pdo, $ip)) {
        return 'Too many wrong attempts. Please wait ' . FAILED_LOGIN_WINDOW_MINUTES . ' minutes and try again.';
    }

    $query = $pdo->prepare('SELECT id, username, password_hash FROM users WHERE username = ?');
    $query->execute([$username]);
    $user = $query->fetch();

    // password_verify runs even for an unknown user (against the hash of a random password),
    // so the answer takes the same time and does not reveal which usernames exist
    $hash = $user['password_hash'] ?? '$2y$10$u7vUV0XGYmccU.t/CaRvhu/wKIExpPcAH5JJ.CU6vHu9n0xPAaIri';
    $valid = password_verify($password, $hash) && $user;

    if (!$valid) {
        $insert = $pdo->prepare('INSERT INTO login_attempts (ip) VALUES (?)');
        $insert->execute([$ip]);
        return 'Wrong username or password.';
    }

    $clear = $pdo->prepare('DELETE FROM login_attempts WHERE ip = ?');
    $clear->execute([$ip]);

    // New session id after login, so an id known before the login is worthless
    startSession();
    session_regenerate_id(true);
    $_SESSION['user'] = ['id' => (int)$user['id'], 'username' => $user['username']];

    return null;
}

function tooManyFailedLogins(PDO $pdo, $ip)
{
    $query = $pdo->prepare(
        'SELECT COUNT(*) FROM login_attempts
         WHERE ip = ? AND attempted_at > NOW() - INTERVAL ' . FAILED_LOGIN_WINDOW_MINUTES . ' MINUTE'
    );
    $query->execute([$ip]);

    return $query->fetchColumn() >= MAX_FAILED_LOGINS;
}

function logout()
{
    startSession();
    $_SESSION = [];

    $cookie = session_get_cookie_params();
    setcookie(session_name(), '', [
        'expires'  => time() - 3600,
        'path'     => $cookie['path'],
        'secure'   => $cookie['secure'],
        'httponly' => $cookie['httponly'],
        'samesite' => $cookie['samesite'],
    ]);

    session_destroy();
}

/**
 * Only local pages are allowed after login (e.g. "coin.php?id=12"),
 * so the login link cannot be used to send someone to another website.
 */
function safeNextPage($next)
{
    if (is_string($next) && preg_match('/^[a-z0-9-]+\.php(\?[^\s#]*)?$/i', $next)) {
        return $next;
    }

    return 'index.php';
}
