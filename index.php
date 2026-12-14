<?php

require_once 'includes/helpers.php';

$connection = connectDB();
$results = null;
$message = "";

// Handles the insertion of a new account
if (isset ($_POST['insert'])) {
    $success = insertEntry(
        $connection,
        $_POST['websiteName'],
        $_POST['websiteURL'],
        $_POST['email'],
        $_POST['username'],
        $_POST['password'],
        $_POST['comment']
    );

    if ($success) {
        $message = "Account successfully added!";
    } else {
        $message = "Failed to add account.";
    }
}

// Handles updating account information
$updateMessage = "";

if (isset($_POST['update'])) {
    try {
        $updated = updateEntry(
            $connection,
            $_POST['matchField'],
            $_POST['matchValue'],
            $_POST['updateField'],
            $_POST['newValue']
        );

        if ($updated > 0) {
            $updateMessage = "Account successfully updated!";
        } else {
            $updateMessage = "No matching accounts changed.";
        }
    } catch (Exception $e) {
        $updateMessage = "Failed to update account.";
    }
}

// Handles deleting account information
$deleteMessage = "";

if (isset($_POST['delete'])) {
    try {
        $deleted = deleteEntry(
            $connection,
            $_POST['deleteField'],
            $_POST['deleteValue'],
            $_POST['secondField'] ?? "",
            $_POST['secondValue'] ?? ""
        );

        if ($deleted > 0) {
            $deleteMessage = "Account successfully deleted!";
        } else {
            $deleteMessage = "No matching accounts found.";
        }
    } catch (Exception $e) {
        $deleteMessage = "Failed to delete account.";
    }
}

// Searches for matching entries
if (isset($_GET['search'])) {
    $results = searchEntries($connection, $_GET['search']);
}
?>

<!DOCTYPE html>
<htlm lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Password Manager</title>
    <link rel="stylesheet" href="css/style.css">
</head>

<body>

    <header>
        <h1>Password Manager</h1>
        <p>Manage all your login information in one place!</p>
    </header>

    <main>
        <section>
            <h2>Search your accounts</h2>

            <form method="GET">
                <input type="text" name="search" placeholder="Enter a search term..." required>

                <button type="submit">Search</button>
                
                <a href="index.php" class="clear-button">
                    Clear Results
                </a>

            </form>
        </section>

        <?php if ($results !== null): ?>
            <section>
                <h2>Search Results</h2>

                <table>
                    <tr>
                        <th>Website</th>
                        <th>URL</th>
                        <th>Email</th>
                        <th>Username</th>
                        <th>Password</th>
                        <th>Comment</th>
                        <th>Timestamp</th>
                    </tr>

                    <?php if ($results->num_rows > 0): ?>
                        <?php while ($row = $results->fetch_assoc()): ?>
                            <tr>
                                <?php foreach ($row as $value): ?>
                                    <td><?= htmlspecialchars($value ?? '') ?></td>
                                <?php endforeach; ?>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7">No matching entries found.</td>
                        </tr>
                    <?php endif; ?>
                </table>
            </section>
        <?php endif; ?>

        <section>
            <h2>Add New Account</h2>

            <?php if ($message !== ""): ?>
                <p><?= htmlspecialchars($message) ?></p>
            <?php endif; ?>

            <form method="POST">
                <label>Website / App Name</label>
                <input type="text" name="websiteName" required>

                <label>Website URL</label>
                <input type="url" name="websiteURL" required>

                <label>Email</label>
                <input type="email" name="email" required>

                <label>Username</label>
                <input type="text" name="username" required>

                <label>Password</label>
                <input type="password" name="password" required>

                <label>Comment</label>
                <textarea name="comment" rows="4"></textarea>

                <button type="submit" name="insert">
                    Add Account
                </button>
            </form>
        </section>

        <section>
            <h2>Update Account</h2>
            
            <?php if ($updateMessage !== ""): ?>
                <p><?= htmlspecialchars($updateMessage) ?></p>
            <?php endif; ?>
            
            <form method="POST" onsubmit="return confirm('Update all matching accountts? Shared website or email information may also change.');">
                <label>Find account by</label>
                <select name="matchField">
                    <option value="websiteName">Website Name</option>
                    <option value="websiteURL">Website URL</option>
                    <option value="email">Email</option>
                    <option value="username">Username</option>
                    <option value="password">Password</option>
                    <option value="comment">Comment</option>
                    <option value="timestamp">Timestamp</option>
                </select>
                
                <label>Matching value</label>
                <input type="text" name="matchValue" required>
                
                <label>Field to update</label>
                <select name="updateField">
                    <option value="websiteName">Website Name</option>
                    <option value="websiteURL">Website URL</option>
                    <option value="email">Email</option>
                    <option value="username">Username</option>
                    <option value="password">Password</option>
                    <option value="comment">Comment</option>
                    <option value="timestamp">Timestamp</option>
                </select>
                
                <label>New value</label>
                <input type="text" name="newValue" required>
                
                <button type="submit" name="update">
                    Update Account
                </button>
            </form>
        </section>

        <section>
            <h2>Delete Account</h2>
            
            <?php if ($deleteMessage !== ""): ?>
                <p><?= htmlspecialchars($deleteMessage) ?></p>
            <?php endif; ?>
            
            <form method="POST" onsubmit="return confirm('Delete all matching accounts?');">
                
                <label>Find account by</label>
                <select name="deleteField">
                    <option value="websiteName">Website Name</option>
                    <option value="websiteURL">Website URL</option>
                    <option value="email">Email</option>
                    <option value="username">Username</option>
                    <option value="password">Password</option>
                    <option value="comment">Comment</option>
                    <option value="timestamp">Timestamp</option>
                </select>
                
                <label>Matching value</label>
                <input type="text" name="deleteValue" required>
                
                <label>Additional matching field (optional)</label>
                <select name="secondField">
                    <option value="">None</option>
                    <option value="websiteName">Website Name</option>
                    <option value="websiteURL">Website URL</option>
                    <option value="email">Email</option>
                    <option value="username">Username</option>
                    <option value="password">Password</option>
                    <option value="comment">Comment</option>
                    <option value="timestamp">Timestamp</option>
                </select>
                
                <label>Additional matching value</label>
                <input type="text" name="secondValue" placeholder="Optional">

                <button type="submit" name="delete">
                    Delete Account
                </button>
            </form>
        </section>
    </main>
</body>
</html>