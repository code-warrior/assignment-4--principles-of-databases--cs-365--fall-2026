
<?php

require_once __DIR__ . '/includes/helpers.php';

// Store results and messages
$results = [];
$message = '';
$error = '';
$showResults = false;

// HTML escaping helper
function escapeHtml($value): string
{
    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

// Process submitted forms
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $action = $_POST['action'] ?? '';

    try {

        switch ($action) {

            case 'search':

                $searchTerm = trim($_POST['search_term'] ?? '');

                $results = searchPasswords($pdo, $searchTerm);

                $showResults = true;

                if (count($results) > 0) {
                    $message = count($results) . ' result(s) found.';
                } else {
                    $message = 'No matching records found.';
                }

                break;

            case 'insert':

                $data = [
                    'website_name' => trim($_POST['website_name'] ?? ''),
                    'url' => trim($_POST['url'] ?? ''),
                    'email' => trim($_POST['email'] ?? ''),
                    'username' => trim($_POST['username'] ?? ''),
                    'password' => $_POST['password'] ?? '',
                    'comment' => trim($_POST['comment'] ?? '')
                ];

                insertPasswordEntry($pdo, $data);

                $message = 'New website account inserted successfully.';

                break;

            case 'update':

                $fieldToUpdate = $_POST['field_to_update'] ?? '';
                $newValue = $_POST['new_value'] ?? '';

                $conditions = [];

                $matchField1 = $_POST['match_field1'] ?? '';
                $matchValue1 = trim($_POST['match_value1'] ?? '');

                $matchField2 = $_POST['match_field2'] ?? '';
                $matchValue2 = trim($_POST['match_value2'] ?? '');

                if ($matchField1 !== '' && $matchValue1 !== '') {
                    $conditions[$matchField1] = $matchValue1;
                }

                if ($matchField2 !== '' && $matchValue2 !== '') {
                    $conditions[$matchField2] = $matchValue2;
                }

                $updated = updatePasswordEntry(
                    $pdo,
                    $fieldToUpdate,
                    $newValue,
                    $conditions
                );

                $message = $updated . ' record(s) updated.';

                break;

            case 'delete':

                $conditions = [];

                $matchField1 = $_POST['match_field1'] ?? '';
                $matchValue1 = trim($_POST['match_value1'] ?? '');

                $matchField2 = $_POST['match_field2'] ?? '';
                $matchValue2 = trim($_POST['match_value2'] ?? '');

                if ($matchField1 !== '' && $matchValue1 !== '') {
                    $conditions[$matchField1] = $matchValue1;
                }

                if ($matchField2 !== '' && $matchValue2 !== '') {
                    $conditions[$matchField2] = $matchValue2;
                }

                $deleted = deletePasswordEntries(
                    $pdo,
                    $conditions
                );

                $message = $deleted . ' record(s) deleted.';

                break;

            case 'clear':

                $results = [];
                $message = '';
                $showResults = false;

                break;


            default:

                throw new InvalidArgumentException(
                    'Invalid action requested.'
                );
        }

    } catch (Throwable $e) {

        $error = $e->getMessage();

        // Failed searches must still display a result table.
        if ($action === 'search') {
            $showResults = true;
        }
    }
}

$availableFields = [
    'first_name' => 'First Name',
    'last_name' => 'Last Name',
    'website_name' => 'Website Name',
    'url' => 'URL',
    'email' => 'Email',
    'username' => 'Username',
    'password' => 'Password',
    'comment' => 'Comment',
    'created_at' => 'Created At'
];

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Password Database Manager</title>

    <link rel="stylesheet" href="css/style.css">

</head>

<body>

