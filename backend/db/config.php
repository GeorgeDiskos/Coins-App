<?php

$host = 'localhost';
$db   = 'coins app';
$user = 'root';
$pass = '';
$charset = 'utf8mb4';

try{
    $conn = new PDO("mysql:host=$host;dbname=$db;")
}