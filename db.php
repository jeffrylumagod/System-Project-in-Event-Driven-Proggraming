<?php

const DB_HOST = 'localhost';
const DB_NAME = 'ecocollect';
const DB_USER = 'root';
const DB_PASS = '';

$dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';

try {
    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    die(
        'Database connection failed: ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') .
        '<br><br>Check that: (1) MySQL is running in the XAMPP control panel, ' .
        '(2) the "ecocollect" database exists in phpMyAdmin (import ecocollect.sql if not), ' .
        '(3) DB_USER / DB_PASS in db.php match your MySQL root credentials.'
    );
}
