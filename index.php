<?php

session_start();
require_once './includes/helpers.php';

$_SESSION['csrf_token'] ??= bin2hex(random_bytes(32));
$message = $_SESSION['insert_message'] ?? '';
unset($_SESSION['insert_message']);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'insert') {
    $token = $_POST['csrf_token'] ?? '';
    $entry = [];

    foreach (['site_name', 'url', 'email', 'username', 'password', 'comment'] as $field) {
        $value = $_POST[$field] ?? '';
        $value = is_string($value) ? $value : '';
        $entry[$field] = $field === 'password' ? $value : trim($value);
    }

    if (!is_string($token) || !hash_equals($_SESSION['csrf_token'], $token)) {
        $message = 'Reload the page and try again.';
    } elseif (
        $entry['site_name'] === '' || $entry['username'] === '' ||
        $entry['password'] === '' ||
        !filter_var($entry['email'], FILTER_VALIDATE_EMAIL) ||
        !filter_var($entry['url'], FILTER_VALIDATE_URL)
    ) {
        $message = 'Enter a site name, valid URL, valid email, username, and password.';
    } else {
        try {
            insertPasswordEntry(connectToDatabase(), $entry);
            $_SESSION['insert_message'] = 'Password entry added.';
            header('Location: ./index.php', true, 303);
            exit;
        } catch (PDOException $error) {
            error_log($error->getMessage());
            $message = 'The entry could not be saved. Check the PHP server terminal.';
        }
    }
}

$searchResults = null;
$searchError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'search') {
    $searchResults = [];
    $field = $_POST['field'] ?? '';
    $term = $_POST['term'] ?? '';

    if (is_string($field) && is_string($term)) {
        $term = $field === 'password' ? $term : trim($term);

        if ($term === '') {
            $searchError = 'Enter a search value.';
        } else {
            try {
                $searchResults = searchPasswordEntries(connectToDatabase(), $field, $term);
            } catch (InvalidArgumentException $error) {
                $searchError = $error->getMessage();
            } catch (PDOException $error) {
                error_log($error->getMessage());
                $searchError = 'The search could not be completed.';
            }
        }
    } else {
        $searchError = 'Enter a valid search field and value.';
    }
}

$updateMessage = $_SESSION['update_message'] ?? '';
unset($_SESSION['update_message']);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update') {
    $token = $_POST['csrf_token'] ?? '';
    $matchField = $_POST['match_field'] ?? '';
    $matchValue = $_POST['match_value'] ?? '';
    $updateField = $_POST['update_field'] ?? '';
    $newValue = $_POST['new_value'] ?? '';

    if (!is_string($token) || !hash_equals($_SESSION['csrf_token'], $token)) {
        $updateMessage = 'Reload the page and try again.';
    } elseif (
        !is_string($matchField) || !is_string($matchValue) ||
        !is_string($updateField) || !is_string($newValue)
    ) {
        $updateMessage = 'Enter valid update values.';
    } else {
        $matchValue = $matchField === 'password' ? $matchValue : trim($matchValue);
        $newValue = $updateField === 'password' ? $newValue : trim($newValue);

        try {
            $count = updatePasswordEntries(
                connectToDatabase(),
                $matchField,
                $matchValue,
                $updateField,
                $newValue
            );
            $updateMessage = $count === 0
                ? 'No rows changed. Check your match value and new value.'
                : "Update saved. Rows changed: $count.";
        } catch (InvalidArgumentException $error) {
            $updateMessage = $error->getMessage();
        } catch (PDOException $error) {
            error_log($error->getMessage());
            $updateMessage = 'The update could not be saved. Check that the site name or email is unique.';
        }

        $_SESSION['update_message'] = $updateMessage;
        header('Location: ./index.php', true, 303);
        exit;
    }
}

$deleteMessage = $_SESSION['delete_message'] ?? '';
unset($_SESSION['delete_message']);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    $token = $_POST['csrf_token'] ?? '';
    $field = $_POST['delete_field'] ?? '';
    $value = $_POST['delete_value'] ?? '';

    if (!is_string($token) || !hash_equals($_SESSION['csrf_token'], $token)) {
        $deleteMessage = 'Reload the page and try again.';
    } elseif (!is_string($field) || !is_string($value)) {
        $deleteMessage = 'Enter a valid field and match value.';
    } else {
        $value = $field === 'password' ? $value : trim($value);

        try {
            $count = deletePasswordEntries(connectToDatabase(), $field, $value);
            $deleteMessage = $count === 0
                ? 'No matching entries found.'
                : "Entries deleted: $count.";
        } catch (InvalidArgumentException $error) {
            $deleteMessage = $error->getMessage();
        } catch (PDOException $error) {
            error_log($error->getMessage());
            $deleteMessage = 'The entries could not be deleted. Check the PHP server terminal.';
        }

        $_SESSION['delete_message'] = $deleteMessage;
        header('Location: ./index.php', true, 303);
        exit;
    }
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Student Passwords</title>
</head>
<body>
    <h1>Student Passwords</h1>
    <h2>Search Password Entries</h2>

