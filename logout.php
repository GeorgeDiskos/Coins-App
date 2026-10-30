<?php

/**
 * Log out (only by POST, from the button in the header, so a link or an image on
 * another website cannot log me out).
 */

require __DIR__ . '/backend/lib/auth.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    logout();
}

header('Location: login.php');
exit;
