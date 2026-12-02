DROP DATABASE IF EXISTS student_passwords;
CREATE DATABASE student_passwords
  DEFAULT CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

DROP USER IF EXISTS 'passwords_user'@'localhost';
CREATE USER 'passwords_user'@'localhost';
GRANT ALL PRIVILEGES ON student_passwords.* TO 'passwords_user'@'localhost';

USE student_passwords;

CREATE TABLE users (
  user_id  INT          NOT NULL AUTO_INCREMENT,
  username VARCHAR(50)  NOT NULL,
  email    VARCHAR(100) NOT NULL,
  PRIMARY KEY (user_id),
  UNIQUE KEY uq_username_email (username, email)
);

CREATE TABLE websites (
  website_id   INT          NOT NULL AUTO_INCREMENT,
  website_name VARCHAR(100) NOT NULL,
  url          VARCHAR(255) NOT NULL,
  PRIMARY KEY (website_id),
  UNIQUE KEY uq_website_name_url (website_name, url)
);

CREATE TABLE password_entries (
  password_id INT            NOT NULL AUTO_INCREMENT,
  user_id     INT            NOT NULL,
  website_id  INT            NOT NULL,
  password    VARBINARY(255) NOT NULL,
  comment     VARCHAR(255),
  created_at  TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (password_id),
  UNIQUE KEY uq_user_website (user_id, website_id),
  CONSTRAINT fk_entries_user
    FOREIGN KEY (user_id) REFERENCES users (user_id)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_entries_website
    FOREIGN KEY (website_id) REFERENCES websites (website_id)
    ON DELETE CASCADE ON UPDATE CASCADE
);

SET @encryption_key = 'database-key';

INSERT INTO users (user_id, username, email) VALUES
  (1, 'anthonyw', 'anthony@example.com'),
  (2, 'anthony_school', 'anthony.school@example.com');

INSERT INTO websites (website_id, website_name, url) VALUES
  (1, 'MySQL', 'https://mysql.com'),
  (2, 'GitHub', 'http://github.com'),
  (3, 'Spotify', 'http://spotify.com'),
  (4, 'Discord', 'http://discord.com'),
  (5, 'Steam', 'http://store.steampowered.com'),
  (6, 'Reddit', 'http://reddit.com'),
  (7, 'LinkedIn', 'http://linkedin.com'),
  (8, 'Dropbox', 'http://dropbox.com'),
  (9, 'Trello', 'http://trello.com'),
  (10, 'Hartford', 'https://hartford.edu');

INSERT INTO password_entries
  (user_id, website_id, password, comment, created_at)
VALUES
  (1, 1, AES_ENCRYPT('SamplePass01!', @encryption_key), 'MySQL account', '2026-01-10 12:00:00'),
  (1, 2, AES_ENCRYPT('SamplePass02!', @encryption_key), 'GitHub account', '2026-02-15 12:00:00'),
  (1, 3, AES_ENCRYPT('SamplePass03!', @encryption_key), 'Spotify account', '2026-03-20 12:00:00'),
  (1, 4, AES_ENCRYPT('SamplePass04!', @encryption_key), 'Discord account', '2026-04-10 12:00:00'),
  (1, 5, AES_ENCRYPT('SamplePass05!', @encryption_key), 'Steam account', '2026-05-01 12:00:00'),
  (1, 6, AES_ENCRYPT('SamplePass06!', @encryption_key), 'Reddit account', '2026-05-18 12:00:00'),
  (1, 7, AES_ENCRYPT('SamplePass07!', @encryption_key), 'LinkedIn account', '2026-06-05 12:00:00'),
  (1, 8, AES_ENCRYPT('SamplePass08!', @encryption_key), 'Dropbox account', '2026-06-20 12:00:00'),
  (1, 9, AES_ENCRYPT('SamplePass09!', @encryption_key), 'Trello account', '2026-07-15 12:00:00'),
  (2, 10, AES_ENCRYPT('SamplePass10!', @encryption_key), 'School account', '2026-08-20 12:00:00');
  