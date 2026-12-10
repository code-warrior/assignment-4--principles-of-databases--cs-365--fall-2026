
<?php

// Assignment 4
// Principles of Databases - CS 365
// Fall 2026

// Start a session for form security and operation messages.
session_start();

// Prevent caching of pages containing sample passwords.
header('Cache-Control: no-store');

// Load the database configuration and helper functions.
require_once 'includes/config.php';
require_once 'includes/helpers.php';

// ============================================================
// APPLICATION CONFIGURATION
// ============================================================

// Define the available search and management targets.
$targets = [
    'combined' => 'Combined Account Information',
    'websites' => 'Websites',
    'users' => 'Users',
    'accounts' => 'Accounts'
];

// Define readable labels for database fields.
$field_labels = [
    'account_id' => 'Account ID',
    'website_id' => 'Website ID',
    'website_name' => 'Website / App Name',
    'url' => 'URL',
    'user_id' => 'User ID',
    'first_name' => 'First Name',
    'last_name' => 'Last Name',
    'email' => 'Email Address',
    'username' => 'Username',
    'password' => 'Password',
    'comment' => 'Comment',
    'created_at' => 'Created At'
];

// Initialize the application results.
$results = [];
$result_columns = [];
$message = '';
$message_type = '';
$show_results = false;

// Generate a security token for HTML forms.
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// ============================================================
// HTML AND FORM HELPER FUNCTIONS
// ============================================================

// Escape output before displaying it in HTML.
function escapeHtml($value)
{
    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}

// Retrieve a submitted form value safely.
function postValue($field, $default = '')
{
    $value = $_POST[$field] ?? $default;

    if (!is_string($value)) {
        throw new InvalidArgumentException(
            'Invalid form value.'
        );
    }

    return $value;
}

// Return the fields available for the selected target.
function targetFields($target)
{
    if ($target === 'combined') {
        return getFields();
    }

    return getTableFields($target);
}

// Build matching criteria from the submitted form.
// The second matching condition is optional.
function readCriteria($target)
{
    $fields = targetFields($target);
    $criteria = [];

    $field1 = postValue('match_field');
    $value1 = postValue('match_value');

    $field2 = postValue('match_field2');
    $value2 = postValue('match_value2');

    if ($field1 !== '' && trim($value1) !== '') {
        if (!array_key_exists($field1, $fields)) {
            throw new InvalidArgumentException(
                'Invalid matching field.'
            );
        }

        $criteria[$field1] = $value1;
    }

    if ($field2 !== '' && trim($value2) !== '') {
        if (!array_key_exists($field2, $fields)) {
            throw new InvalidArgumentException(
                'Invalid second matching field.'
            );
        }

        if (array_key_exists($field2, $criteria)) {
            throw new InvalidArgumentException(
                'Select two different matching fields.'
            );
        }

        $criteria[$field2] = $value2;
    }

    return $criteria;
}

// Display the form security token.
function renderToken()
{
    echo '<input type="hidden" name="csrf_token" value="'
        . escapeHtml($_SESSION['csrf_token'])
        . '">';
}

// Display the available database targets.
function renderTargets($targets)
{
    foreach ($targets as $value => $label) {
        echo '<option value="' . escapeHtml($value) . '">'
            . escapeHtml($label)
            . '</option>';
    }
}

// Display the available database fields.
function renderFields($field_labels, $optional = false)
{
    if ($optional) {
        echo '<option value="">None</option>';
    }

    foreach ($field_labels as $value => $label) {
        echo '<option value="' . escapeHtml($value) . '">'
            . escapeHtml($label)
            . '</option>';
    }
}

// Display the matching fields used by the forms.
function renderCriteria($field_labels, $required = false)
{
    ?>
    <label>
        Matching Field
        <select name="match_field">
            <?php renderFields($field_labels); ?>
        </select>
    </label>

    <label>
        Matching Value
        <input
            type="text"
            name="match_value"
            <?php echo $required ? 'required' : ''; ?>
        >
    </label>

    <label>
        Second Matching Field (Optional)
        <select name="match_field2">
            <?php renderFields($field_labels, true); ?>
        </select>
    </label>

    <label>
        Second Matching Value (Optional)
        <input type="text" name="match_value2">
    </label>
    <?php
}

