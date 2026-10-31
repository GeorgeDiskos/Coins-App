<?php

/**
 * Prepares an update for the hosting: a ZIP with only the files that changed since the
 * last upload, ready for "Upload & Unzip" in the InfinityFree File Manager.
 *
 * Run from the project folder, after committing the new features:
 *
 *     php backend/scripts/make_update.php                  -> deploy/update-<date>.zip
 *     php backend/scripts/make_update.php --mark-deployed  -> after uploading: remember this version
 *
 * The last uploaded version is the git tag "deployed". Only committed files go into the ZIP
 * (git archive), so secrets.php, my photos and the sessions can never end up in it.
 */

if (PHP_SAPI !== 'cli') {
    exit('Run this script from the command line.');
}

const DEPLOY_TAG = 'deployed';

chdir(__DIR__ . '/../..');

// Runs a git command and returns its output lines (stops with the error when it fails)
function git($arguments)
{
    exec('git ' . $arguments . ' 2>&1', $output, $status);

    if ($status !== 0) {
        fwrite(STDERR, "git $arguments failed:\n" . implode("\n", $output) . "\n");
        exit(1);
    }

    return $output;
}

if (in_array('--mark-deployed', $argv, true)) {
    git('tag -f ' . DEPLOY_TAG . ' HEAD');
    echo "OK: the current commit is marked as uploaded (tag '" . DEPLOY_TAG . "').\n";
    exit(0);
}

exec('git rev-parse --verify --quiet ' . DEPLOY_TAG, $unused, $tagMissing);

if ($tagMissing) {
    fwrite(STDERR, "There is no '" . DEPLOY_TAG . "' tag yet: mark the version that is on the hosting first:\n");
    fwrite(STDERR, "    php backend/scripts/make_update.php --mark-deployed\n");
    exit(1);
}

if (git('status --porcelain --untracked-files=no')) {
    echo "Warning: there are changes that are not committed yet; they are NOT in the update.\n\n";
}

// A = added, M = modified, D = deleted, R = renamed (old and new name)
$changed = [];
$deleted = [];

foreach (git('diff --name-status --no-renames ' . DEPLOY_TAG . ' HEAD') as $line) {
    [$status, $path] = explode("\t", $line, 2);

    if ($status === 'D') {
        $deleted[] = $path;
    } else {
        $changed[] = $path;
    }
}

if (!$changed && !$deleted) {
    echo "Nothing changed since the last upload.\n";
    exit(0);
}

if ($changed) {
    if (!is_dir('deploy')) {
        mkdir('deploy');
    }

    $zip = 'deploy/update-' . date('Y-m-d-Hi') . '.zip';
    $files = implode(' ', array_map('escapeshellarg', $changed));
    git('archive --format=zip -o ' . escapeshellarg($zip) . ' HEAD -- ' . $files);

    echo "1. In the File Manager, open htdocs and use \"Upload & Unzip\" with:\n";
    echo "       $zip\n";
    echo "   It contains " . count($changed) . " file(s):\n";

    foreach ($changed as $path) {
        echo "       $path\n";
    }
}

if ($deleted) {
    echo "\n2. Delete these files on the server (they were removed from the project):\n";

    foreach ($deleted as $path) {
        echo "       $path\n";
    }
}

// Database changes are SQL files in backend/db/migrations, run once in phpMyAdmin
$migrations = array_filter($changed, function ($path) {
    return strpos($path, 'backend/db/migrations/') === 0 && substr($path, -4) === '.sql';
});

if ($migrations) {
    echo "\n3. Database changes: in the hosting's phpMyAdmin, Import these files (in this order):\n";

    foreach ($migrations as $path) {
        echo "       $path\n";
    }
}

echo "\nWhen the update works on the hosting, run:\n";
echo "    php backend/scripts/make_update.php --mark-deployed\n";
