CREATE DATABASE IF NOT EXISTS student_passwords
    CHARACTER SET utf8mb4;

USE student_passwords;

CREATE TABLE IF NOT EXISTS websites (
    website_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    site_name VARCHAR(150) NOT NULL,
    url VARCHAR(2048) NOT NULL,
    UNIQUE (site_name)
);

CREATE TABLE IF NOT EXISTS users (
    user_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(254) NOT NULL,
    UNIQUE (email)
);

CREATE TABLE IF NOT EXISTS password_entries (
    entry_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    website_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NOT NULL,
    username VARCHAR(150) NOT NULL,
    encrypted_password BLOB NOT NULL,
    comment TEXT,
    CONSTRAINT fk_entry_website
        FOREIGN KEY (website_id) REFERENCES websites (website_id),
    CONSTRAINT fk_entry_user
        FOREIGN KEY (user_id) REFERENCES users (user_id)
);

CREATE USER IF NOT EXISTS 'passwords_user'@'localhost';

GRANT SELECT, INSERT, UPDATE, DELETE
    ON student_passwords.* TO 'passwords_user'@'localhost';