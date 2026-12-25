<?php
// Malaysia time, so deadline rules (e.g. 2 hours before a consultation) are calculated correctly.
date_default_timezone_set('Asia/Kuala_Lumpur');

// Database connection (PDO). Every page that needs the database includes this file.
// Default XAMPP settings: user "root", empty password.
$host = 'localhost';
$dbname = 'scbs_db';
$dbuser = 'root';
$dbpass = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $dbuser, $dbpass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    if (PHP_SAPI === 'cli') {
        fwrite(STDERR, "Database connection failed. Is MySQL running and scbs_db imported?\n");
        exit(1);
    }
    die('Database connection failed. Is MySQL running and scbs_db imported?');
}
