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