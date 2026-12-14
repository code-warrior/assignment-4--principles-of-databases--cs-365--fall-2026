<?php

// Enable strict error reporting for debugging
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once 'includes/helpers.php';

$search_results = null;
$message = '';
$search_query = $_POST['search_query'] ?? '';

// Handle Form Form Submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST'){
    if (isset($_POST['action_search'])) {
        $search_results = search_vault($search_query);
    }
    elseif (isset($_POST['action_insert'])){
        $success = insert_account(
            $_POST['site_name'],
            $_POST['site_url'],
            $_POST['email'],
            $_POST['username'],
            $_POST['password'],
            $_POST['comment']
        );
        $message = $success ? "Record inserted successfully!" : "Error inserting record.";
    }
    elseif (isset($_POST['action_update'])){
        $success = update_url_by_name($_POST['update_name'], $_POST['update_url']);
        $message = $success ? "URL updated successfully!" : "Error updating record.";
    }
    elseif (isset($_POST['action_delete'])){
        $success = delete_account_by_pattern($_POST['delete_pattern']);
        $message = $success ? "Matching accounts deleted successfully!" : "Error deleting records.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Secure Password Manager</title>

        <link rel="stylesheet" href="css/style.css">
    </head>
    <body>

        <h1>Password Manager Dashboard</h1>

        <?php if(!empty($message)): ?>
            <div class="alert"><?= htmlspecialchars($message) ?></div>
        <?php endif; ?>

        <!-- #1. Search Operational Module View -->
        <div class="section-box">
            <h3>Search Manager Registry</h3>
            <form method="POST" action="index.php">
                <input type="text" name="search_query" value="<?= htmlspecialchars($search_query) ?>" placeholder="Search by site name, email, or username...">

                <button type="submit" name="action_search">
                    Search Records
                </button>
            </form>

            <?php if($search_results !== null): ?>
                <button class="clear-btn" onclick="window.location.href='index.php'">Clear Results</button>
                <?php if(!empty($search_results)): ?>
                    <table>
                        <tr>
                            <th>Site Name</th>
                            <th>URL</th>
                            <th>Email Address</th>
                            <th>Username</th>
                            <th>Decrypted Password</th>
                            <th>Comment</th>
                        </tr>
                        <?php foreach($search_results as $row): ?>
                            <tr>
                                <td><?= htmlspecialchars($row['name']) ?></td>
                                <td><?= htmlspecialchars($row['url']) ?></td>
                                <td><?= htmlspecialchars($row['email']) ?></td>
                                <td><?= htmlspecialchars($row['username']) ?></td>
                                <td><?= htmlspecialchars($row['decrypted_password']) ?></td>
                                <td><?= htmlspecialchars($row['comment']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </table>
                <?php else: ?>
                    <table>
                        <tr><td style="color: #ef4444; font-weight: bold;">No matching operational records found.</td></tr>
                    </table>
                <?php endif; ?>
            <?php endif; ?>
        </div>

        <!-- #2. Insert New Entries Module View -->
        <div class="section-box">
            <h3>Insert New Entry</h3>

            <form method="POST" action="index.php">
                <input type="text" name="site_name" placeholder="Site/App Name (e.g. GitHub)" required>
                <input type="url" name="site_url" placeholder="Application URL (https://...)" required>
                <input type="email" name="email" placeholder="Email Address" required>
                <input type="text" name="username" placeholder="Username" required>
                <input type="password" name="password" placeholder="Password value" required>

                <textarea name="comment" placeholder="Add custom comment logs..." rows="3"></textarea>

                <button type="submit" name="action_insert">
                    Commit Entry to Manager
                </button>
            </form>
        </div>

        <!-- #3. Update Operational URL Module View -->
        <div class="section-box">
            <h3>Update Site URL Configuration</h3>

            <form method="POST" action="index.php">
                <input type="text" name="update_name" placeholder="Target Site Name Match" required>
                <input type="url" name="update_url" placeholder="New Target URL Address" required>

                <button type="submit" name="action_update">
                    Apply URL Modification
                </button>
            </form>
        </div>

        <!-- #4. Delete Entry Module View -->
        <div class="section-box">
            <h3>Delete Records from Manager</h3>

            <form method="POST" action="index.php">
                <input type="text" name="delete_pattern" placeholder="Target Pattern Match (Username/Email)" required>

                <button type="submit" name="action_delete" style="background-color: #dc2626;">
                    Remove Matching Elements
                </button>
            </form>
        </div>

    </body>
</html>
