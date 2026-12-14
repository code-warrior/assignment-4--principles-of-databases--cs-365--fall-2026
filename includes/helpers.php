
<?php

require_once __DIR__ . '/config.php';

/**
 * Search every component of the password database.
 *
 * Searches user information, website information,
 * account information, comments, and decrypted passwords.
 */
function searchPasswords(PDO $pdo, string $searchTerm): array
{
    $sql = "
        SELECT
            p.password_id,
            u.user_id,
            u.first_name,
            u.last_name,
            w.website_id,
            w.website_name,
            w.url,
            p.email,
            p.username,
            CAST(
                AES_DECRYPT(
                    p.password,
                    UNHEX(SHA2(?, 512)),
                    p.iv
                ) AS CHAR
            ) AS password,
            p.comment,
            p.created_at
        FROM passwords p
        JOIN users u ON p.user_id = u.user_id
        JOIN websites w ON p.website_id = w.website_id
    ";

    $parameters = [];

    if ($searchTerm !== '') {
        $sql .= "
            WHERE
                u.first_name LIKE ?
                OR u.last_name LIKE ?
                OR w.website_name LIKE ?
                OR w.url LIKE ?
                OR p.email LIKE ?
                OR p.username LIKE ?
                OR p.comment LIKE ?
                OR CAST(
                    AES_DECRYPT(
                        p.password,
                        UNHEX(SHA2(?, 512)),
                        p.iv
                    ) AS CHAR
                ) LIKE ?
        ";

        $pattern = '%' . $searchTerm . '%';

        $parameters = [
            ENCRYPTION_KEY,
            $pattern,
            $pattern,
            $pattern,
            $pattern,
            $pattern,
            $pattern,
            $pattern,
            ENCRYPTION_KEY,
            $pattern
        ];
    } else {
        $sql .= " ORDER BY p.password_id";
        $parameters = [ENCRYPTION_KEY];
    }

    $statement = $pdo->prepare($sql);
    $statement->execute($parameters);

    return $statement->fetchAll();
}


/**
 * Insert a new website account.
 *
 * Creates a website record and its associated
 * password record within one transaction.
 */
function insertPasswordEntry(PDO $pdo, array $data): int
{
    $requiredFields = [
    'website_name',
    'url',
    'email',
    'username',
    'password'
];

$data['comment'] = $data['comment'] ?? '';

    foreach ($requiredFields as $field) {
        if (!isset($data[$field]) || $data[$field] === '') {
            throw new InvalidArgumentException(
                "Missing required field: $field"
            );
        }
    }

    $userId = $data['user_id'] ?? 1;

    $iv = random_bytes(16);

    try {
        $pdo->beginTransaction();

        // Insert website
        $websiteSql = "
            INSERT INTO websites (website_name, url)
            VALUES (?, ?)
        ";

        $websiteStatement = $pdo->prepare($websiteSql);

        $websiteStatement->execute([
            $data['website_name'],
            $data['url']
        ]);

        $websiteId = $pdo->lastInsertId();

        // Insert account and encrypted password
        $passwordSql = "
            INSERT INTO passwords
                (user_id, website_id, email, username,
                 password, iv, comment)
            VALUES
                (?, ?, ?, ?,
                 AES_ENCRYPT(?, UNHEX(SHA2(?, 512)), ?),
                 ?, ?)
        ";

        $passwordStatement = $pdo->prepare($passwordSql);

        $passwordStatement->execute([
            $userId,
            $websiteId,
            $data['email'],
            $data['username'],
            $data['password'],
            ENCRYPTION_KEY,
            $iv,
            $iv,
            $data['comment']
        ]);

        $passwordId = (int) $pdo->lastInsertId();

        $pdo->commit();

        return $passwordId;

    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        throw $e;
    }
}


/**
 * Allowed database fields for updates and matching.
 *
 * The field names are mapped to their actual SQL columns.
 */
function getPasswordFieldMap(): array
{
    return [
        'first_name'  => 'u.first_name',
        'last_name'   => 'u.last_name',
        'website_name'=> 'w.website_name',
        'url'         => 'w.url',
        'email'       => 'p.email',
        'username'    => 'p.username',
        'password'    => 'p.password',
        'comment'     => 'p.comment',
        'created_at'  => 'p.created_at'
    ];
}