// Display exact and partial matching options.
function renderMatchTypes($default = 'exact')
{
    ?>
    <label>
        Match Type
        <select name="match_type">
            <option
                value="exact"
                <?php echo $default === 'exact'
                    ? 'selected' : ''; ?>
            >
                Exact Match
            </option>
            <option
                value="contains"
                <?php echo $default === 'contains'
                    ? 'selected' : ''; ?>
            >
                Contains / Partial Match
            </option>
        </select>
    </label>
    <?php
}

// ============================================================
// PROCESS SUBMITTED HTML FORMS
// ============================================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = '';

    try {
        // Verify the form security token.
        if (!hash_equals(
            $_SESSION['csrf_token'],
            postValue('csrf_token')
        )) {
            throw new InvalidArgumentException(
                'Invalid form submission. Refresh the page.'
            );
        }

        $action = postValue('action');

        switch ($action) {
            // ------------------------------------------------
            // SEARCH OPERATION
            // ------------------------------------------------
            case 'search':
                $show_results = true;

                $target = postValue('target', 'combined');
                $match_type = postValue(
                    'match_type',
                    'contains'
                );

                $result_columns = array_keys(
                    targetFields($target)
                );

                $criteria = readCriteria($target);

                if ($target === 'combined') {
                    $results = searchAccounts(
                        $pdo,
                        $criteria,
                        $encryption_key,
                        $match_type
                    );
                } else {
                    $results = searchTable(
                        $pdo,
                        $target,
                        $criteria,
                        $encryption_key,
                        $match_type
                    );
                }

                if (count($results) === 0) {
                    $message = 'No matching records found.';
                    $message_type = 'notice';
                } else {
                    $message = count($results)
                        . ' record(s) found.';

                    $message_type = 'success';
                }

                break;

            // ------------------------------------------------
            // INSERT OPERATION
            // ------------------------------------------------
            case 'insert':
                $data = [
                    'website_name' => trim(
                        postValue('website_name')
                    ),
                    'url' => trim(postValue('url')),
                    'first_name' => trim(
                        postValue('first_name')
                    ),
                    'last_name' => trim(
                        postValue('last_name')
                    ),
                    'email' => trim(postValue('email')),
                    'username' => trim(
                        postValue('username')
                    ),
                    'password' => postValue('password'),
                    'comment' => postValue('comment')
                ];

                $account_id = insertAccount(
                    $pdo,
                    $data,
                    $encryption_key
                );

                $message = 'Record inserted successfully. '
                    . 'Account ID: ' . $account_id;

                $message_type = 'success';

                break;

            // ------------------------------------------------
            // UPDATE OPERATION
            // ------------------------------------------------
            case 'update':
                $target = postValue('target', 'combined');
                $criteria = readCriteria($target);
                $field = postValue('update_field');
                $new_value = postValue('new_value');
                $match_type = postValue(
                    'match_type',
                    'exact'
                );

                if (empty($criteria)) {
                    throw new InvalidArgumentException(
                        'Enter at least one matching condition.'
                    );
                }

                if (postValue('confirm_update') !== 'yes') {
                    throw new InvalidArgumentException(
                        'Confirm the update before continuing.'
                    );
                }

                if ($target === 'combined') {
                    $affected = updateAccounts(
                        $pdo,
                        $criteria,
                        $field,
                        $new_value,
                        $encryption_key,
                        $match_type
                    );
                } else {
                    $affected = updateTable(
                        $pdo,
                        $target,
                        $criteria,
                        $field,
                        $new_value,
                        $encryption_key,
                        $match_type
                    );
                }

                if ($affected === 0) {
                    $message = 'No records were changed. '
                        . 'Check the matching conditions '
                        . 'and the new value.';

                    $message_type = 'notice';
                } else {
                    $message = $affected
                        . ' record(s) updated successfully.';

                    $message_type = 'success';
                }

                break;

            // ------------------------------------------------
            // DELETE OPERATION
            // ------------------------------------------------
            case 'delete':
                $target = postValue('target', 'combined');
                $criteria = readCriteria($target);
                $match_type = postValue(
                    'match_type',
                    'exact'
                );

                if (empty($criteria)) {
                    throw new InvalidArgumentException(
                        'Enter at least one matching condition.'
                    );
                }

                if (postValue('confirm_delete') !== 'yes') {
                    throw new InvalidArgumentException(
                        'Confirm the deletion before continuing.'
                    );
                }

                if ($target === 'combined') {
                    $affected = deleteAccounts(
                        $pdo,
                        $criteria,
                        $encryption_key,
                        $match_type
                    );
                } else {
                    $affected = deleteTable(
                        $pdo,
                        $target,
                        $criteria,
                        $encryption_key,
                        $match_type
                    );
                }

                if ($affected === 0) {
                    $message = 'No matching records were deleted.';
                    $message_type = 'notice';
                } else {
                    $message = $affected
                        . ' record(s) deleted successfully.';

                    $message_type = 'success';
                }

                break;

            default:
                throw new InvalidArgumentException(
                    'Invalid database operation.'
                );
        }
    } catch (InvalidArgumentException $e) {
        // Display input validation errors.
        $message = $e->getMessage();
        $message_type = 'error';

        if ($action === 'search') {
            $show_results = true;
        }
    } catch (PDOException $e) {
        // Handle database errors without exposing credentials.
        $error_code = $e->errorInfo[1] ?? 0;

        switch ((int) $error_code) {
            case 1062:
                $message = 'A record with the same unique '
                    . 'value already exists.';
                break;

            case 1451:
                $message = 'This record cannot be deleted '
                    . 'because other records reference it.';
                break;

            case 1452:
                $message = 'The selected related record '
                    . 'does not exist.';
                break;

            case 1406:
                $message = 'One or more entered values '
                    . 'are too long.';
                break;

            default:
                $message = 'The database operation failed. '
                    . 'Check the entered values.';
                break;
        }

        $message_type = 'error';

        if ($action === 'search') {
            $show_results = true;
        }
    } catch (Throwable $e) {
        // Handle unexpected application errors.
        $message = 'An unexpected application error occurred.';
        $message_type = 'error';

        if ($action === 'search') {
            $show_results = true;
        }
    }
}

