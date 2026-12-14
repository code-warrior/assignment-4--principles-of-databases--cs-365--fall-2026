<?php

require 'includes/config.php';
require 'includes/helpers.php';

$saveError = '';
$updateMessage = '';
$deleteMessage = '';
$accountUpdateMessage = '';

$action = ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST'
    ? ($_POST['action'] ?? '')
    : '';

if ($action === 'add_account') {
    try {
        addAccount($pdo, $_POST);
        header('Location: index.php?saved=1', true, 303);
        exit;
    } catch (PDOException $error) {
        $saveError = 'The database could not save this account.';
    } catch (InvalidArgumentException | RuntimeException $error) {
        $saveError = $error->getMessage();
    }
}

if ($action === 'update_site_url') {
    try {
        $changed = updateSiteUrl(
            $pdo,
            trim((string) ($_POST['update_site_name'] ?? '')),
            trim((string) ($_POST['current_url'] ?? '')),
            trim((string) ($_POST['new_url'] ?? ''))
        );

        $updateMessage = $changed > 0
            ? 'Site URL updated.'
            : 'No URL changed. Check the site name and current URL.';
    } catch (PDOException $error) {
        $updateMessage = 'The database could not update the URL.';
    } catch (InvalidArgumentException $error) {
        $updateMessage = $error->getMessage();
    }
}

if ($action === 'delete_account') {
    $accountId = filter_var(
        $_POST['delete_account_id'] ?? '',
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    );
    $email = filter_var($_POST['delete_email'] ?? '', FILTER_VALIDATE_EMAIL);

    if ($accountId === false || $email === false) {
        $deleteMessage = 'Enter a valid account ID and email address.';
    } else {
        try {
            $deleteMessage = deleteAccount($pdo, $accountId, $email)
                ? 'Account deleted.'
                : 'No account matched that ID and email.';
        } catch (PDOException $error) {
            $deleteMessage = 'The database could not delete this account.';
        }
    }
}

if ($action === 'update_account_field') {
    $accountId = filter_var(
        $_POST['update_account_id'] ?? '',
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    );

    try {
        $field = (string) ($_POST['update_field'] ?? '');
        $newValue = $field === 'password'
            ? (string) ($_POST['update_password'] ?? '')
            : trim((string) ($_POST['update_value'] ?? ''));

        $changed = updateAccountField(
            $pdo,
            $accountId === false ? 0 : $accountId,
            trim((string) ($_POST['update_current_email'] ?? '')),
            $field,
            $newValue
        );

        $accountUpdateMessage = $changed > 0
            ? 'Account updated.'
            : 'No account value changed. Check the ID, current email, and new value.';
    } catch (PDOException $error) {
        $accountUpdateMessage = 'The database could not update this account.';
    } catch (InvalidArgumentException | RuntimeException $error) {
        $accountUpdateMessage = $error->getMessage();
    }
}

$input = $_GET['search'] ?? '';
$search = is_string($input) ? trim($input) : '';
$results = $search === '' ? [] : searchAccounts($pdo, $search);

$passwordSearch = $action === 'search_password';
$passwordSearchMessage = '';

if ($passwordSearch) {
    $results = [];
    $accountId = filter_var(
        $_POST['password_search_id'] ?? '',
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    );
    $password = $_POST['search_password_value'] ?? '';

    if ($accountId === false || !is_string($password) || $password === '') {
        $passwordSearchMessage = 'Enter a valid account ID and a password.';
    } else {
        try {
            $results = searchAccountByPassword($pdo, $accountId, $password);
        } catch (PDOException $error) {
            $passwordSearchMessage = 'The database could not complete the search.';
        } catch (RuntimeException $error) {
            $passwordSearchMessage = $error->getMessage();
        }
    }
}

