<?php

$pdo = new PDO(
  'mysql:host=localhost;dbname=student_passwords;charset=utf8mb4',
  'passwords_user',
  '',
  [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);