// Redirect after modifying records to prevent accidental
// repetition of an operation when refreshing the page.
if (
    $_SERVER['REQUEST_METHOD'] === 'POST'
    && in_array(
        $action,
        ['insert', 'update', 'delete'],
        true
    )
) {
    $_SESSION['operation_message'] = $message;
    $_SESSION['operation_type'] = $message_type;

    header('Location: index.php');
    exit;
}

// Retrieve a saved operation message after redirection.
if (isset($_SESSION['operation_message'])) {
    $message = $_SESSION['operation_message'];
    $message_type = $_SESSION['operation_type'];

    unset(
        $_SESSION['operation_message'],
        $_SESSION['operation_type']
    );
}

// Clear saved messages when the Clear Results button is used.
if (isset($_GET['clear'])) {
    $results = [];
    $result_columns = [];
    $message = '';
    $message_type = '';
    $show_results = false;
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >
    <title>Student Passwords Database</title>

    <!-- Load the stylesheet using a relative path. -->
    <link rel="stylesheet" href="css/style.css">
</head>

<body>

    <!-- Application header. -->
    <header class="page-header">
        <h1>Student Passwords Database</h1>

        <p>
            CS 365 — Principles of Databases |
            Assignment 4 | Fall 2026
        </p>
    </header>

    <main class="container">

        <!-- Application introduction and Clear Results button. -->
        <section class="toolbar">
            <div>
                <h2>Database Management</h2>

                <p>
                    Search, insert, update and delete
                    website and account information.
                </p>
            </div>

            <form method="get" action="index.php">
                <button
                    type="submit"
                    name="clear"
                    value="1"
                    class="button clear-button"
                >
                    Clear Results
                </button>
            </form>
        </section>

        <p class="demo-notice">
            Academic demonstration only.
            Use sample credentials, not real passwords.
        </p>

        <!-- Display operation messages. -->
        <?php if ($message !== ''): ?>
            <div
                class="message <?php
                    echo escapeHtml($message_type);
                ?>"
                role="status"
            >
                <?php echo escapeHtml($message); ?>
            </div>
        <?php endif; ?>

        <div class="form-grid">

            <!-- ============================================
                 SEARCH FORM
                 ============================================ -->
            <section class="form-card">
                <h2>Search Records</h2>

                <p>
                    Search any database component.
                    Leave matching values empty to view
                    all records in the selected target.
                </p>

                <form method="post" action="index.php">

                    <?php renderToken(); ?>

                    <input
                        type="hidden"
                        name="action"
                        value="search"
                    >

                    <label>
                        Search Target
                        <select name="target">
                            <?php renderTargets($targets); ?>
                        </select>
                    </label>

                    <?php renderCriteria($field_labels); ?>

                    <?php renderMatchTypes('contains'); ?>

                    <button
                        type="submit"
                        class="button search-button"
                    >
                        Search
                    </button>

                </form>
            </section>

            <!-- ============================================
                 INSERT FORM
                 ============================================ -->
            <section class="form-card">
                <h2>Insert Record</h2>

                <p>
                    Add a new account and its related
                    website and user information.
                </p>

                <form method="post" action="index.php">

                    <?php renderToken(); ?>

                    <input
                        type="hidden"
                        name="action"
                        value="insert"
                    >

                    <label>
                        Website / App Name
                        <input
                            type="text"
                            name="website_name"
                            maxlength="100"
                            required
                        >
                    </label>

                    <label>
                        Website URL
                        <input
                            type="url"
                            name="url"
                            maxlength="255"
                            placeholder="https://example.com"
                            required
                        >
                    </label>

                    <label>
                        First Name (Optional)
                        <input
                            type="text"
                            name="first_name"
                            maxlength="50"
                        >
                    </label>

                    <label>
                        Last Name (Optional)
                        <input
                            type="text"
                            name="last_name"
                            maxlength="50"
                        >
                    </label>

                    <label>
                        Email Address
                        <input
                            type="email"
                            name="email"
                            maxlength="255"
                            required
                        >
                    </label>

                    <label>
                        Username
                        <input
                            type="text"
                            name="username"
                            maxlength="100"
                            autocomplete="off"
                            required
                        >
                    </label>

                    <label>
                        Password
                        <input
                            type="password"
                            name="password"
                            maxlength="511"
                            autocomplete="new-password"
                            required
                        >
                    </label>

                    <!-- Use textarea as required by the README. -->
                    <label>
                        Comment
                        <textarea
                            name="comment"
                            rows="4"
                        ></textarea>
                    </label>

                    <button
                        type="submit"
                        class="button insert-button"
                    >
                        Insert
                    </button>

                </form>
            </section>

            <!-- ============================================
                 UPDATE FORM
                 ============================================ -->
            <section class="form-card">
                <h2>Update Records</h2>

                <p>
                    Change a database field using one or
                    more matching conditions.
                </p>

                <form method="post" action="index.php">

                    <?php renderToken(); ?>

                    <input
                        type="hidden"
                        name="action"
                        value="update"
                    >

                    <label>
                        Update Target
                        <select name="target">
                            <?php renderTargets($targets); ?>
                        </select>
                    </label>

                    <?php renderCriteria(
                        $field_labels,
                        true
                    ); ?>

                    <?php renderMatchTypes('exact'); ?>

                    <label>
                        Field to Update
                        <select name="update_field">
                            <?php renderFields($field_labels); ?>
                        </select>
                    </label>

                    <label>
                        New Value
                        <textarea
                            name="new_value"
                            rows="3"
                        ></textarea>
                    </label>

                    <p class="form-note">
                        Updating shared website or user
                        information may affect multiple
                        associated accounts.
                    </p>

                    <label class="confirmation">
                        <input
                            type="checkbox"
                            name="confirm_update"
                            value="yes"
                            required
                        >
                        I confirm the update of all
                        matching records.
                    </label>

                    <button
                        type="submit"
                        class="button update-button"
                    >
                        Update
                    </button>

                </form>
            </section>

            <!-- ============================================
                 DELETE FORM
                 ============================================ -->
            <section class="form-card">
                <h2>Delete Records</h2>

                <p>
                    Remove records using one or more
                    matching conditions.
                </p>

                <form method="post" action="index.php">

                    <?php renderToken(); ?>

                    <input
                        type="hidden"
                        name="action"
                        value="delete"
                    >

                    <label>
                        Delete Target
                        <select name="target">
                            <?php renderTargets($targets); ?>
                        </select>
                    </label>

                    <?php renderCriteria(
                        $field_labels,
                        true
                    ); ?>

                    <?php renderMatchTypes('exact'); ?>

                    <p class="form-note">
                        Combined deletion removes accounts
                        only. Referenced websites and users
                        cannot be deleted until their
                        associated accounts are removed.
                    </p>

                    <label class="confirmation">
                        <input
                            type="checkbox"
                            name="confirm_delete"
                            value="yes"
                            required
                        >
                        I confirm the deletion of all
                        matching records.
                    </label>

                    <button
                        type="submit"
                        class="button delete-button"
                    >
                        Delete
                    </button>

                </form>
            </section>

        </div>

        <!-- ================================================
             SEARCH RESULTS
             ================================================ -->

        <?php if ($show_results): ?>

            <section class="results-section" id="results">

                <h2>Search Results</h2>

                <div class="table-wrapper">

                    <table class="results-table">

                        <thead>
                            <tr>
                                <?php if (
                                    empty($result_columns)
                                ): ?>
                                    <th scope="col">Result</th>
                                <?php else: ?>

                                    <?php foreach (
                                        $result_columns as $column
                                    ): ?>
                                        <th scope="col">
                                            <?php
                                            echo escapeHtml(
                                                $field_labels[$column]
                                                ?? $column
                                            );
                                            ?>
                                        </th>
                                    <?php endforeach; ?>

                                <?php endif; ?>
                            </tr>
                        </thead>

                        <tbody>

                            <?php if (empty($results)): ?>

                                <!-- Display failed or empty
                                     searches in an HTML table. -->
                                <tr>
                                    <td colspan="<?php
                                        echo max(
                                            1,
                                            count($result_columns)
                                        );
                                    ?>">
                                        <?php
                                        echo escapeHtml(
                                            $message !== ''
                                                ? $message
                                                : 'No records found.'
                                        );
                                        ?>
                                    </td>
                                </tr>

                            <?php else: ?>

                                <?php foreach (
                                    $results as $record
                                ): ?>
                                    <tr>
                                        <?php foreach (
                                            $result_columns as $column
                                        ): ?>
                                            <td>
                                                <?php
                                                echo escapeHtml(
                                                    $record[$column]
                                                    ?? ''
                                                );
                                                ?>
                                            </td>
                                        <?php endforeach; ?>
                                    </tr>
                                <?php endforeach; ?>

                            <?php endif; ?>

                        </tbody>

                    </table>

                </div>

            </section>

        <?php endif; ?>

    </main>

    <!-- Application footer. -->
    <footer class="page-footer">
        <p>
            Principles of Databases — CS 365 |
            Assignment 4 | Fall 2026
        </p>
    </footer>

    <script>
        // Define the valid fields for each database target.
        const targetFields = {
            combined: [
                'account_id',
                'website_id',
                'website_name',
                'url',
                'user_id',
                'first_name',
                'last_name',
                'email',
                'username',
                'password',
                'comment',
                'created_at'
            ],
            websites: [
                'website_id',
                'website_name',
                'url'
            ],
            users: [
                'user_id',
                'first_name',
                'last_name',
                'email'
            ],
            accounts: [
                'account_id',
                'website_id',
                'user_id',
                'username',
                'password',
                'comment',
                'created_at'
            ]
        };

        // Update the field choices when a target is selected.
        document.querySelectorAll(
            'select[name="target"]'
        ).forEach(function (target) {
            const form = target.closest('form');

            function refreshFields() {
                const allowed = targetFields[target.value];

                form.querySelectorAll(
                    'select[name="match_field"], '
                    + 'select[name="match_field2"], '
                    + 'select[name="update_field"]'
                ).forEach(function (select) {
                    Array.from(select.options).forEach(
                        function (option) {
                            const valid =
                                option.value === ''
                                || allowed.includes(option.value);

                            option.hidden = !valid;
                            option.disabled = !valid;
                        }
                    );

                    // Select the first valid option if necessary.
                    if (
                        select.selectedIndex === -1
                        || select.options[
                            select.selectedIndex
                        ].disabled
                    ) {
                        const first = Array.from(
                            select.options
                        ).find(function (option) {
                            return !option.disabled;
                        });

                        if (first) {
                            select.value = first.value;
                        }
                    }
                });
            }

            target.addEventListener(
                'change',
                refreshFields
            );

            refreshFields();
        });
    </script>

</body>
</html>
