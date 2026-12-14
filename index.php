<?php

require_once 'includes/helpers.php';

function e(?string $text): string
{
    return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
}

function input(string $name): string
{
    return trim((string) ($_POST[$name] ?? ''));
}

function fieldOptions(bool $includeAll = false, bool $updateableOnly = false): void
{
    if($includeAll)
    {
        echo '<option value="all">All fields</option>';
    }

    foreach(FIELDS as $key => $field)
    {
        if($updateableOnly && !array_key_exists($key, SETTERS))
        {
            continue;
        }

        echo '<option value = "' . e($key) . '">' . e($field[0]) . '</option>';

    }
    
}

$message = '';
$messageType = 'success';
$results = null;
$users = [];

if($_SERVER['REQUEST_METHOD'] === 'POST')
{
    $action = input('action');

    try {
        $pdo = connect();

        if($action === 'search')
            {
                $field = input('field');
                $field = array_key_exists($field, FIELDS) ? $field : 'all';
                $results = searchEntries($pdo, $field, input('term'));
            } elseif ($action === 'update')
            {
                $matchField = input('match_field');
                $newField = input('new_field');

                if(!array_key_exists($matchField, FIELDS) || !array_key_exists($newField, SETTERS) || input('match_value') === '' || input('new_value') === '')
                {
                    $message = 'Choose both fields and fill in both values to update.';
                    $messageType = 'error';
                } else
                {
                    $count = updateEntries($pdo, $matchField, input('match_value'), $newField, input('new_value'));
                    $message = $count . ' entr' . ($count === 1 ? 'y' : 'ies') . ' updated.';
                }  
            } elseif($action === 'insert')
            {
                $entry = ['users_id' => (int) input('users_id')];

                foreach (array_keys(SETTERS) as $key)
                {
                    $entry[$key] = input($key);
                }

                if($entry['users_id'] < 1 || in_array('', array_diff_key($entry, ['comment' => 0]), true))
                {
                    $message = 'Choose a user and every field but comment is requried to be filled in.';
                    $messageType = 'error';
                }else
                {
                    insertEntry($pdo, $entry);
                    $message = 'Entry for ' . $entry['site'] . ' added.';
                }
            } elseif($action === 'delete')
            {
                $criteria = [];

                foreach (array_keys(FIELDS) as $key)
                {
                    $criteria[$key] = input('delete_' . $key);
                }

                if(!array_filter($criteria, 'strlen'))
                {
                    $message = 'Enter at least one value to match before delete.';
                    $messageType = 'error';
                } else
                {
                    $count = deleteEntries($pdo, $criteria);
                    $message = $count . ' entr' . ($count === 1 ? 'y' : 'ies') . ' deleted.';
                }
            }
    } catch (PDOException $exception)
    {
        $message = ($exception->errorInfo[1] ?? 0) === 1062
                ? 'That entry conflicts with an existing user, email, or username.'
                : 'The database could not complete that request.';
            $messageType = 'error';
    }
}

