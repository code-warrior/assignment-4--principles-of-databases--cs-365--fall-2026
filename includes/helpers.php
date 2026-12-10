
<?php

// Assignment 4
// Principles of Databases - CS 365
// Fall 2026

// ============================================================
// DATABASE FIELD DEFINITIONS
// ============================================================

// Define the fields available when searching joined tables.
function getFields()
{
    return [
        'account_id' => 'a.account_id',
        'website_id' => 'w.website_id',
        'website_name' => 'w.website_name',
        'url' => 'w.url',
        'user_id' => 'u.user_id',
        'first_name' => 'u.first_name',
        'last_name' => 'u.last_name',
        'email' => 'u.email',
        'username' => 'a.username',
        'password' => 'CAST(AES_DECRYPT(a.password, ?) AS CHAR)',
        'comment' => 'a.comment',
        'created_at' => 'a.created_at'
    ];
}

// Define the valid fields belonging to each database table.
function getTableFields($table)
{
    $tables = [
        'websites' => [
            'website_id' => 'website_id',
            'website_name' => 'website_name',
            'url' => 'url'
        ],
        'users' => [
            'user_id' => 'user_id',
            'first_name' => 'first_name',
            'last_name' => 'last_name',
            'email' => 'email'
        ],
        'accounts' => [
            'account_id' => 'account_id',
            'website_id' => 'website_id',
            'user_id' => 'user_id',
            'username' => 'username',
            'password' => 'CAST(AES_DECRYPT(password, ?) AS CHAR)',
            'comment' => 'comment',
            'created_at' => 'created_at'
        ]
    ];

    if (!array_key_exists($table, $tables)) {
        throw new InvalidArgumentException('Invalid table.');
    }

    return $tables[$table];
}

// ============================================================
// PATTERN MATCHING
// ============================================================

// Build search conditions using valid fields and parameters.
// Multiple conditions are combined using AND.
// Support exact and partial pattern matching.
function buildWhereClause(
    $criteria,
    $encryption_key,
    $match_type = 'contains',
    $fields = null
) {
    $fields = $fields ?? getFields();
    $conditions = [];
    $parameters = [];

    if (!in_array($match_type, ['exact', 'contains'], true)) {
        throw new InvalidArgumentException('Invalid match type.');
    }

    foreach ($criteria as $field => $value) {
        if (!array_key_exists($field, $fields)) {
            throw new InvalidArgumentException('Invalid field.');
        }

        if (!is_scalar($value)) {
            throw new InvalidArgumentException('Invalid search value.');
        }

        if (trim((string) $value) === '') {
            continue;
        }

        // Supply the encryption key when matching passwords.
        if ($field === 'password') {
            $parameters[] = $encryption_key;
        }

        if ($match_type === 'exact') {
            $conditions[] = $fields[$field] . ' = ?';
            $parameters[] = $value;
        } else {
            // Treat wildcard characters as literal characters.
            $value = str_replace(
                ['!', '%', '_'],
                ['!!', '!%', '!_'],
                (string) $value
            );

            $conditions[] = $fields[$field]
                . " LIKE ? ESCAPE '!'";

            $parameters[] = '%' . $value . '%';
        }
    }

    $where = '';

    if (!empty($conditions)) {
        $where = ' WHERE ' . implode(' AND ', $conditions);
    }

    return [$where, $parameters];
}

// ============================================================
// SEARCH OPERATIONS
// ============================================================

// Search account information from all three related tables.
// Decrypt the sample passwords for display.
function searchAccounts(
    $pdo,
    $criteria,
    $encryption_key,
    $match_type = 'contains'
) {
    list($where, $parameters) = buildWhereClause(
        $criteria,
        $encryption_key,
        $match_type
    );

    $sql = "
        SELECT
            a.account_id,
            w.website_id,
            w.website_name,
            w.url,
            u.user_id,
            u.first_name,
            u.last_name,
            u.email,
            a.username,
            CAST(AES_DECRYPT(a.password, ?) AS CHAR) AS password,
            a.comment,
            a.created_at
        FROM accounts AS a
        JOIN websites AS w
            ON a.website_id = w.website_id
        JOIN users AS u
            ON a.user_id = u.user_id
        $where
        ORDER BY a.account_id
    ";

    array_unshift($parameters, $encryption_key);

    $statement = $pdo->prepare($sql);
    $statement->execute($parameters);

    return $statement->fetchAll();
}

// Search an individual database table.
// Include websites and users without associated accounts.
function searchTable(
    $pdo,
    $table,
    $criteria,
    $encryption_key,
    $match_type = 'contains'
) {
    $fields = getTableFields($table);

    list($where, $parameters) = buildWhereClause(
        $criteria,
        $encryption_key,
        $match_type,
        $fields
    );

    if ($table === 'accounts') {
        $columns = "
            account_id,
            website_id,
            user_id,
            username,
            CAST(AES_DECRYPT(password, ?) AS CHAR) AS password,
            comment,
            created_at
        ";

        array_unshift($parameters, $encryption_key);
    } else {
        $columns = implode(', ', array_keys($fields));
    }

    // The first field in each table is its primary key.
    $primary_key = array_key_first($fields);

    $sql = "
        SELECT $columns
        FROM $table
        $where
        ORDER BY $primary_key
    ";

    $statement = $pdo->prepare($sql);
    $statement->execute($parameters);

    return $statement->fetchAll();
}

