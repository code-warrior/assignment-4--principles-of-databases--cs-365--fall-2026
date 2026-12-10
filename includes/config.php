<?php

// Assignment 4
// Principles of Databases - CS 365
// Fall 2026

// Database connection settings.
$host = 'localhost';
$database = 'student_passwords';
$username = 'passwords_user';
$password = '';

// Encryption key used for the sample account passwords.
$encryption_key = 'CS365Key';

// Create the database connection using PDO.
try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$database;charset=utf8mb4",
        $username,
        $password
    );

    // Configure PDO to report database errors.
    $pdo->setAttribute(
        PDO::ATTR_ERRMODE,
        PDO::ERRMODE_EXCEPTION
    );

    // Return query results as associative arrays.
    $pdo->setAttribute(
        PDO::ATTR_DEFAULT_FETCH_MODE,
        PDO::FETCH_ASSOC
    );

} catch (PDOException $e) {
    exit('Database connection failed.');
}
