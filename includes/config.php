<?php

// MVC credentials definitions
define('DB_HOST', 'localhost');
define('DB_NAME', 'student_passwords');
define('DB_USER', 'passwords_user');
define('DB_PASS', ''); // Keep entirely empty

try{
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4", DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
}catch (PDOException $e){
    die("Database engine connectivity initialization failure: " . $e->getMessage());
}
