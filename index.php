
<?php

require_once __DIR__ . '/php/helpers.php';

$results = [];
$message = '';
$searched = false;

$fields = [
    'site_name' => 'Website / App Name',
    'url' => 'URL',
    'email' => 'Email Address',
    'username' => 'Username',
    'password' => 'Password',
    'comment' => 'Comment'
];

function escape($value)
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        'UTF-8'
    );
}

function fieldOptions($fields)
{
    foreach ($fields as $value => $label) {
        echo '<option value="' . escape($value) . '">'
            . escape($label) . '</option>';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    try {
        if ($action !== 'clear') {
            $pdo = connectDatabase();
        }

        switch ($action) {
            case 'search':
                $searched = true;

                $results = searchEntries(
                    $pdo,
                    $_POST['field'],
                    $_POST['value']
                );

                break;

            case 'insert':
                insertEntry($pdo, $_POST);
                $message = 'Entry inserted successfully.';
                break;

            case 'update':
                $count = updateEntry(
                    $pdo,
                    $_POST['match_field'],
                    $_POST['match_value'],
                    $_POST['update_field'],
                    $_POST['new_value']
                );

                $message = $count . ' row(s) changed.';
                break;

            case 'delete':
                $count = deleteEntry(
                    $pdo,
                    $_POST['field'],
                    $_POST['value']
                );

                $message = $count . ' entry(s) deleted.';
                break;

            case 'clear':
                $results = [];
                $message = '';
                $searched = false;
                break;
        }

    } catch (Throwable $e) {
        $message = 'Database operation failed.';
        error_log($e->getMessage());
    }
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Student Password Manager</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f4f4f4;
            max-width: 1100px;
            margin: 30px auto;
            padding: 20px;
        }

        h1 {
            color: #222;
        }

        section {
            background: white;
            padding: 20px;
            margin-bottom: 20px;
            border: 1px solid #ccc;
            border-radius: 6px;
        }

        label {
            display: block;
            margin-top: 12px;
        }

        input, select, textarea {
            box-sizing: border-box;
            width: 100%;
            padding: 9px;
            margin-top: 5px;
        }

        button {
            background: #234e70;
            color: white;
            border: none;
            padding: 10px 18px;
            margin-top: 15px;
            cursor: pointer;
            border-radius: 4px;
        }

        .clear, .delete {
            background: #a52a2a;
        }

        .message {
            padding: 12px;
            background: #e8edf2;
            border: 1px solid #aaa;
        }

        table {
            border-collapse: collapse;
            width: 100%;
            background: white;
        }

        th, td {
            border: 1px solid #aaa;
            padding: 10px;
            text-align: left;
            overflow-wrap: anywhere;
        }

        th {
            background: #234e70;
            color: white;
        }

        .results {
            overflow-x: auto;
        }
    </style>
</head>

<body>

<h1>Student Password Manager</h1>

<form method="post">
    <button class="clear"
            name="action"
            value="clear">
        Clear Results
    </button>
</form>

<?php if ($message !== ''): ?>
    <p class="message">
        <?= escape($message) ?>
    </p>
<?php endif; ?>

<section>
    <h2>Search Entries</h2>

    <form method="post">
        <label for="search-field">Search By</label>

        <select id="search-field" name="field">
            <?php fieldOptions($fields); ?>
        </select>

        <label for="search-value">Search Value</label>

        <input id="search-value"
               type="text"
               name="value">

        <button name="action" value="search">
            Search
        </button>
    </form>
</section>

<?php if ($searched): ?>
    <section class="results">
        <h2>Search Results</h2>

        <table>
            <thead>
                <tr>
                    <th>Website / App</th>
                    <th>URL</th>
                    <th>Email</th>
                    <th>Username</th>
                    <th>Password</th>
                    <th>Comment</th>
                </tr>
            </thead>

            <tbody>
                <?php if (empty($results)): ?>
                    <tr>
                        <td colspan="6">
                            <?= escape(
                                $message !== ''
                                ? $message
                                : 'No matching entries found.'
                            ) ?>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($results as $row): ?>
                        <tr>
                            <td>
                                <?= escape($row['site_name']) ?>
                            </td>
                            <td>
                                <?= escape($row['url']) ?>
                            </td>
                            <td>
                                <?= escape($row['email']) ?>
                            </td>
                            <td>
                                <?= escape($row['username']) ?>
                            </td>
                            <td>
                                <?= escape($row['password']) ?>
                            </td>
                            <td>
                                <?= escape($row['comment']) ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </section>
<?php endif; ?>

<section>
    <h2>Insert New Entry</h2>

    <form method="post">
        <label for="site-name">Website / App Name</label>
        <input id="site-name"
               type="text"
               name="site_name"
               required>

        <label for="url">URL</label>
        <input id="url"
               type="url"
               name="url"
               required>

        <label for="email">Email Address</label>
        <input id="email"
               type="email"
               name="email">

        <label for="username">Username</label>
        <input id="username"
               type="text"
               name="username">

        <label for="password">Password</label>
        <input id="password"
               type="password"
               name="password"
               required>

        <label for="comment">Comment</label>
        <textarea id="comment"
                  name="comment"
                  rows="4"></textarea>

        <button name="action" value="insert">
            Insert Entry
        </button>
    </form>
</section>

<section>
    <h2>Update Entry</h2>

    <form method="post">
        <label for="match-field">Find Entry By</label>

        <select id="match-field" name="match_field">
            <?php fieldOptions($fields); ?>
        </select>

        <label for="match-value">Existing Value</label>
        <input id="match-value"
               type="text"
               name="match_value"
               required>

        <label for="update-field">Field to Update</label>

        <select id="update-field" name="update_field">
            <?php fieldOptions($fields); ?>
        </select>

        <label for="new-value">New Value</label>
        <input id="new-value"
               type="text"
               name="new_value">

        <button name="action" value="update">
            Update Entry
        </button>
    </form>
</section>

<section>
    <h2>Delete Entry</h2>

    <form method="post"
          onsubmit="return confirm('Delete matching entries?');">

        <label for="delete-field">Delete By</label>

        <select id="delete-field" name="field">
            <?php fieldOptions($fields); ?>
        </select>

        <label for="delete-value">Matching Value</label>

        <input id="delete-value"
               type="text"
               name="value"
               required>

        <button class="delete"
                name="action"
                value="delete">
            Delete Entry
        </button>
    </form>
</section>

</body>
</html>
