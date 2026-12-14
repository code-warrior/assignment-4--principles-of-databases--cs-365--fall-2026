
CREATE DATABASE IF NOT EXISTS student_passwords;

CREATE USER IF NOT EXISTS 'passwords_user'@'localhost'
IDENTIFIED BY '';

GRANT SELECT, INSERT, UPDATE, DELETE
ON student_passwords.*
TO 'passwords_user'@'localhost';

USE student_passwords;

CREATE TABLE IF NOT EXISTS websites (
    website_id INT AUTO_INCREMENT PRIMARY KEY,
    site_name VARCHAR(255) NOT NULL,
    url VARCHAR(500) NOT NULL,
    UNIQUE (site_name, url)
);

CREATE TABLE IF NOT EXISTS accounts (
    account_id INT AUTO_INCREMENT PRIMARY KEY,
    website_id INT NOT NULL,
    email VARCHAR(255),
    username VARCHAR(255),
    password VARCHAR(255) NOT NULL,
    comment TEXT,
    FOREIGN KEY (website_id)
        REFERENCES websites(website_id)
        ON DELETE CASCADE
);