<main class="container">

    <header>

        <h1>Password Database Manager</h1>

        <p>
            Search, insert, update, and delete
            password database entries.
        </p>

    </header>

    <form method="POST" class="clear-form">

        <button type="submit"
                name="action"
                value="clear"
                class="clear-button">

            Clear Results

        </button>

    </form>

    <?php if ($message !== ''): ?>

        <div class="message">

            <?= escapeHtml($message) ?>

        </div>

    <?php endif; ?>


    <?php if ($error !== ''): ?>

        <div class="error">

            <?= escapeHtml($error) ?>

        </div>

    <?php endif; ?>

    <section class="form-section">

        <h2>Search Database</h2>

        <form method="POST">

            <input type="hidden"
                   name="action"
                   value="search">

            <label for="search_term">
                Search all database components:
            </label>

            <input
                type="text"
                id="search_term"
                name="search_term"
                placeholder="Enter a name, website, URL, email, etc."
            >

            <button type="submit">
                Search
            </button>

        </form>

    </section>

    <section class="form-section">

        <h2>Insert New Entry</h2>

        <form method="POST">

            <input type="hidden"
                   name="action"
                   value="insert">

            <label for="website_name">
                Website Name:
            </label>

            <input type="text"
                   id="website_name"
                   name="website_name"
                   required>


            <label for="url">
                URL:
            </label>

            <input type="url"
                   id="url"
                   name="url"
                   required>


            <label for="email">
                Email Address:
            </label>

            <input type="email"
                   id="email"
                   name="email"
                   required>


            <label for="username">
                Username:
            </label>

            <input type="text"
                   id="username"
                   name="username"
                   required>


            <label for="password">
                Password:
            </label>

            <input type="password"
                   id="password"
                   name="password"
                   required>


            <label for="comment">
                Comment:
            </label>

            <textarea
                id="comment"
                name="comment"
                rows="4"
                placeholder="Enter an optional comment..."
            ></textarea>


            <button type="submit">
                Insert Entry
            </button>

        </form>

    </section>

    <section class="form-section">

        <h2>Update Existing Entry</h2>

        <form method="POST">

            <input type="hidden"
                   name="action"
                   value="update">


            <label for="field_to_update">
                Component to Update:
            </label>

            <select name="field_to_update"
                    id="field_to_update"
                    required>

                <?php foreach ($availableFields as $field => $label): ?>

                    <option value="<?= escapeHtml($field) ?>">
                        <?= escapeHtml($label) ?>
                    </option>

                <?php endforeach; ?>

            </select>


            <label for="new_value">
                New Value:
            </label>

            <textarea
                name="new_value"
                id="new_value"
                rows="3"
                required
            ></textarea>


            <h3>First Matching Condition</h3>

            <label for="match_field1">
                Match Field:
            </label>

            <select name="match_field1"
                    id="match_field1"
                    required>

                <?php foreach ($availableFields as $field => $label): ?>

                    <option value="<?= escapeHtml($field) ?>">
                        <?= escapeHtml($label) ?>
                    </option>

                <?php endforeach; ?>

            </select>


            <label for="match_value1">
                Match Value:
            </label>

            <input type="text"
                   name="match_value1"
                   id="match_value1"
                   required>


            <h3>Second Matching Condition (Optional)</h3>

            <label for="match_field2">
                Match Field:
            </label>

            <select name="match_field2"
                    id="match_field2">

                <option value="">None</option>

                <?php foreach ($availableFields as $field => $label): ?>

                    <option value="<?= escapeHtml($field) ?>">
                        <?= escapeHtml($label) ?>
                    </option>

                <?php endforeach; ?>

            </select>


            <label for="match_value2">
                Match Value:
            </label>

            <input type="text"
                   name="match_value2"
                   id="match_value2">


            <button type="submit">
                Update Entry
            </button>

        </form>

    </section>

    <section class="form-section">

        <h2>Delete Existing Entry</h2>

        <form method="POST">

            <input type="hidden"
                   name="action"
                   value="delete">


            <label for="delete_field1">
                First Matching Field:
            </label>

            <select name="match_field1"
                    id="delete_field1"
                    required>

                <?php foreach ($availableFields as $field => $label): ?>

                    <option value="<?= escapeHtml($field) ?>">
                        <?= escapeHtml($label) ?>
                    </option>

                <?php endforeach; ?>

            </select>


            <label for="delete_value1">
                Match Value:
            </label>

            <input type="text"
                   name="match_value1"
                   id="delete_value1"
                   required>


            <label for="delete_field2">
                Second Matching Field (Optional):
            </label>

            <select name="match_field2"
                    id="delete_field2">

                <option value="">None</option>

                <?php foreach ($availableFields as $field => $label): ?>

                    <option value="<?= escapeHtml($field) ?>">
                        <?= escapeHtml($label) ?>
                    </option>

                <?php endforeach; ?>

            </select>


            <label for="delete_value2">
                Second Match Value:
            </label>

            <input type="text"
                   name="match_value2"
                   id="delete_value2">


            <button type="submit"
                    class="delete-button">

                Delete Entry

            </button>

        </form>

    </section>

    <?php if ($showResults): ?>

        <section class="results-section">

            <h2>Search Results</h2>

            <div class="table-container">

                <table>

                    <thead>

                        <tr>

                            <th>ID</th>
                            <th>First Name</th>
                            <th>Last Name</th>
                            <th>Website</th>
                            <th>URL</th>
                            <th>Email</th>
                            <th>Username</th>
                            <th>Password</th>
                            <th>Comment</th>
                            <th>Created At</th>

                        </tr>

                    </thead>

                    <tbody>

                        <?php if (count($results) > 0): ?>

                            <?php foreach ($results as $row): ?>

                                <tr>

                                    <td>
                                        <?= escapeHtml($row['password_id']) ?>
                                    </td>

                                    <td>
                                        <?= escapeHtml($row['first_name']) ?>
                                    </td>

                                    <td>
                                        <?= escapeHtml($row['last_name']) ?>
                                    </td>

                                    <td>
                                        <?= escapeHtml($row['website_name']) ?>
                                    </td>

                                    <td>
                                        <?= escapeHtml($row['url']) ?>
                                    </td>

                                    <td>
                                        <?= escapeHtml($row['email']) ?>
                                    </td>

                                    <td>
                                        <?= escapeHtml($row['username']) ?>
                                    </td>

                                    <td>
                                        <?= escapeHtml($row['password']) ?>
                                    </td>

                                    <td>
                                        <?= escapeHtml($row['comment']) ?>
                                    </td>

                                    <td>
                                        <?= escapeHtml($row['created_at']) ?>
                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        <?php else: ?>

                            <tr>

                                <td colspan="10">

                                    <?php if ($error !== ''): ?>

                                        Search failed:
                                        <?= escapeHtml($error) ?>

                                    <?php else: ?>

                                        No matching records found.

                                    <?php endif; ?>

                                </td>

                            </tr>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </section>

    <?php endif; ?>


    <footer>

        <p>Principles of Databases - Assignment 4</p>

    </footer>

</main>

</body>

</html>
