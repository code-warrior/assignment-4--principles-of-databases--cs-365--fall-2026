<?php

function searchAccounts(PDO $pdo, string $search): array
{
    $statement = $pdo->prepare(
        'SELECT a.account_id, s.site_name, s.url, a.email, a.username, a.comment
         FROM accounts AS a
         JOIN sites AS s ON s.site_id = a.site_id
         WHERE s.site_name LIKE ?
            OR s.url LIKE ?
            OR a.email LIKE ?
            OR a.username LIKE ?
            OR a.comment LIKE ?
         ORDER BY s.site_name, a.username, a.account_id'
    );

    $pattern = '%' . $search . '%';
    $statement->execute(array_fill(0, 5, $pattern));

    return $statement->fetchAll(PDO::FETCH_ASSOC);
}

function accountEncryptionKey(): string
{
    $keyHex = getenv('STUDENT_PASSWORDS_KEY');

    if ($keyHex === false || strlen($keyHex) !== 64 || !ctype_xdigit($keyHex)) {
        throw new RuntimeException('Start the PHP server with the assignment encryption key.');
    }

    return hex2bin($keyHex);
}

function searchAccountByPassword(PDO $pdo, int $accountId, string $password): array
{
    $key = accountEncryptionKey();

    $statement = $pdo->prepare(
        'SELECT a.account_id, s.site_name, s.url, a.email, a.username, a.comment,
                a.password_encrypted
         FROM accounts AS a
         JOIN sites AS s ON s.site_id = a.site_id
         WHERE a.account_id = ?'
    );
    $statement->execute([$accountId]);
    $account = $statement->fetch(PDO::FETCH_ASSOC);

    if ($account === false) {
        return [];
    }

    $encrypted = $account['password_encrypted'];
    $nonceSize = SODIUM_CRYPTO_SECRETBOX_NONCEBYTES;

    if (strlen($encrypted) < $nonceSize + SODIUM_CRYPTO_SECRETBOX_MACBYTES) {
        return [];
    }

    $savedPassword = sodium_crypto_secretbox_open(
        substr($encrypted, $nonceSize),
        substr($encrypted, 0, $nonceSize),
        $key
    );

    if ($savedPassword === false || !hash_equals($savedPassword, $password)) {
        return [];
    }

    unset($account['password_encrypted']);

    return [$account];
}

function encryptAccountPassword(string $password): string
{
    if ($password === '' || strlen($password) > 984) {
        throw new InvalidArgumentException('Enter a password between 1 and 984 bytes.');
    }

    $key = accountEncryptionKey();
    $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);

    return $nonce . sodium_crypto_secretbox($password, $nonce, $key);
}

function addAccount(PDO $pdo, array $form): void
{
    $siteName = trim((string) ($form['site_name'] ?? ''));
    $url = trim((string) ($form['url'] ?? ''));
    $email = trim((string) ($form['email'] ?? ''));
    $username = trim((string) ($form['username'] ?? ''));
    $password = (string) ($form['password'] ?? '');
    $comment = trim((string) ($form['comment'] ?? ''));

    if ($siteName === '' || $username === '' || $password === ''
        || !filter_var($url, FILTER_VALIDATE_URL)
        || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new InvalidArgumentException(
            'Complete the required fields with a valid URL and email.'
        );
    }

    $encryptedPassword = encryptAccountPassword($password);

    $pdo->beginTransaction();

    try {
        $findSite = $pdo->prepare(
            'SELECT site_id FROM sites
             WHERE site_name = ? AND url = ?
             ORDER BY site_id LIMIT 1'
        );
        $findSite->execute([$siteName, $url]);
        $siteId = $findSite->fetchColumn();

        if ($siteId === false) {
            $insertSite = $pdo->prepare(
                'INSERT INTO sites (site_name, url) VALUES (?, ?)'
            );
            $insertSite->execute([$siteName, $url]);
            $siteId = $pdo->lastInsertId();
        }

        $insertAccount = $pdo->prepare(
            'INSERT INTO accounts (site_id, email, username, password_encrypted, comment)
             VALUES (?, ?, ?, ?, ?)'
        );
        $insertAccount->execute([
            $siteId,
            $email,
            $username,
            $encryptedPassword,
            $comment,
        ]);

        $pdo->commit();
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        throw $error;
    }
}

function updateSiteUrl(PDO $pdo, string $siteName, string $currentUrl, string $newUrl): int
{
    if ($siteName === '' || $currentUrl === ''
        || !filter_var($newUrl, FILTER_VALIDATE_URL)
        || strlen($newUrl) > 2048) {
        throw new InvalidArgumentException(
            'Enter the site name, current URL, and a valid new URL.'
        );
    }

    $statement = $pdo->prepare(
        'UPDATE sites SET url = ? WHERE site_name = ? AND url = ?'
    );
    $statement->execute([$newUrl, $siteName, $currentUrl]);

    return $statement->rowCount();
}

function deleteAccount(PDO $pdo, int $accountId, string $email): bool
{
    $statement = $pdo->prepare(
        'DELETE FROM accounts WHERE account_id = ? AND email = ?'
    );
    $statement->execute([$accountId, $email]);

    return $statement->rowCount() === 1;
}

function updateAccountField(
    PDO $pdo,
    int $accountId,
    string $currentEmail,
    string $field,
    string $newValue
): int {
    $columns = [
        'email' => '`email`',
        'username' => '`username`',
        'comment' => '`comment`',
        'password' => '`password_encrypted`',
    ];

    if ($accountId < 1
        || !filter_var($currentEmail, FILTER_VALIDATE_EMAIL)
        || !isset($columns[$field])) {
        throw new InvalidArgumentException(
            'Enter a valid account ID, current email, and field.'
        );
    }

    if ($field === 'email'
        && (strlen($newValue) > 254 || !filter_var($newValue, FILTER_VALIDATE_EMAIL))) {
        throw new InvalidArgumentException('Enter a valid new email address.');
    }

    if ($field === 'username' && ($newValue === '' || strlen($newValue) > 100)) {
        throw new InvalidArgumentException('Enter a username between 1 and 100 bytes.');
    }

    if ($field === 'comment' && strlen($newValue) > 65535) {
        throw new InvalidArgumentException('Enter a shorter comment.');
    }

    if ($field === 'password') {
        $newValue = encryptAccountPassword($newValue);
    }

    $column = $columns[$field];
    $statement = $pdo->prepare(
        "UPDATE accounts SET $column = ? WHERE account_id = ? AND email = ?"
    );
    $statement->execute([$newValue, $accountId, $currentEmail]);

    return $statement->rowCount();
}
