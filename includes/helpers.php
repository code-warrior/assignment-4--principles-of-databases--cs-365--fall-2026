
<?php

require_once __DIR__ . '/config.php';

function connectDatabase()
{
    return new PDO(
        'mysql:host=' . DB_HOST .
        ';dbname=' . DB_NAME . ';charset=utf8mb4',
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]
    );
}

function allowedFields()
{
    return [
        'site_name' => 'w.site_name',
        'url' => 'w.url',
        'email' => 'a.email',
        'username' => 'a.username',
        'password' => 'a.password',
        'comment' => 'a.comment'
    ];
}

function getColumn($field)
{
    $fields = allowedFields();

    if (!isset($fields[$field])) {
        throw new InvalidArgumentException('Invalid field.');
    }

    return $fields[$field];
}

function searchEntries($pdo, $field, $value)
{
    $column = getColumn($field);

    $sql = "SELECT a.account_id, w.site_name, w.url,
                   a.email, a.username, a.password, a.comment
            FROM accounts a
            JOIN websites w
                ON a.website_id = w.website_id
            WHERE $column LIKE :value
            ORDER BY w.site_name, a.account_id";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        'value' => '%' . $value . '%'
    ]);

    return $stmt->fetchAll();
}

function insertEntry($pdo, $data)
{
    $pdo->beginTransaction();

    try {
        $stmt = $pdo->prepare(
            "INSERT INTO websites (site_name, url)
             VALUES (?, ?)
             ON DUPLICATE KEY UPDATE
             website_id = LAST_INSERT_ID(website_id)"
        );

        $stmt->execute([
            $data['site_name'],
            $data['url']
        ]);

        $websiteId = $pdo->lastInsertId();

        $stmt = $pdo->prepare(
            "INSERT INTO accounts
             (website_id, email, username, password, comment)
             VALUES (?, ?, ?, ?, ?)"
        );

        $stmt->execute([
            $websiteId,
            $data['email'],
            $data['username'],
            $data['password'],
            $data['comment']
        ]);

        $pdo->commit();

    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

function updateEntry(
    $pdo,
    $matchField,
    $matchValue,
    $updateField,
    $newValue
) {
    $matchColumn = getColumn($matchField);
    $updateColumn = getColumn($updateField);

    $sql = "UPDATE accounts a
            JOIN websites w
                ON a.website_id = w.website_id
            SET $updateColumn = :newValue
            WHERE $matchColumn = :matchValue";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        'newValue' => $newValue,
        'matchValue' => $matchValue
    ]);

    return $stmt->rowCount();
}

function deleteEntry($pdo, $field, $value)
{
    $column = getColumn($field);

    $pdo->beginTransaction();

    try {
        $sql = "DELETE a
                FROM accounts a
                JOIN websites w
                    ON a.website_id = w.website_id
                WHERE $column = :value";

        $stmt = $pdo->prepare($sql);
        $stmt->execute(['value' => $value]);

        $deleted = $stmt->rowCount();

        $pdo->exec(
            "DELETE w
             FROM websites w
             LEFT JOIN accounts a
                 ON w.website_id = a.website_id
             WHERE a.account_id IS NULL"
        );

        $pdo->commit();

        return $deleted;

    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}