<form action="./index.php" method="post">
    <input type="hidden" name="action" value="search">

    <label>
        Search by
        <select name="field">
            <option value="site_name">Site or app name</option>
            <option value="url">URL</option>
            <option value="email">Email</option>
            <option value="username">Username</option>
            <option value="password">Password</option>
            <option value="comment">Comment</option>
        </select>
    </label>

    <label>
        Search value
        <input type="password" name="term" autocomplete="off" required>
    </label>

    <button type="submit">Search</button>
    <button type="submit" formmethod="get" formaction="./index.php"
        formnovalidate form="clear-results">Clear Results</button>
</form>

<form id="clear-results" action="./index.php" method="get"></form>

<?php if ($searchResults !== null): ?>
    <table>
        <caption>Search results</caption>
        <thead>
            <tr>
                <th scope="col">ID</th>
                <th scope="col">Site or app</th>
                <th scope="col">URL</th>
                <th scope="col">Email</th>
                <th scope="col">Username</th>
                <th scope="col">Password</th>
                <th scope="col">Comment</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($searchError !== '' || $searchResults === []): ?>
                <tr>
                    <td colspan="7"><?= htmlspecialchars(
                        $searchError ?: 'No matching entries found.',
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?></td>
                </tr>
            <?php else: ?>
                <?php foreach ($searchResults as $row): ?>
                    <tr>
                        <td><?= (int) $row['entry_id'] ?></td>
                        <?php foreach (['site_name', 'url', 'email', 'username'] as $column): ?>
                            <td><?= htmlspecialchars($row[$column], ENT_QUOTES, 'UTF-8') ?></td>
                        <?php endforeach; ?>
                        <td>••••••••</td>
                        <td><?= htmlspecialchars($row['comment'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
<?php endif; ?>
    <h2>Add Password</h2>

    <?php if ($message !== ''): ?>
        <p role="status"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>

    <form action="./index.php" method="post">
        <input type="hidden" name="action" value="insert">
        <input type="hidden" name="csrf_token"
            value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">

        <p><label>Site or app name <input name="site_name" maxlength="150" required></label></p>
        <p><label>URL <input type="url" name="url" maxlength="2048" required></label></p>
        <p><label>Email <input type="email" name="email" maxlength="254" required></label></p>
        <p><label>Username <input name="username" maxlength="150" required></label></p>
        <p><label>Password <input type="password" name="password" required></label></p>
        <p><label>Comment <textarea name="comment" rows="3"></textarea></label></p>

        <button type="submit">Add Password</button>
    </form>
    <h2>Update Password Entries</h2>

<?php if ($updateMessage !== ''): ?>
    <p role="status"><?= htmlspecialchars($updateMessage, ENT_QUOTES, 'UTF-8') ?></p>
<?php endif; ?>

<?php
$updateFields = [
    'site_name' => 'Site or app name',
    'url' => 'URL',
    'email' => 'Email',
    'username' => 'Username',
    'password' => 'Password',
    'comment' => 'Comment',
];
?>

<form action="./index.php" method="post">
    <input type="hidden" name="action" value="update">
    <input type="hidden" name="csrf_token"
        value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">

    <p>
        <label>Match by
            <select name="match_field">
                <?php foreach ($updateFields as $value => $label): ?>
                    <option value="<?= $value ?>"><?= $label ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Match value
            <input type="password" name="match_value" autocomplete="off" required>
        </label>
    </p>

    <p>
        <label>Field to change
            <select name="update_field">
                <?php foreach ($updateFields as $value => $label): ?>
                    <option value="<?= $value ?>"><?= $label ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>New value
            <input type="password" name="new_value" autocomplete="off">
        </label>
    </p>

    <button type="submit">Update</button>
</form>

<h2>Delete Password Entries</h2>

<?php if ($deleteMessage !== ''): ?>
    <p role="status"><?= htmlspecialchars($deleteMessage, ENT_QUOTES, 'UTF-8') ?></p>
<?php endif; ?>

<form action="./index.php" method="post"
    onsubmit="return confirm('Delete all password entries that match this value?');">
    <input type="hidden" name="action" value="delete">
    <input type="hidden" name="csrf_token"
        value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">

    <label>Match by
        <select name="delete_field">
            <?php foreach ($updateFields as $value => $label): ?>
                <option value="<?= $value ?>"><?= $label ?></option>
            <?php endforeach; ?>
        </select>
    </label>

    <label>Match value
        <input type="password" name="delete_value" autocomplete="off" required>
    </label>

    <button type="submit">Delete Matching Entries</button>
</form>
<script>
    function setValueInputType(fieldName, valueName) {
        const field = document.querySelector(`select[name="${fieldName}"]`);
        const value = document.querySelector(`input[name="${valueName}"]`);

        function updateInputType() {
            value.type = field.value === 'password' ? 'password' : 'text';
        }

        field.addEventListener('change', () => {
            // Clear the previous value so a password never becomes visible.
            value.value = '';
            updateInputType();
        });

        updateInputType();
    }

    setValueInputType('field', 'term');
    setValueInputType('match_field', 'match_value');
    setValueInputType('update_field', 'new_value');
    setValueInputType('delete_field', 'delete_value');
</script>
</body>
</html>