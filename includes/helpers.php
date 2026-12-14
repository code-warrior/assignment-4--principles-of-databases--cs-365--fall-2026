<?php

require_once __DIR__ . '/config.php';

const KEY_SQL = "UNHEX(SHA2('" . KEY_PHRASE . "', 512))";

const FIELDS = [
    'user'      => ['User', "CONCAT(u.first_name, ' ', u.last_name)"],
    'site'      => ['Site/App name', 'w.website_name'],
    'url'       => ['URL', 'w.url'],
    'email'     => ['Email', 'a.email'],
    'username'  => ['Username', 'a.username'],
    'password'  => ['Password', 'CAST(AES_DECRYPT(a.password, ' . KEY_SQL . ') AS CHAR)'],
    'comment'   => ['Comment', 'a.comment'],
];

const SETTERS = [
    'site'      => ['w.website_name', '?'],
    'url'       => ['w.url', '?'],
    'email'     => ['a.email', '?'],
    'username'  => ['a.username', '?'],
    'password'  => ['a.password', 'AES_ENCRYPT(?, ' . KEY_SQL . ')'],
    'comment'   => ['a.comment', '?'],
];

const JOINS = 'accounts a
    JOIN users u ON u.users_id = a.users_id
    JOIN websites w ON w.website_id = a.website_id';

function connect(): PDO
{
    $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';

    return new PDO($dsn, DB_USER, DB_PASS,
    [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]
    );
}

function likePattern(string $text): string
{
    return '%' . addcslashes($text, '%_\\') . '%';
}

function getUsers(PDO $pdo): array
{
    return $pdo->query(
        'SELECT users_id, first_name, last_name FROM users ORDER BY first_name, last_name'
    )->fetchAll();
}

function searchEntries(PDO $pdo, string $field, string $term): array
{
    $sql = 'SELECT CONCAT(u.first_name, \' \', u.last_name) AS user, w.website_name AS site, w.url, a.email, a.username, CAST(AES_DECRYPT(a.password, ' . KEY_SQL . ') AS CHAR) AS password, a.comment, a.created_at FROM ' . JOINS;
    $params = [];

    if($term !== '')
    {
        $expressions = $field === 'all'
            ? array_column(FIELDS, 1)
            : [FIELDS[$field][1]];
        $tests = [];

        foreach ($expressions as $expression)
        {
            $tests[] = $expression . ' LIKE ?';
            $params[] = likePattern($term);
        }

        $sql .= ' WHERE ' . implode(' OR ', $tests);
    }

    $statement = $pdo->prepare($sql . ' ORDER BY u.first_name, w.website_name');
    $statement->execute($params);

    return $statement->fetchAll();
}

function updateEntries(PDO $pdo, string $matchField, string $matchValue, string $newField, string $newValue): int
{
    [$column, $value] = SETTERS[$newField];
    $statement = $pdo->prepare('UPDATE ' . JOINS . ' SET ' . $column . ' = ' . $value . ' WHERE ' . FIELDS[$matchField][1] . ' LIKE ?');
    $statement->execute([$newValue, likePattern($matchValue)]);
    return $statement->rowCount();
}

function findOrCreateWebsite(PDO $pdo, string $name, string $url): int
{
    $statement = $pdo->prepare('SELECT website_id FROM websites WHERE url = ?');
    $statement->execute([$url]);
    $id = $statement->fetchColumn();

    if($id !== false)
    {
        return (int) $id;
    }

    $statement = $pdo->prepare('INSERT INTO websites (website_name, url) VALUES(?, ?)');
    $statement->execute([$name, $url]);
    return (int) $pdo->lastInsertId();
}

function insertEntry(PDO $pdo, array $entry): void
{
    $pdo->beginTransaction();

    try{
        $websiteId = findOrCreateWebsite($pdo, $entry['site'], $entry['url']);
        $statement = $pdo->prepare('INSERT INTO accounts (users_id, website_id, username, email, password, comment) VALUES(?, ?, ?, ?, AES_ENCRYPT(?, ' . KEY_SQL . '), ?)');
        $statement->execute([
        $entry['users_id'],
        $websiteId,
        $entry['username'],
        $entry['email'],
        $entry['password'],
        $entry['comment'],
        ]);
        $pdo->commit();
    } catch (PDOException $exception){
        $pdo->rollBack();
        throw $exception;
    }
}

function deleteEntries(PDO $pdo, array $criteria): int
{
    $tests = [];
    $params = [];

    foreach ($criteria as $field => $value)
    {
        if($value !== '')
        {
            $tests[] = FIELDS[$field][1] . ' LIKE ?';
            $params[] = likePattern($value);
        }
    }

    if(!$tests)
    {
        return 0;
    }

    $statement = $pdo->prepare('DELETE a FROM ' . JOINS . ' WHERE ' . implode(' AND ', $tests));
    $statement->execute($params);
    return $statement->rowCount();
}