
<?php

define('DB_HOST', 'localhost');
define('DB_NAME', 'student_passwords');
define('DB_USER', 'passwords_user');
define('DB_PASS', '');

define('ENCRYPTION_KEY', 'assignment4-demo-encryption-key');

$dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';

try {
    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false
    ]);

    $pdo->exec("SET SESSION block_encryption_mode = 'aes-256-cbc'");

} catch (PDOException $e) {
    die('Database connection failed.');
}