/**
 * Update a database component using one or more
 * other components as matching conditions.
 *
 * Example:
 * updatePasswordEntry(
 *     $pdo,
 *     'url',
 *     'https://newsite.com',
 *     ['website_name' => 'Example']
 * );
 */
function updatePasswordEntry(
    PDO $pdo,
    string $fieldToUpdate,
    string $newValue,
    array $conditions
): int {

    $fields = getPasswordFieldMap();

    if (!isset($fields[$fieldToUpdate])) {
        throw new InvalidArgumentException(
            'Invalid field to update.'
        );
    }

    if (empty($conditions)) {
        throw new InvalidArgumentException(
            'At least one matching condition is required.'
        );
    }

    $whereParts = [];
    $parameters = [];

    foreach ($conditions as $field => $value) {

        if (!isset($fields[$field])) {
            throw new InvalidArgumentException(
                'Invalid matching field.'
            );
        }

        if ($field === 'password') {
            $whereParts[] = "
                CAST(
                    AES_DECRYPT(
                        p.password,
                        UNHEX(SHA2(?, 512)),
                        p.iv
                    ) AS CHAR
                ) LIKE ?
            ";

            $parameters[] = ENCRYPTION_KEY;
            $parameters[] = '%' . $value . '%';

        } else {
            $whereParts[] = $fields[$field] . ' LIKE ?';
            $parameters[] = '%' . $value . '%';
        }
    }

    $whereSql = implode(' AND ', $whereParts);

    if ($fieldToUpdate === 'password') {

        $iv = random_bytes(16);

        $sql = "
            UPDATE passwords p
            JOIN users u ON p.user_id = u.user_id
            JOIN websites w ON p.website_id = w.website_id
            SET
                p.password = AES_ENCRYPT(
                    ?,
                    UNHEX(SHA2(?, 512)),
                    ?
                ),
                p.iv = ?
            WHERE $whereSql
        ";

        $parameters = array_merge(
            [$newValue, ENCRYPTION_KEY, $iv, $iv],
            $parameters
        );

    } else {

        $sql = "
            UPDATE passwords p
            JOIN users u ON p.user_id = u.user_id
            JOIN websites w ON p.website_id = w.website_id
            SET {$fields[$fieldToUpdate]} = ?
            WHERE $whereSql
        ";

        array_unshift($parameters, $newValue);
    }

    $statement = $pdo->prepare($sql);
    $statement->execute($parameters);

    return $statement->rowCount();
}


/**
 * Delete password entries matching one or more conditions.
 *
 * Example:
 * deletePasswordEntries(
 *     $pdo,
 *     ['website_name' => 'Example']
 * );
 */
function deletePasswordEntries(
    PDO $pdo,
    array $conditions
): int {

    $fields = getPasswordFieldMap();

    if (empty($conditions)) {
        throw new InvalidArgumentException(
            'At least one matching condition is required.'
        );
    }

    $whereParts = [];
    $parameters = [];

    foreach ($conditions as $field => $value) {

        if (!isset($fields[$field])) {
            throw new InvalidArgumentException(
                'Invalid matching field.'
            );
        }

        if ($field === 'password') {

            $whereParts[] = "
                CAST(
                    AES_DECRYPT(
                        p.password,
                        UNHEX(SHA2(?, 512)),
                        p.iv
                    ) AS CHAR
                ) LIKE ?
            ";

            $parameters[] = ENCRYPTION_KEY;
            $parameters[] = '%' . $value . '%';

        } else {

            $whereParts[] = $fields[$field] . ' LIKE ?';
            $parameters[] = '%' . $value . '%';
        }
    }

    $whereSql = implode(' AND ', $whereParts);

    $sql = "
        DELETE p
        FROM passwords p
        JOIN users u ON p.user_id = u.user_id
        JOIN websites w ON p.website_id = w.website_id
        WHERE $whereSql
    ";

    $statement = $pdo->prepare($sql);
    $statement->execute($parameters);

    return $statement->rowCount();
}
