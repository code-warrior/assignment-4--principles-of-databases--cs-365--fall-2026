-- Remove existing database and database user
DROP DATABASE IF EXISTS student_passwords;

DROP USER IF EXISTS 'passwords_user'@'localhost';

-- Create database
CREATE DATABASE student_passwords;

USE student_passwords;

-- Create database user without a password
CREATE USER 'passwords_user'@'localhost';

GRANT SELECT, INSERT, UPDATE, DELETE
ON student_passwords.*
TO 'passwords_user'@'localhost';


SET block_encryption_mode = 'aes-256-cbc';

SET @key_str = UNHEX(SHA2('assignment4-demo-encryption-key', 512));


-- TABLE 1: users


CREATE TABLE users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    first_name VARCHAR(50) NOT NULL,
    last_name VARCHAR(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


-- TABLE 2: websites


CREATE TABLE websites (
    website_id INT AUTO_INCREMENT PRIMARY KEY,
    website_name VARCHAR(100) NOT NULL,
    url VARCHAR(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


-- TABLE 3: passwords

CREATE TABLE passwords (
    password_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    website_id INT NOT NULL,
    email VARCHAR(100) NOT NULL,
    username VARCHAR(50) NOT NULL,
    password VARBINARY(255) NOT NULL,
    iv BINARY(16) NOT NULL,
    comment TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_passwords_users
        FOREIGN KEY (user_id)
        REFERENCES users(user_id),

    CONSTRAINT fk_passwords_websites
        FOREIGN KEY (website_id)
        REFERENCES websites(website_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


INSERT INTO users (first_name, last_name)
VALUES ('Alex', 'Jones');

INSERT INTO websites (website_name, url)
VALUES
    ('MySQL', 'https://www.mysql.com'),
    ('GitHub', 'https://github.com'),
    ('Discord', 'https://discord.com'),
    ('Wikipedia', 'https://www.wikipedia.org'),
    ('Example', 'http://example.com'),
    ('Reddit', 'https://www.reddit.com'),
    ('Stack Overflow', 'https://stackoverflow.com'),
    ('OpenAI', 'https://openai.com'),
    ('Test Site', 'http://testsite.com'),
    ('Sample App', 'http://sampleapp.com');

-- Each entry receives its own initialization vector.

SET @iv = RANDOM_BYTES(16);

INSERT INTO passwords
    (user_id, website_id, email, username, password, iv, comment)
VALUES
    (1, 1, 'alex.jones@example.com', 'alexj',
     AES_ENCRYPT('BlueTiger123!', @key_str, @iv),
     @iv, 'Database account');

SET @iv = RANDOM_BYTES(16);

INSERT INTO passwords
    (user_id, website_id, email, username, password, iv, comment)
VALUES
    (1, 2, 'alex.jones@example.com', 'alexj',
     AES_ENCRYPT('RedDragon456!', @key_str, @iv),
     @iv, 'Code repository');

SET @iv = RANDOM_BYTES(16);

INSERT INTO passwords
    (user_id, website_id, email, username, password, iv, comment)
VALUES
    (1, 3, 'alex.jones@example.com', 'alexj',
     AES_ENCRYPT('GreenFox789!', @key_str, @iv),
     @iv, 'Chat account');

SET @iv = RANDOM_BYTES(16);

INSERT INTO passwords
    (user_id, website_id, email, username, password, iv, comment)
VALUES
    (1, 4, 'alex.jones@example.com', 'alexj',
     AES_ENCRYPT('YellowBear321!', @key_str, @iv),
     @iv, 'Reference account');

SET @iv = RANDOM_BYTES(16);

INSERT INTO passwords
    (user_id, website_id, email, username, password, iv, comment)
VALUES
    (1, 5, 'alex.jones@example.com', 'alexj',
     AES_ENCRYPT('PurpleCat654!', @key_str, @iv),
     @iv, 'Testing account');

SET @iv = RANDOM_BYTES(16);

INSERT INTO passwords
    (user_id, website_id, email, username, password, iv, comment)
VALUES
    (1, 6, 'alex.jones@example.com', 'alexj',
     AES_ENCRYPT('OrangeWolf987!', @key_str, @iv),
     @iv, 'Forum account');

SET @iv = RANDOM_BYTES(16);

INSERT INTO passwords
    (user_id, website_id, email, username, password, iv, comment)
VALUES
    (1, 7, 'alex.jones@example.com', 'alexj',
     AES_ENCRYPT('SilverHawk111!', @key_str, @iv),
     @iv, 'Programming account');

SET @iv = RANDOM_BYTES(16);

INSERT INTO passwords
    (user_id, website_id, email, username, password, iv, comment)
VALUES
    (1, 8, 'alex.jones@example.com', 'alexj',
     AES_ENCRYPT('GoldenLion222!', @key_str, @iv),
     @iv, 'AI account');

SET @iv = RANDOM_BYTES(16);

INSERT INTO passwords
    (user_id, website_id, email, username, password, iv, comment)
VALUES
    (1, 9, 'alex.jones@example.com', 'alexj',
     AES_ENCRYPT('BlackPanda333!', @key_str, @iv),
     @iv, 'Test website');

SET @iv = RANDOM_BYTES(16);

INSERT INTO passwords
    (user_id, website_id, email, username, password, iv, comment)
VALUES
    (1, 10, 'alex.jones@example.com', 'alexj',
     AES_ENCRYPT('WhiteRabbit444!', @key_str, @iv),
     @iv, 'Sample application');

