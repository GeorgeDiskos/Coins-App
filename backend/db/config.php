<?php

// Connection data comes from backend/config/secrets.php (not in git):
// the same code runs on the laptop and on the hosting, only secrets.php differs.
$secrets = require __DIR__ . '/../config/secrets.php';

$host = $secrets['db_host'];
$port = $secrets['db_port'];
$db   = $secrets['db_name'];
$user = $secrets['db_user'];
$pass = $secrets['db_pass'];
$charset = 'utf8mb4';

$dsn = "mysql:host={$host};port={$port};dbname={$db};charset={$charset}";

$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
    // Strict mode: invalid data (e.g. NULL in a NOT NULL column) is rejected with an error
    // instead of being silently changed. XAMPP is not strict by default, most hosts are.
    PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4, SESSION sql_mode = 'STRICT_ALL_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION'"
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
}catch(\PDOException $e){
    throw new \PDOException($e->getMessage(), (int)$e->getCode());
}
