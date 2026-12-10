-- Assignment 4
-- Principles of Databases - CS 365
-- Fall 2026

-- Create the student passwords database.
DROP DATABASE IF EXISTS student_passwords;
CREATE DATABASE student_passwords
  CHARACTER SET utf8mb4;

USE student_passwords;

-- Create the database user without a password.
CREATE USER IF NOT EXISTS 'passwords_user'@'localhost'
  IDENTIFIED BY '';

ALTER USER 'passwords_user'@'localhost'
  IDENTIFIED BY '';

-- Grant the permissions required by the web application.
GRANT SELECT, INSERT, UPDATE, DELETE
  ON student_passwords.*
  TO 'passwords_user'@'localhost';

-- Create the websites table.
-- Each website or application has a unique identifier.
-- The URL must be unique.
CREATE TABLE websites (
  website_id INT AUTO_INCREMENT PRIMARY KEY,
  website_name VARCHAR(100) NOT NULL,
  url VARCHAR(255) NOT NULL UNIQUE
);

-- Create the users table.
-- Separating users avoids repeating personal information
-- when a user has accounts on multiple websites.
CREATE TABLE users (
  user_id INT AUTO_INCREMENT PRIMARY KEY,
  first_name VARCHAR(50),
  last_name VARCHAR(50),
  email VARCHAR(255) NOT NULL UNIQUE
);

-- Create the accounts table.
-- Each account belongs to one website and one user.
-- Passwords are stored as encrypted binary values.
CREATE TABLE accounts (
  account_id INT AUTO_INCREMENT PRIMARY KEY,
  website_id INT NOT NULL,
  user_id INT NOT NULL,
  username VARCHAR(100) NOT NULL,
  password VARBINARY(512) NOT NULL,
  comment TEXT,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

  -- Prevent duplicate usernames on the same website.
  CONSTRAINT uq_website_username
    UNIQUE (website_id, username),

  -- Establish the relationship with the websites table.
  CONSTRAINT fk_accounts_website
    FOREIGN KEY (website_id)
    REFERENCES websites(website_id)
    ON UPDATE CASCADE
    ON DELETE RESTRICT,

  -- Establish the relationship with the users table.
  CONSTRAINT fk_accounts_user
    FOREIGN KEY (user_id)
    REFERENCES users(user_id)
    ON UPDATE CASCADE
    ON DELETE RESTRICT
);

-- Insert sample websites from Assignment 2.
INSERT INTO websites (website_name, url) VALUES
  ('GitHub', 'https://github.com'),
  ('MySQL', 'https://www.mysql.com'),
  ('Hartford', 'https://www.hartford.edu'),
  ('Spotify', 'https://www.spotify.com'),
  ('Netflix', 'https://www.netflix.com'),
  ('Amazon', 'https://www.amazon.com'),
  ('Microsoft', 'https://www.microsoft.com'),
  ('LinkedIn', 'https://www.linkedin.com'),
  ('Reddit', 'https://www.reddit.com'),
  ('Dropbox', 'https://www.dropbox.com');

-- Insert sample users based on Assignment 2.
-- Each user has a unique email address.
INSERT INTO users (first_name, last_name, email) VALUES
  ('Alex', 'Smith', 'anirwan01@example.com'),
  ('Sam', 'Smith', 'vnirwan02@example.com'),
  ('Taylor', 'Smith', 'snirwan03@example.com'),
  ('Jordan', 'Smith', 'pnirwan04@example.com'),
  ('David', 'Wilson', 'dwilson05@example.com'),
  ('Jessica', 'Taylor', 'jtaylor06@example.com'),
  ('Daniel', 'Anderson', 'danderson07@example.com'),
  ('Olivia', 'Thomas', 'othomas08@example.com'),
  ('James', 'Martin', 'jmartin09@example.com'),
  ('Sophia', 'Clark', 'sclark10@example.com');

-- Insert sample accounts based on Assignment 2.
-- Each account references an existing website and user.
-- AES_ENCRYPT stores encrypted passwords as binary values.
-- These credentials and the encryption key are for testing only.
INSERT INTO accounts
  (website_id, user_id, username, password, comment, created_at)
VALUES
  (1, 1, 'anirwan01',
    AES_ENCRYPT('Demo#101', 'CS365Key'),
    'Programming account', '2026-01-15 10:30:00'),

  (2, 2, 'vnirwan02',
    AES_ENCRYPT('Demo#202', 'CS365Key'),
    'Database account', '2026-02-10 11:15:00'),

  (3, 3, 'snirwan03',
    AES_ENCRYPT('Demo#303', 'CS365Key'),
    'University account', '2026-03-05 09:45:00'),

  (4, 4, 'pnirwan04',
    AES_ENCRYPT('Demo#404', 'CS365Key'),
    'Music streaming account', '2026-03-20 14:20:00'),

  (5, 5, 'mclark05',
    AES_ENCRYPT('Demo#505', 'CS365Key'),
    'Video streaming account', '2026-04-12 16:10:00'),

  (6, 6, 'jtaylor06',
    AES_ENCRYPT('Demo#606', 'CS365Key'),
    'Shopping account', '2026-05-08 12:35:00'),

  (7, 7, 'danderson07',
    AES_ENCRYPT('Demo#707', 'CS365Key'),
    'Microsoft services account', '2026-06-14 08:50:00'),

  (8, 8, 'othomas08',
    AES_ENCRYPT('Demo#808', 'CS365Key'),
    'Professional networking account', '2026-07-01 13:25:00'),

  (9, 9, 'jmartin09',
    AES_ENCRYPT('Demo#909', 'CS365Key'),
    'Discussion account', '2026-08-18 17:40:00'),

  (10, 10, 'sclark10',
    AES_ENCRYPT('Demo#1010', 'CS365Key'),
    'Cloud storage account', '2026-09-10 15:05:00');