// ============================================================
// INSERT OPERATION
// ============================================================

// Insert a new account into the database.
// Reuse existing websites and users when possible.
// Use a transaction to maintain database consistency.
function insertAccount($pdo, $data, $encryption_key)
{
    $required = [
        'website_name',
        'url',
        'email',
        'username',
        'password'
    ];

    // Validate the required form fields.
    foreach ($required as $field) {
        if (
            !isset($data[$field])
            || !is_string($data[$field])
            || trim($data[$field]) === ''
        ) {
            throw new InvalidArgumentException(
                'Missing or invalid required field: ' . $field
            );
        }
    }

    // Validate the email address.
    if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
        throw new InvalidArgumentException(
            'Invalid email address.'
        );
    }

    // Validate the website URL.
    if (
        !filter_var($data['url'], FILTER_VALIDATE_URL)
        || !in_array(
            strtolower(parse_url($data['url'], PHP_URL_SCHEME)),
            ['http', 'https'],
            true
        )
    ) {
        throw new InvalidArgumentException(
            'Enter a valid HTTP or HTTPS website URL.'
        );
    }

    // Validate the password length before encryption.
    if (strlen($data['password']) > 511) {
        throw new InvalidArgumentException(
            'Password is too long.'
        );
    }

    $pdo->beginTransaction();

    try {
        // Check whether the website already exists.
        $statement = $pdo->prepare(
            'SELECT website_id, website_name
             FROM websites
             WHERE url = ?'
        );

        $statement->execute([$data['url']]);
        $website = $statement->fetch();

        if ($website === false) {
            // Insert a new website.
            $statement = $pdo->prepare(
                'INSERT INTO websites (website_name, url)
                 VALUES (?, ?)'
            );

            $statement->execute([
                $data['website_name'],
                $data['url']
            ]);

            $website_id = $pdo->lastInsertId();
        } else {
            // Prevent conflicting names for the same URL.
            if (
                strcasecmp(
                    $website['website_name'],
                    $data['website_name']
                ) !== 0
            ) {
                throw new InvalidArgumentException(
                    'This URL belongs to a different website name.'
                );
            }

            $website_id = $website['website_id'];
        }

        // Check whether the user already exists.
        $statement = $pdo->prepare(
            'SELECT user_id
             FROM users
             WHERE email = ?'
        );

        $statement->execute([$data['email']]);
        $user_id = $statement->fetchColumn();

        if ($user_id === false) {
            // Insert a new user.
            $statement = $pdo->prepare(
                'INSERT INTO users
                    (first_name, last_name, email)
                 VALUES (?, ?, ?)'
            );

            $statement->execute([
                $data['first_name'] ?? null,
                $data['last_name'] ?? null,
                $data['email']
            ]);

            $user_id = $pdo->lastInsertId();
        }

        // Insert the account with an encrypted password.
        $statement = $pdo->prepare(
            'INSERT INTO accounts
                (website_id, user_id, username, password, comment)
             VALUES (?, ?, ?, AES_ENCRYPT(?, ?), ?)'
        );

        $statement->execute([
            $website_id,
            $user_id,
            $data['username'],
            $data['password'],
            $encryption_key,
            $data['comment'] ?? null
        ]);

        $account_id = $pdo->lastInsertId();

        // Save all changes.
        $pdo->commit();

        return $account_id;
    } catch (Throwable $e) {
        // Undo all changes if any operation fails.
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        throw $e;
    }
}

// ============================================================
// UPDATE OPERATIONS
// ============================================================

// Validate a new value before updating a database field.
function validateUpdateValue($field, $new_value)
{
    if (!is_string($new_value) && !is_int($new_value)) {
        throw new InvalidArgumentException(
            'Invalid update value.'
        );
    }

    // Validate primary and foreign key identifiers.
    if (in_array(
        $field,
        ['account_id', 'website_id', 'user_id'],
        true
    )) {
        if (filter_var(
            $new_value,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        ) === false) {
            throw new InvalidArgumentException(
                'The identifier must be a positive integer.'
            );
        }
    }

    // Required fields cannot contain empty values.
    if (in_array(
        $field,
        ['website_name', 'url', 'email', 'username', 'password'],
        true
    )) {
        if (trim((string) $new_value) === '') {
            throw new InvalidArgumentException(
                'The selected field cannot be empty.'
            );
        }
    }

    // Validate a new email address.
    if (
        $field === 'email'
        && !filter_var($new_value, FILTER_VALIDATE_EMAIL)
    ) {
        throw new InvalidArgumentException(
            'Invalid email address.'
        );
    }

    // Validate a new website URL.
    if ($field === 'url') {
        if (
            !filter_var($new_value, FILTER_VALIDATE_URL)
            || !in_array(
                strtolower(parse_url($new_value, PHP_URL_SCHEME)),
                ['http', 'https'],
                true
            )
        ) {
            throw new InvalidArgumentException(
                'Enter a valid HTTP or HTTPS website URL.'
            );
        }
    }

    // Validate a new password.
    if (
        $field === 'password'
        && strlen((string) $new_value) > 511
    ) {
        throw new InvalidArgumentException(
            'Password is too long.'
        );
    }
}