try {
    $users = getUsers(connect());
} catch (PDOException $exception) {
    $message = $message ?: 'The database is not available.';
    $messageType = 'error';
}
?>
<!DOCTYPE html>
<html lang = "en">
    <head>
        <meta charset = "utf-8">
        <meta name  = "viewport" content = "width=device-width, initial-scale = 1">
        <title>Password Manager</title>
        <link rel = "stylesheet" href = "css/style.css">
    </head>
    <body>
        <header>
            <h1>Password Manager</h1>
            <form action = "index.php" method = "get">
                <button type = "submit" class = "clear-button"> Clear Results</button>
            </form>
        </header>
        <main>
            <?php if ($message !== '') : ?>
                <p class = "message <?= e($messageType) ?>" role = "status"><?= e($message) ?></p>
            <?php endif; ?>
            <?php if ($results !== null) : ?>
                <section aria-labelledby = "results-heading">
                    <h2 id = "results-heading">Results</h2>
                    <table>
                        <thead>
                            <tr>
                                <?php foreach (FIELDS as $field) : ?>
                                    <th scope = "col"><?= e($field[0]) ?></th>
                                <?php endforeach; ?>
                                <th scope = "col">Created</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!$results) : ?>
                                <tr>
                                    <td colspan = "8">No matching entries were found.</td>
                                </tr>
                            <?php endif; ?>
                            <?php foreach ($results as $row) : ?>
                                <tr>
                                    <td><?= e($row['user']) ?></td>
                                    <td><?= e($row['site']) ?></td>
                                    <td><?= e($row['url']) ?></td>
                                    <td><?= e($row['email']) ?></td>
                                    <td><?= e($row['username']) ?></td>
                                    <td><?= e($row['password']) ?></td>
                                    <td><?= e($row['comment']) ?></td>
                                    <td><?= e($row['created_at']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </section>
            <?php endif; ?>
            <section>
                <h2>Search</h2>
                <form action = "index.php" method = "post">
                    <input type = "hidden" name = "action" value = "search">
                    <label for = "search-field">Search in</label>
                    <select id = "search-field" name = "field">
                        <?php fieldOptions(true); ?>
                    </select>
                    <label for = "search-term">Text to find(empty = everything)</label>
                    <input type = "text" id = "search-term" name = "term">
                    <button type = "submit">Search</button>
                </form>
            </section>
            <section>
                <h2>Insert</h2>
                <form action = "index.php" method = "post">
                    <input type = "hidden" name = "action" value = "insert">
                    <label for = "insert-user">User</label>
                    <select id = "insert-user" name = "users_id" required>
                        <option value = "">Choose a user</option>
                        <?php foreach ($users as $user) : ?>
                            <option value = "<?= e((string) $user['users_id']) ?>"><?= e($user['first_name'] . ' ' . $user['last_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <label for = "insert-site">Site/App name</label>
                    <input type = "text" id = "insert-site" name = "site" required>
                    <label for = "insert-url">URL</label>
                    <input type = "text" id = "insert-url" name = "url" required>
                    <label for = "insert-email">Email</label>
                    <input type = "email" id = "insert-email" name = "email" required>
                    <label for = "insert-username">Username</label>
                    <input type = "text" id = "insert-username" name = "username" required>
                    <label for = "insert-password">Password</label>
                    <input type = "text" id = "insert-password" name = "password" required>
                    <label for = "insert-comment">Comment</label>
                    <textarea id = "insert-comment" name = "comment" rows = "4"></textarea>
                    <button type = "submit">Insert</button>
                </form>
            </section>
            <section>
                <h2>Update</h2>
                <form action = "index.php" method = "post">
                    <input type = "hidden" name = "action" value = "update">
                    <label for = "match-field">Find entries where</label>
                    <select id = "match-field" name = "match_field">
                        <?php fieldOptions(); ?>
                    </select>
                    <label for = "match-value">contains</label>
                    <input type = "text" id = "match-value" name = "match_value" required>
                    <label for = "new-field">Then change</label>
                    <select id = "new-field" name = "new_field">
                        <?php fieldOptions(false, true); ?>
                    </select>
                    <label for = "new-value">to</label>
                    <input type = "text" id = "new-value" name = "new_value" required>
                    <button type = "submit">Update</button>
                </form>
            </section>
            <section>
                <h2>Delete</h2>
                <p>Entries matching every value you fill will be deleted.</p>
                <form action = "index.php" method = "post">
                    <input type = "hidden" name = "action" value = "delete">
                    <?php foreach (FIELDS as $key => $field) : ?>
                        <label for = "delete-<?= e($key) ?>"><?= e($field[0]) ?> contains</label>
                        <input type = "text" id = "delete-<?= e($key) ?>" name = "delete_<?= e($key) ?>">
                    <?php endforeach; ?>
                    <button type = "submit" class = "danger">Delete</button>
                </form>
            </section>
        </main>
    </body>
</html>