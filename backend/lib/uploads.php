<?php

/**
 * Storage of the photos taken by the user.
 *
 * A new photo first goes to uploads/pending/ with a random token as its name.
 * Only when the user confirms the coin is it moved to uploads/coins/ and saved in the database.
 */

const UPLOADS_DIR = 'uploads';
const MAX_PHOTO_BYTES = 8 * 1024 * 1024;

// Accepted image types => file extension
const PHOTO_TYPES = [
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
    'image/webp' => 'webp',
];

/**
 * Validates an uploaded photo and stores it as pending.
 *
 * @param array $file entry of $_FILES
 * @return array ['token' => ..., 'path' => absolute path]
 * @throws RuntimeException when the upload is missing or not a valid image
 */
function savePendingPhoto($file)
{
    if (!isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('No photo received');
    }

    if ($file['size'] > MAX_PHOTO_BYTES) {
        throw new RuntimeException('Photo is too large (max 8 MB)');
    }

    // Check the real content, not the name or the type sent by the browser
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);

    if (!isset(PHOTO_TYPES[$mime]) || getimagesize($file['tmp_name']) === false) {
        throw new RuntimeException('The file is not a JPEG, PNG or WebP image');
    }

    deleteOldPendingPhotos();

    $token = bin2hex(random_bytes(16));
    $path = pendingDir() . '/' . $token . '.' . PHOTO_TYPES[$mime];

    if (!move_uploaded_file($file['tmp_name'], $path)) {
        throw new RuntimeException('Could not save the photo');
    }

    return ['token' => $token, 'path' => $path];
}

/**
 * Finds the pending photo of a token.
 *
 * @return string|null absolute path, or null if the token is invalid or expired
 */
function findPendingPhoto($token)
{
    // a token is exactly 32 hex characters, so it can never point outside the folder
    if (!is_string($token) || !preg_match('/^[a-f0-9]{32}$/', $token)) {
        return null;
    }

    $matches = glob(pendingDir() . '/' . $token . '.*');

    return $matches ? $matches[0] : null;
}

// Where kept photos go: my photos of my coins, and images of coins added to the catalog
const PHOTO_FOLDERS = ['coins', 'catalog'];

/**
 * Moves a confirmed pending photo to uploads/coins/ (my photos) or uploads/catalog/
 * (images of new catalog coins).
 *
 * @return string path relative to the project root, as stored in the database
 */
function keepPhoto($pendingPath, $folder = 'coins')
{
    if (!in_array($folder, PHOTO_FOLDERS, true)) {
        throw new InvalidArgumentException('Unknown photo folder: ' . $folder);
    }

    $dir = APP_ROOT . '/' . UPLOADS_DIR . '/' . $folder;

    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }

    $relative = UPLOADS_DIR . '/' . $folder . '/' . basename($pendingPath);

    if (!rename($pendingPath, APP_ROOT . '/' . $relative)) {
        throw new RuntimeException('Could not store the photo');
    }

    return $relative;
}

/**
 * Deletes a kept photo (path as stored in the database, e.g. "uploads/coins/<token>.jpg").
 * Only files of uploads/coins/ or uploads/catalog/ with a token name can be deleted, so a
 * wrong value in the database can never remove anything else (like the original catalog
 * images in assets/).
 */
function deletePhoto($relativePath)
{
    $folders = implode('|', PHOTO_FOLDERS);

    if (!preg_match('#^' . UPLOADS_DIR . '/(' . $folders . ')/[a-f0-9]{32}\.(jpg|png|webp)$#', $relativePath)) {
        return;
    }

    $path = APP_ROOT . '/' . $relativePath;

    if (is_file($path)) {
        unlink($path);
    }
}

/**
 * Cuts the coin out of the photo, so it fills the picture.
 * The pending photo is replaced by the square, cropped JPEG.
 *
 * @param string $path pending photo
 * @param array  $box  [ymin, xmin, ymax, xmax] scaled to 0-1000 (from Gemini)
 * @return string|null path of the cropped photo, or null when no crop was needed or possible
 */
function cropCoin($path, $box)
{
    // GD is the PHP image extension; without it the full photo is used
    if (!function_exists('imagecreatefromstring') || !is_array($box) || count($box) !== 4) {
        return null;
    }

    [$top, $left, $bottom, $right] = array_map(function ($value) {
        return max(0, min(1000, (int)$value)) / 1000;
    }, $box);

    // The coin already fills most of the photo: nothing to gain
    if (($bottom - $top) * ($right - $left) > 0.5 || $bottom <= $top || $right <= $left) {
        return null;
    }

    $image = imagecreatefromstring(file_get_contents($path));

    if (!$image) {
        return null;
    }

    $width = imagesx($image);
    $height = imagesy($image);

    // Square around the centre of the coin, with a small margin, kept inside the photo
    $centerX = ($left + $right) / 2 * $width;
    $centerY = ($top + $bottom) / 2 * $height;
    $size = (int)min(
        max(($right - $left) * $width, ($bottom - $top) * $height) * 1.15,
        $width,
        $height
    );
    $x = (int)max(0, min($width - $size, $centerX - $size / 2));
    $y = (int)max(0, min($height - $size, $centerY - $size / 2));

    $outputSize = min($size, 800);
    $crop = imagecreatetruecolor($outputSize, $outputSize);
    imagecopyresampled($crop, $image, 0, 0, $x, $y, $outputSize, $outputSize, $size, $size);

    // Always saved as JPEG next to the original, which is then removed
    $cropPath = preg_replace('/\.\w+$/', '.jpg', $path);
    imagejpeg($crop, $cropPath, 90);

    if ($cropPath !== $path) {
        unlink($path);
    }

    return $cropPath;
}

function pendingDir()
{
    $dir = APP_ROOT . '/' . UPLOADS_DIR . '/pending';

    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }

    return $dir;
}

// Photos that were never confirmed are removed after a day
function deleteOldPendingPhotos()
{
    foreach (glob(pendingDir() . '/*') as $path) {
        if (filemtime($path) < time() - 86400) {
            unlink($path);
        }
    }
}