// Update a selected field using joined table information.
// Exact matching is the default to reduce accidental updates.
function updateAccounts(
    $pdo,
    $criteria,
    $field,
    $new_value,
    $encryption_key,
    $match_type = 'exact'
) {
    $fields = [
        'account_id' => 'a.account_id',
        'website_id' => 'a.website_id',
        'user_id' => 'a.user_id',
        'website_name' => 'w.website_name',
        'url' => 'w.url',
        'first_name' => 'u.first_name',
        'last_name' => 'u.last_name',
        'email' => 'u.email',
        'username' => 'a.username',
        'password' => 'a.password',
        'comment' => 'a.comment',
        'created_at' => 'a.created_at'
    ];

    if (!array_key_exists($field, $fields)) {
        throw new InvalidArgumentException(
            'Invalid update field.'
        );
    }

    validateUpdateValue($field, $new_value);

    list($where, $parameters) = buildWhereClause(
        $criteria,
        $encryption_key,
        $match_type
    );

    // Prevent accidental updates to every account.
    if ($where === '') {
        throw new InvalidArgumentException(
            'At least one matching condition is required.'
        );
    }

    // Encrypt a new password before storing it.
    if ($field === 'password') {
        $assignment = 'a.password = AES_ENCRYPT(?, ?)';

        $parameters = array_merge(
            [$new_value, $encryption_key],
            $parameters
        );
    } else {
        $assignment = $fields[$field] . ' = ?';

        array_unshift($parameters, $new_value);
    }

    $sql = "
        UPDATE accounts AS a
        JOIN websites AS w
            ON a.website_id = w.website_id
        JOIN users AS u
            ON a.user_id = u.user_id
        SET $assignment
        $where
    ";

    $statement = $pdo->prepare($sql);
    $statement->execute($parameters);

    return $statement->rowCount();
}

// Update a field in an individual database table.
// Primary and foreign key constraints remain enforced.
function updateTable(
    $pdo,
    $table,
    $criteria,
    $field,
    $new_value,
    $encryption_key,
    $match_type = 'exact'
) {
    $fields = getTableFields($table);

    if (!array_key_exists($field, $fields)) {
        throw new InvalidArgumentException(
            'Invalid update field.'
        );
    }

    validateUpdateValue($field, $new_value);

    list($where, $parameters) = buildWhereClause(
        $criteria,
        $encryption_key,
        $match_type,
        $fields
    );

    // Require at least one matching condition.
    if ($where === '') {
        throw new InvalidArgumentException(
            'At least one matching condition is required.'
        );
    }

    // Encrypt a new password before storing it.
    if ($field === 'password') {
        $assignment = 'password = AES_ENCRYPT(?, ?)';

        $parameters = array_merge(
            [$new_value, $encryption_key],
            $parameters
        );
    } else {
        $assignment = $field . ' = ?';

        array_unshift($parameters, $new_value);
    }

    $sql = "
        UPDATE $table
        SET $assignment
        $where
    ";

    $statement = $pdo->prepare($sql);
    $statement->execute($parameters);

    return $statement->rowCount();
}

// ============================================================
// DELETE OPERATIONS
// ============================================================

// Delete accounts using one or more matching conditions.
// Preserve related website and user records.
function deleteAccounts(
    $pdo,
    $criteria,
    $encryption_key,
    $match_type = 'exact'
) {
    list($where, $parameters) = buildWhereClause(
        $criteria,
        $encryption_key,
        $match_type
    );

    // Prevent accidental deletion of every account.
    if ($where === '') {
        throw new InvalidArgumentException(
            'At least one matching condition is required.'
        );
    }

    $sql = "
        DELETE a
        FROM accounts AS a
        JOIN websites AS w
            ON a.website_id = w.website_id
        JOIN users AS u
            ON a.user_id = u.user_id
        $where
    ";

    $statement = $pdo->prepare($sql);
    $statement->execute($parameters);

    return $statement->rowCount();
}

// Delete matching records from an individual database table.
// Foreign key constraints protect referenced records.
function deleteTable(
    $pdo,
    $table,
    $criteria,
    $encryption_key,
    $match_type = 'exact'
) {
    $fields = getTableFields($table);

    list($where, $parameters) = buildWhereClause(
        $criteria,
        $encryption_key,
        $match_type,
        $fields
    );

    // Require at least one matching condition.
    if ($where === '') {
        throw new InvalidArgumentException(
            'At least one matching condition is required.'
        );
    }

    $sql = "
        DELETE FROM $table
        $where
    ";

    $statement = $pdo->prepare($sql);
    $statement->execute($parameters);

    return $statement->rowCount();
}
