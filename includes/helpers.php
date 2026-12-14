<?php

function connectToDatabase(): PDO
{
    $config = require './includes/config.php';
    $dsn = "mysql:host={$config['host']};dbname={$config['database']};charset=utf8mb4";

    return new PDO($dsn, $config['username'], $config['password'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
}

function insertPasswordEntry(PDO $db, array $entry): void
{
    $db->beginTransaction();

    try {
        // Create the website or reuse its existing ID.
        $website = $db->prepare(
            'INSERT INTO websites (site_name, url)
             VALUES (?, ?)
             ON DUPLICATE KEY UPDATE website_id = LAST_INSERT_ID(website_id)'
        );
        $website->execute([$entry['site_name'], $entry['url']]);
        $websiteId = $db->lastInsertId();

        // Create the user or reuse the ID for this email address.
        $user = $db->prepare(
            'INSERT INTO users (email)
             VALUES (?)
             ON DUPLICATE KEY UPDATE user_id = LAST_INSERT_ID(user_id)'
        );
        $user->execute([$entry['email']]);
        $userId = $db->lastInsertId();

        // Save the login with both foreign keys.
        $login = $db->prepare(
            'INSERT INTO password_entries
                (website_id, user_id, username, encrypted_password, comment)
             VALUES (?, ?, ?, AES_ENCRYPT(?, ?), ?)'
        );
        $login->execute([
            $websiteId,
            $userId,
            $entry['username'],
            $entry['password'],
            'cs365-assignment4-demo-key',
            $entry['comment'],
        ]);

        $db->commit();
    } catch (Throwable $error) {
        $db->rollBack();
        throw $error;
    }
}

function searchPasswordEntries(PDO $db, string $field, string $term): array
{
    $columns = [
        'site_name' => 'w.site_name',
        'url' => 'w.url',
        'email' => 'u.email',
        'username' => 'p.username',
        'comment' => 'p.comment',
    ];

    $sql = '
        SELECT p.entry_id, w.site_name, w.url, u.email, p.username, p.comment
        FROM password_entries AS p
        JOIN websites AS w ON w.website_id = p.website_id
        JOIN users AS u ON u.user_id = p.user_id
    ';

    if ($field === 'password') {
        $sql .= ' WHERE AES_DECRYPT(p.encrypted_password, ?) = CAST(? AS BINARY)';
        $values = ['cs365-assignment4-demo-key', $term];
    } elseif (isset($columns[$field])) {
        $sql .= ' WHERE LOCATE(?, ' . $columns[$field] . ') > 0';
        $values = [$term];
    } else {
        throw new InvalidArgumentException('Choose a valid search field.');
    }

    $statement = $db->prepare($sql . ' ORDER BY p.entry_id');
    $statement->execute($values);

    return $statement->fetchAll();
}

function updatePasswordEntries(
    PDO $db,
    string $matchField,
    string $matchValue,
    string $updateField,
    string $newValue
): int {
    $columns = [
        'site_name' => 'w.site_name',
        'url' => 'w.url',
        'email' => 'u.email',
        'username' => 'p.username',
        'password' => 'p.encrypted_password',
        'comment' => 'p.comment',
    ];

    if (!isset($columns[$matchField], $columns[$updateField])) {
        throw new InvalidArgumentException('Choose valid fields.');
    }

    if ($matchField === $updateField) {
        throw new InvalidArgumentException('Choose a different field to match.');
    }

    if ($matchValue === '' || ($newValue === '' && $updateField !== 'comment')) {
        throw new InvalidArgumentException('Enter a match value and a new value.');
    }

    if ($updateField === 'email' && !filter_var($newValue, FILTER_VALIDATE_EMAIL)) {
        throw new InvalidArgumentException('Enter a valid email address.');
    }

    if ($updateField === 'url' && !filter_var($newValue, FILTER_VALIDATE_URL)) {
        throw new InvalidArgumentException('Enter a valid URL.');
    }

    $key = 'cs365-assignment4-demo-key';

    $assignment = $columns[$updateField] . ' = ?';
    $values = [$newValue];

    if ($updateField === 'password') {
        $assignment = $columns[$updateField] . ' = AES_ENCRYPT(?, ?)';
        $values[] = $key;
    }

    $condition = $columns[$matchField] . ' = ?';

    if ($matchField === 'password') {
        $condition = 'AES_DECRYPT(p.encrypted_password, ?) = CAST(? AS BINARY)';
        $values[] = $key;
    }

    $values[] = $matchValue;

    $statement = $db->prepare(
        "UPDATE password_entries AS p
         JOIN websites AS w ON w.website_id = p.website_id
         JOIN users AS u ON u.user_id = p.user_id
         SET $assignment
         WHERE $condition"
    );
    $statement->execute($values);

    return $statement->rowCount();
}

function deletePasswordEntries(PDO $db, string $field, string $value): int
{
    $columns = [
        'site_name' => 'w.site_name',
        'url' => 'w.url',
        'email' => 'u.email',
        'username' => 'p.username',
        'password' => 'p.encrypted_password',
        'comment' => 'p.comment',
    ];

    if (!isset($columns[$field]) || $value === '') {
        throw new InvalidArgumentException('Choose a field and enter a match value.');
    }

    $condition = $columns[$field] . ' = ?';
    $values = [$value];

    if ($field === 'password') {
        $condition = 'AES_DECRYPT(p.encrypted_password, ?) = CAST(? AS BINARY)';
        $values = ['cs365-assignment4-demo-key', $value];
    }

    $statement = $db->prepare(
        "DELETE p
         FROM password_entries AS p
         JOIN websites AS w ON w.website_id = p.website_id
         JOIN users AS u ON u.user_id = p.user_id
         WHERE $condition"
    );
    $statement->execute($values);

    return $statement->rowCount();
}