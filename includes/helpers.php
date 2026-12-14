<?php

const COLUMNS = [
    'website_name' => 'w.website_name',
    'url'          => 'w.url',
    'email'        => 'u.email',
    'username'     => 'u.username',
    'password'     => 'CAST(AES_DECRYPT(p.password, @encryption_key) AS CHAR)',
    'comment'      => 'p.comment',
    'created_at'   => 'p.created_at',
];

const LABELS = [
    'website_name' => 'Site/App',
    'url'          => 'URL',
    'email'        => 'Email',
    'username'     => 'Username',
    'password'     => 'Password',
    'comment'      => 'Comment',
    'created_at'   => 'Created',
];

const JOINED_TABLES = 'password_entries AS p
    INNER JOIN users AS u ON p.user_id = u.user_id
    INNER JOIN websites AS w ON p.website_id = w.website_id';

function getConnection(): PDO
{
    static $db = null;

    if ($db === null) {
        $db = new PDO(
            'mysql:host=' . DBHOST . ';dbname=' . DBNAME . ';charset=utf8mb4',
            DBUSER,
            DBPASS,
            [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]
        );

        $db->prepare('SET @encryption_key = ?')->execute([ENCRYPTION_KEY]);
    }

    return $db;
}

function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

function showMessage(string $text, string $class = 'notice'): void
{
    echo '<p class="' . e($class) . '">' . e($text) . '</p>' . PHP_EOL;
}

function columnOptions(): void
{
    foreach (LABELS as $value => $label) {
        echo '<option value="' . e($value) . '">' . e($label) . '</option>' . PHP_EOL;
    }
}

function renderTable(string $caption, array $rows): void
{
    echo '<table>' . PHP_EOL;
    echo '  <caption>' . e($caption) . '</caption>' . PHP_EOL;
    echo '  <thead><tr>';

    foreach (LABELS as $label) {
        echo '<th>' . e($label) . '</th>';
    }

    echo '</tr></thead>' . PHP_EOL . '  <tbody>' . PHP_EOL;

    if (count($rows) === 0) {
        echo '    <tr><td colspan="' . count(LABELS) . '">No results found.</td></tr>' . PHP_EOL;
    }

    foreach ($rows as $row) {
        echo '    <tr>';

        foreach (array_keys(LABELS) as $column) {
            echo '<td>' . e($row[$column]) . '</td>';
        }

        echo '</tr>' . PHP_EOL;
    }

    echo '  </tbody>' . PHP_EOL . '</table>' . PHP_EOL;
}

function searchAll(string $term): void
{
    $fields = [];
    $conditions = [];

    foreach (COLUMNS as $name => $column) {
        $fields[] = $column . ' AS ' . $name;
        $conditions[] = $column . ' LIKE ?';
    }

    $sql = 'SELECT ' . implode(', ', $fields)
        . ' FROM ' . JOINED_TABLES
        . ' WHERE ' . implode(' OR ', $conditions)
        . ' ORDER BY w.website_name, u.username';

    $statement = getConnection()->prepare($sql);
    $statement->execute(array_fill(0, count(COLUMNS), '%' . $term . '%'));

    $caption = $term === '' ? 'All entries' : 'Results for "' . $term . '"';
    renderTable($caption, $statement->fetchAll());
}

function insertEntry(array $input): void
{
    $db = getConnection();
    $db->beginTransaction();

    try {
        // If the row already exists, LAST_INSERT_ID(id) makes lastInsertId()
        // return the existing row's id instead of creating a duplicate.
        $statement = $db->prepare(
            'INSERT INTO websites (website_name, url) VALUES (?, ?)
             ON DUPLICATE KEY UPDATE website_id = LAST_INSERT_ID(website_id)'
        );
        $statement->execute([$input['website_name'], $input['url']]);
        $websiteId = $db->lastInsertId();

        $statement = $db->prepare(
            'INSERT INTO users (username, email) VALUES (?, ?)
             ON DUPLICATE KEY UPDATE user_id = LAST_INSERT_ID(user_id)'
        );
        $statement->execute([$input['username'], $input['email']]);
        $userId = $db->lastInsertId();

        $statement = $db->prepare(
            'INSERT INTO password_entries (user_id, website_id, password, comment)
             VALUES (?, ?, AES_ENCRYPT(?, @encryption_key), ?)'
        );
        $statement->execute([$userId, $websiteId, $input['password'], $input['comment']]);

        $db->commit();
        showMessage('Added ' . $input['username'] . ' on ' . $input['website_name'] . '.');
    } catch (PDOException $exception) {
        $db->rollBack();
        throw $exception;
    }
}

function updateEntries(string $setColumn, string $newValue, string $matchColumn, string $pattern): void
{
    if (!isset(COLUMNS[$setColumn], COLUMNS[$matchColumn]) || $newValue === '' || $pattern === '') {
        showMessage('Choose both columns, and enter a new value and a pattern.', 'error');
        return;
    }

    // Passwords must be encrypted before they are stored.
    $assignment = $setColumn === 'password'
        ? 'p.password = AES_ENCRYPT(?, @encryption_key)'
        : COLUMNS[$setColumn] . ' = ?';

    $sql = 'UPDATE ' . JOINED_TABLES
        . ' SET ' . $assignment
        . ' WHERE ' . COLUMNS[$matchColumn] . ' LIKE ?';

    $statement = getConnection()->prepare($sql);
    $statement->execute([$newValue, '%' . $pattern . '%']);

    showMessage($statement->rowCount() . ' row(s) updated.');
}

function deleteEntries(string $matchColumn, string $pattern): void
{
    if (!isset(COLUMNS[$matchColumn]) || $pattern === '') {
        showMessage('Choose a column and enter a pattern to delete.', 'error');
        return;
    }

    $sql = 'DELETE p FROM ' . JOINED_TABLES
        . ' WHERE ' . COLUMNS[$matchColumn] . ' LIKE ?';

    $statement = getConnection()->prepare($sql);
    $statement->execute(['%' . $pattern . '%']);

    showMessage($statement->rowCount() . ' row(s) deleted.');
}
