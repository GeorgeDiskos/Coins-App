<?php

/**
 * Small helpers for the HTML pages.
 * Needs APP_ROOT (from catalog.php).
 */

// Escapes text for HTML
function e($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

// Adds the file's modification time to the URL so the browser never uses an old cached version
function asset($path)
{
    return e($path . '?v=' . filemtime(APP_ROOT . '/' . $path));
}

// URL of an image path: each part encoded, slashes kept
function imageUrl($path)
{
    return implode('/', array_map('rawurlencode', explode('/', $path)));
}

function countryId($name)
{
    return 'country-' . strtolower(str_replace(' ', '-', $name));
}
