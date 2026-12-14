CREATE DATABASE IF NOT EXISTS `student_passwords`
  DEFAULT CHARACTER SET utf8mb4;

USE `student_passwords`;

CREATE TABLE IF NOT EXISTS `sites` (
  `site_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `site_name` VARCHAR(100) NOT NULL,
  `url` VARCHAR(2048) NOT NULL,
  PRIMARY KEY (`site_id`)
) ENGINE = INNODB;

CREATE TABLE IF NOT EXISTS `accounts` (
  `account_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `site_id` INT UNSIGNED NOT NULL,
  `email` VARCHAR(254) NOT NULL,
  `username` VARCHAR(100) NOT NULL,
  `password_encrypted` VARBINARY(1024) NOT NULL,
  `comment` TEXT,
  PRIMARY KEY (`account_id`),
  CONSTRAINT `fk_accounts_site`
    FOREIGN KEY (`site_id`)
    REFERENCES `sites` (`site_id`)
) ENGINE = INNODB;

CREATE USER IF NOT EXISTS 'passwords_user'@'localhost';

GRANT SELECT, INSERT, UPDATE, DELETE
ON `student_passwords`.`sites`
TO 'passwords_user'@'localhost';

GRANT SELECT, INSERT, UPDATE, DELETE
ON `student_passwords`.`accounts`
TO 'passwords_user'@'localhost';
