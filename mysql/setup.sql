-- SQLBook: Code
DROP DATABASE IF EXISTS student_passwords;
CREATE DATABASE student_passwords CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE student_passwords;

-- 1. Creates the Application/Site Entity Parent Table
CREATE TABLE sites (
    id INT AUTO_INCREMENT,
    name VARCHAR(64) NOT NULL UNIQUE,
    url VARCHAR(255) NOT NULL,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 2. Creates the Account Relational Table linked via Foreign Key Cascades
CREATE TABLE site_account (
    id INT AUTO_INCREMENT,
    site_id INT NOT NULL,
    email VARCHAR(128) NOT NULL,
    username VARCHAR(64) NOT NULL,
    encrypted_password VARBINARY(255) NOT NULL,
    comment TEXT,
    PRIMARY KEY (id),
    FOREIGN KEY (site_id) REFERENCES sites(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 3. Creates Optimization Indexes (Humans search by site names and usernames)
CREATE INDEX idx_sites_name ON sites(name);
CREATE INDEX idx_site_account_username ON site_account(username);

-- 4. Sets up the Mandated Grant Privileges (No passwords)
CREATE USER IF NOT EXISTS 'passwords_user'@'localhost';
GRANT ALL PRIVILEGES ON student_passwords.* TO 'passwords_user'@'localhost';
FLUSH PRIVILEGES;

-- 5. Sets up the initial data to match the table definitions (Using the course key)
INSERT INTO sites (name, url) VALUES ('Hartford Portal', 'https://hartford.edu');
INSERT INTO site_account (site_id, email, username, encrypted_password, comment)
VALUES (1, 'dakin@hartford.edu', 'dakin', AES_ENCRYPT('HaVoce%R', 'course_key'), 'Main student portal login');