function escapeHtml(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Student Passwords</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <main>
        <h1>Student Passwords</h1>

        <form action="index.php" method="get">
            <label for="search">Search Accounts</label>
            <input type="search" id="search" name="search"
                   value="<?= escapeHtml($search) ?>" required>
            <button type="submit">Search</button>
        </form>

        <form action="index.php" method="post">
            <input type="hidden" name="action" value="search_password">

            <label for="password_search_id">Account ID</label>
            <input type="number" id="password_search_id" name="password_search_id"
                   min="1" required>

            <label for="search_password_value">Password to match</label>
            <input type="password" id="search_password_value" name="search_password_value"
                   required>

            <button type="submit">Search by Password</button>
        </form>

        <form action="index.php" method="get">
            <button type="submit">Clear Search</button>
        </form>

        <h2>Add an account</h2>

        <?php if ($saveError !== ''): ?>
            <p role="alert"><?= escapeHtml($saveError) ?></p>
        <?php elseif (($_GET['saved'] ?? '') === '1'): ?>
            <p role="status">Account saved.</p>
        <?php endif; ?>

        <form action="index.php" method="post">
            <input type="hidden" name="action" value="add_account">

            <p>
                <label for="site_name">Site or app name</label>
                <input type="text" id="site_name" name="site_name" maxlength="100" required>
            </p>

            <p>
                <label for="url">URL</label>
                <input type="url" id="url" name="url" maxlength="2048" required>
            </p>

            <p>
                <label for="email">Email address</label>
                <input type="email" id="email" name="email" maxlength="254" required>
            </p>

            <p>
                <label for="username">Username</label>
                <input type="text" id="username" name="username" maxlength="100" required>
            </p>

            <p>
                <label for="password">Password</label>
                <input type="password" id="password" name="password"
                       autocomplete="new-password" required>
            </p>

            <p>
                <label for="comment">Comment</label>
                <textarea id="comment" name="comment" rows="3"></textarea>
            </p>

            <button type="submit">Add Account</button>
        </form>

        <h2>Update a site URL</h2>

        <?php if ($updateMessage !== ''): ?>
            <p role="status"><?= escapeHtml($updateMessage) ?></p>
        <?php endif; ?>

        <form action="index.php" method="post">
            <input type="hidden" name="action" value="update_site_url">

            <p>
                <label for="update_site_name">Site or app name</label>
                <input type="text" id="update_site_name" name="update_site_name"
                       maxlength="100" required>
            </p>

            <p>
                <label for="current_url">Current URL</label>
                <input type="url" id="current_url" name="current_url"
                       maxlength="2048" required>
            </p>

            <p>
                <label for="new_url">New URL</label>
                <input type="url" id="new_url" name="new_url"
                       maxlength="2048" required>
            </p>

            <button type="submit">Update URL</button>
        </form>

        <h2>Update an Account</h2>

        <?php if ($accountUpdateMessage !== ''): ?>
            <p role="status"><?= escapeHtml($accountUpdateMessage) ?></p>
        <?php endif; ?>

        <form action="index.php" method="post">
            <input type="hidden" name="action" value="update_account_field">

            <p>
                <label for="update_account_id">Account ID</label>
                <input type="number" id="update_account_id" name="update_account_id"
                       min="1" required>
            </p>

            <p>
                <label for="update_current_email">Current Email</label>
                <input type="email" id="update_current_email" name="update_current_email"
                       required>
            </p>

            <p>
                <label for="update_field">Field to change</label>
                <select id="update_field" name="update_field">
                    <option value="email">Email</option>
                    <option value="username">Username</option>
                    <option value="comment">Comment</option>
                    <option value="password">Password</option>
                </select>
            </p>

            <p>
                <label for="update_value">New email, username, or comment</label>
                <textarea id="update_value" name="update_value" rows="3"></textarea>
            </p>

            <p>
                <label for="update_password">New password</label>
                <input type="password" id="update_password" name="update_password"
                       autocomplete="new-password">
            </p>

            <button type="submit">Update Account</button>
        </form>

        <h2>Delete an Account</h2>

        <?php if ($deleteMessage !== ''): ?>
            <p role="status"><?= escapeHtml($deleteMessage) ?></p>
        <?php endif; ?>

        <form action="index.php" method="post">
            <input type="hidden" name="action" value="delete_account">

            <p>
                <label for="delete_account_id">Account ID</label>
                <input type="number" id="delete_account_id" name="delete_account_id"
                       min="1" required>
            </p>

            <p>
                <label for="delete_email">Email Address</label>
                <input type="email" id="delete_email" name="delete_email" required>
            </p>

            <button type="submit">Delete Account</button>
        </form>

        <?php if ($search !== '' || $passwordSearch): ?>
            <table>
                <caption>Search Results</caption>
                <thead>
                    <tr>
                        <th scope="col">Account ID</th>
                        <th scope="col">Site or app</th>
                        <th scope="col">URL</th>
                        <th scope="col">Email</th>
                        <th scope="col">Username</th>
                        <th scope="col">Comment</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($results === []): ?>
                        <tr>
                            <td colspan="6"><?= escapeHtml(
                                $passwordSearchMessage !== ''
                                    ? $passwordSearchMessage
                                    : 'No matching accounts found.'
                            ) ?></td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($results as $account): ?>
                            <tr>
                                <td><?= escapeHtml((string) $account['account_id']) ?></td>
                                <td><?= escapeHtml($account['site_name']) ?></td>
                                <td><?= escapeHtml($account['url']) ?></td>
                                <td><?= escapeHtml($account['email']) ?></td>
                                <td><?= escapeHtml($account['username']) ?></td>
                                <td><?= escapeHtml($account['comment'] ?? '') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </main>
</body>
</html>
