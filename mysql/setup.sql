-- Creates the passwords database
DROP DATABASE IF EXISTS student_passwords;
CREATE DATABASE student_passwords;
USE student_passwords;

-- Creates the database user without a password
CREATE USER IF NOT EXISTS 'passwords_user'@'localhost' IDENTIFIED BY '';
ALTER USER 'passwords_user'@'localhost' IDENTIFIED BY '';

-- Grants permissions to the database user
GRANT SELECT, INSERT, UPDATE, DELETE
ON student_passwords.*
TO 'passwords_user'@'localhost';

-- Creates the website table
CREATE TABLE IF NOT EXISTS website (
  websiteID INT AUTO_INCREMENT,
  websiteName VARCHAR(150) NOT NULL,
  websiteURL VARCHAR(256) NOT NULL,

  PRIMARY KEY (websiteID),
  UNIQUE (websiteURL)
);

-- Creates the user table
CREATE TABLE IF NOT EXISTS user (
  userID INT AUTO_INCREMENT,
  email VARCHAR(256) NOT NULL,

  PRIMARY KEY (userID),
  UNIQUE (email)
);

-- Creates the login table that connects users to websites
CREATE TABLE IF NOT EXISTS logsInto (
  loginID INT AUTO_INCREMENT,
  userID INT NOT NULL,
  websiteID INT NOT NULL,
  username VARCHAR(150) NOT NULL,
  password VARBINARY(512) NOT NULL,
  initVector BINARY(16) NOT NULL,
  comment VARCHAR(200),
  timestamp TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

  PRIMARY KEY (loginID),
  FOREIGN KEY (userID) REFERENCES user(userID),
  FOREIGN KEY (websiteID) REFERENCES website(websiteID)
);

-- Sets up the AES encryption mode and encryption key
SET block_encryption_mode = 'aes-256-cbc';
SET @key_str = UNHEX(SHA2('123Blue321', 512));

-- Adds the 10 websites used for the initial password entries
INSERT INTO website (websiteName, websiteURL)
VALUES
  ('Instagram', 'https://www.instagram.com/login'),
  ('Twitter', 'https://www.twitter.com/login'),
  ('Github', 'https://github.com/login'),
  ('Microsoft', 'https://login.microsoftonline.com/'),
  ('Discord', 'https://discord.com/login'),
  ('Youtube', 'https://www.youtube.com/'),
  ('Amazon', 'https://www.amazon.com/'),
  ('Steam', 'https://stores.steampowered.com/login/'),
  ('Pinterest', 'https://www.pinterest.com/login/'),
  ('Valorant', 'https://auth.riotgames.com/');

-- Adds the 10 users connected with the initial login entries
INSERT INTO user (email)
VALUES
  ('CamBrown@gmail.com'),
  ('SamOnFire@yahoo.com'),
  ('LorBark@yahoo.com'),
  ('JordanLui@outlook.com'),
  ('MiaCarter@gmail.com'),
  ('NoahJobs@yahoo.com'),
  ('AvaDavis@outlook.com'),
  ('EthanMoore@gmail.com'),
  ('ChloeHarris@gmail.com'),
  ('MasonClark@icloud.com');

-- Generates a separate initialization vector for each login
SET @iv1 = RANDOM_BYTES(16);
SET @iv2 = RANDOM_BYTES(16);
SET @iv3 = RANDOM_BYTES(16);
SET @iv4 = RANDOM_BYTES(16);
SET @iv5 = RANDOM_BYTES(16);
SET @iv6 = RANDOM_BYTES(16);
SET @iv7 = RANDOM_BYTES(16);
SET @iv8 = RANDOM_BYTES(16);
SET @iv9 = RANDOM_BYTES(16);
SET @iv10 = RANDOM_BYTES(16);

-- Adds the 10 login entries and encrypts each password
-- Each login is connected to a user and website ID
INSERT INTO logsInto (userID, websiteID, username, password, initVector, comment, timestamp)
VALUES
  (1, 1, 'CamDaBomb', AES_ENCRYPT('Th3Cloudzfir3', @key_str, @iv1), @iv1, 'New Instagram account.', '2024-02-12 17:24:18'),
  (2, 2, 'SamsFireArt', AES_ENCRYPT('Life1sg00d', @key_str, @iv2), @iv2, 'Twitter account for art.', '2017-07-17 19:07:00'),
  (3, 3, 'Lori Bark', AES_ENCRYPT('CatsRC0t3', @key_str, @iv3), @iv3, 'Github account for personal use.', '2022-11-23 10:38:26'),
  (4, 4, 'JLuiTech', AES_ENCRYPT('Sunset7Cloud!', @key_str, @iv4), @iv4, 'Microsoft account for school.', '2023-08-19 14:32:10'),
  (5, 5, 'MiasBlues', AES_ENCRYPT('PurpleMoon!7', @key_str, @iv5), @iv5, 'Discord gaming account.', '2016-05-08 20:16:35'),
  (6, 6, 'NoahVids', AES_ENCRYPT('Video5tars!', @key_str, @iv6), @iv6, 'Youtube account for videos.', '2020-09-14 12:45:30'),
  (7, 7, 'AvaShopz', AES_ENCRYPT('Hope4River9!', @key_str, @iv7), @iv7, 'Amazon shopping account.', '2019-12-03 09:21:15'),
  (8, 8, '3thanGam3z', AES_ENCRYPT('Gamez4Life001!', @key_str, @iv8), @iv8, 'Steam gaming account.', '2025-06-25 18:37:50'),
  (9, 9, 'ChloePinz', AES_ENCRYPT('Pinning4Flowerz67!', @key_str, @iv9), @iv9, 'Pinterest account for ideas.', '2018-04-11 16:08:22'),
  (10, 10, 'Mason2DaRescue', AES_ENCRYPT('Agents401Fire', @key_str, @iv10), @iv10, 'Riot Valorant gaming account.', '2021-01-27 21:42:36');