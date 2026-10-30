<?php

/**
 * Helpers shared by the JSON API endpoints in backend/api/.
 *
 * Including this file is enough to protect an endpoint: it answers 401 to anyone
 * who is not logged in, before the endpoint runs.
 */

require_once __DIR__ . '/auth.php';

requireLoginApi();

/**
 * Sends a JSON response and stops the script.
 */
function jsonResponse(array $data, $status = 200)
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function jsonError($message, $status = 400)
{
    jsonResponse(['status' => 'error', 'message' => $message], $status);
}

function requireMethod($method)
{
    if ($_SERVER['REQUEST_METHOD'] !== $method) {
        jsonError('Method not allowed', 405);
    }
}

/**
 * Returns the PDO connection, or answers with a JSON error when the database is down.
 */
function database()
{
    try {
        require __DIR__ . '/../db/config.php';
        return $pdo;
    } catch (PDOException $e) {
        jsonError('Database is not available', 503);
    }
}

/**
 * Reads the JSON body of a POST/PUT request.
 */
function jsonBody()
{
    $data = json_decode(file_get_contents('php://input'), true);

    if (!is_array($data)) {
        jsonError('Invalid JSON body');
    }

    return $data;
}
