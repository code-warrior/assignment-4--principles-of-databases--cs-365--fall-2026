<?php
require_once 'config.php';

// Operational Model 1: Unified Decrypted Search Vector
function search_vault($query){
    global $pdo;
    $sql = "SELECT s.name, s.url, a.email, a.username,
                   CONVERT(AES_DECRYPT(a.encrypted_password, 'course_key') USING utf8mb4) AS decrypted_password,
                   a.comment
            FROM accounts a
            JOIN sites s ON a.site_id = s.id
            WHERE s.name LIKE ? OR s.url LIKE ? OR a.username LIKE ? OR a.email LIKE ?";
    $stmt = $pdo->prepare($sql);

    // Binds the same search string to each of the 4 positional question marks
    $searchParam = "%$query%";
    $stmt->execute([$searchParam, $searchParam, $searchParam, $searchParam]);

    return $stmt->fetchAll();
}

// Operational Model 2: Safe Account Entry Insertion
function insert_account($name, $url, $email, $username, $password, $comment){
    global $pdo;
    $pdo->beginTransaction();
    try{
        $stmt = $pdo->prepare("INSERT INTO sites (name, url) VALUES (?, ?) ON DUPLICATE KEY UPDATE url = ?");
        $stmt->execute([$name, $url, $url]);
        $siteId = $pdo->lastInsertId() ?: $pdo->query("SELECT id FROM sites WHERE name = " . $pdo->quote($name))->fetchColumn();

        $stmt = $pdo->prepare("INSERT INTO site_account (site_id, email, username, encrypted_password, comment) VALUES (?, ?, ?, AES_ENCRYPT(?, 'course_key'), ?)");
        $stmt->execute([$siteId, $email, $username, $password, $comment]);

        $pdo->commit();
        return true;
    }catch (Exception $e){
        $pdo->rollBack();
        return false;
    }
}

// Operational Model 3: Pattern Matched Record Updation
function update_url_by_name($name, $new_url){
    global $pdo;
    $stmt = $pdo->prepare("UPDATE sites SET url = ? WHERE name = ?");
    return $stmt->execute([$new_url, $name]);
}

// Operational Model 4: Pattern Matched Relational Deletion
function delete_account_by_pattern($pattern){
    global $pdo;
    // Deletes accounts matching username pattern
    $stmt = $pdo->prepare("DELETE FROM site_account WHERE username LIKE ? OR email LIKE ?");
    return $stmt->execute(["%$pattern%", "%$pattern%"]);
}
