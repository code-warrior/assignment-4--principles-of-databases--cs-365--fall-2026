<?php
require_once 'includes/config.php';
require_once 'includes/helpers.php';

$action = $_POST['action'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Student Passwords</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body>
  <header>
    <h1>Student Passwords</h1>
    <form method="get" action="index.php">
      <button type="submit" id="clear-results">Clear Results</button>
    </form>
  </header>

  <main>
    <section id="results">
      <h2>Results</h2>
<?php
try {
    switch ($action) {
        case 'search':
            searchAll(trim($_POST['term'] ?? ''));
            break;
        case 'insert':
            insertEntry(array_map('trim', [
                'website_name' => $_POST['website_name'] ?? '',
                'url'          => $_POST['url'] ?? '',
                'email'        => $_POST['email'] ?? '',
                'username'     => $_POST['username'] ?? '',
                'password'     => $_POST['password'] ?? '',
                'comment'      => $_POST['comment'] ?? '',
            ]));
            break;
        case 'update':
            updateEntries(
                $_POST['set_column'] ?? '',
                trim($_POST['new_value'] ?? ''),
                $_POST['match_column'] ?? '',
                trim($_POST['pattern'] ?? '')
            );
            break;
        case 'delete':
            deleteEntries($_POST['match_column'] ?? '', trim($_POST['pattern'] ?? ''));
            break;
    }
} catch (PDOException $exception) {
    showMessage('Database error: ' . $exception->getMessage(), 'error');
}
?>
    </section>

    <section>
      <h2>Search</h2>
      <form method="post" action="index.php">
        <input type="hidden" name="action" value="search">
        <label for="term">Search term (leave blank to show everything)</label>
        <input type="text" id="term" name="term">
        <button type="submit">Search</button>
      </form>
    </section>

    <section>
      <h2>Insert</h2>
      <form method="post" action="index.php">
        <input type="hidden" name="action" value="insert">
        <label for="website_name">Site/App name</label>
        <input type="text" id="website_name" name="website_name" required>
        <label for="url">URL</label>
        <input type="url" id="url" name="url" required>
        <label for="email">Email address</label>
        <input type="email" id="email" name="email" required>
        <label for="username">Username</label>
        <input type="text" id="username" name="username" required>
        <label for="password">Password</label>
        <input type="text" id="password" name="password" required>
        <label for="comment">Comment</label>
        <textarea id="comment" name="comment" rows="4"></textarea>
        <button type="submit">Insert</button>
      </form>
    </section>

    <section>
      <h2>Update</h2>
      <form method="post" action="index.php">
        <input type="hidden" name="action" value="update">
        <label for="set_column">Change</label>
        <select id="set_column" name="set_column">
          <?php columnOptions(); ?>
        </select>
        <label for="new_value">To</label>
        <input type="text" id="new_value" name="new_value" required>
        <label for="update_match_column">Where</label>
        <select id="update_match_column" name="match_column">
          <?php columnOptions(); ?>
        </select>
        <label for="update_pattern">Matches</label>
        <input type="text" id="update_pattern" name="pattern" required>
        <button type="submit">Update</button>
      </form>
    </section>

    <section>
      <h2>Delete</h2>
      <form method="post" action="index.php">
        <input type="hidden" name="action" value="delete">
        <label for="delete_match_column">Delete entries where</label>
        <select id="delete_match_column" name="match_column">
          <?php columnOptions(); ?>
        </select>
        <label for="delete_pattern">Matches</label>
        <input type="text" id="delete_pattern" name="pattern" required>
        <button type="submit">Delete</button>
      </form>
    </section>
  </main>
</body>
</html>
