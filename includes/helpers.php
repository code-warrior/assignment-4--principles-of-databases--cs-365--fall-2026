<?php

require_once 'config.php';

// Establishes a connection to the database
function connectDB() {
    $connection = new mysqli(DB_HOST, DB_USER, DB_PASSWORD, DB_NAME);

    $connection->set_charset('utf8mb4');

    // Sets up the AES encryption mode and key
    $connection->query("SET block_encryption_mode = 'aes-256-cbc'");
    $connection->query("SET @key_str = UNHEX(SHA2('123Blue321', 512))");

    return $connection;
}

// Searches the database for matching entries
function searchEntries($connection, $searchTerm) {
    $pattern = '%' . $searchTerm . '%';

    $sql = "SELECT websiteName, websiteURL, email, username, CAST(AES_DECRYPT(password, @key_str, initVector) AS CHAR) AS password, comment, timestamp
            FROM logsInto JOIN website USING (websiteID) JOIN user USING (userID) WHERE websiteName LIKE ?
            OR websiteURL LIKE ? OR email LIKE ? OR username LIKE ? OR CAST(AES_DECRYPT(password, @key_str, initVector) AS CHAR) LIKE ?
            OR comment LIKE ? OR timestamp LIKE ?";

    $stmt = $connection->prepare($sql);

    $stmt->bind_param("sssssss", $pattern, $pattern, $pattern, $pattern, $pattern, $pattern, $pattern,);

    $stmt->execute();

    return $stmt->get_result();
}

// Inserts a new account into the database
function insertEntry($connection, $websiteName, $websiteURL, $email, $username, $password, $comment) {

    $connection->begin_transaction();

    try {
        // Inserts/retrieves the website
        $sql = "INSERT INTO website (websiteName, websiteURL)
                VALUES (?, ?)
                ON DUPLICATE KEY UPDATE
                websiteID = LAST_INSERT_ID(websiteID)";
        
        $stmt = $connection->prepare($sql);
        $stmt->bind_param("ss", $websiteName, $websiteURL);
        $stmt->execute();

        $websiteID = $connection->insert_id;

        // Inserts/retrieves the user
        $sql = "INSERT INTO user (email) VALUES (?)
                ON DUPLICATE KEY UPDATE
                userID = LAST_INSERT_ID(userID)";
                
        $stmt = $connection->prepare($sql);
        $stmt->bind_param("s", $email);
        $stmt->execute();
        
        $userID = $connection->insert_id;

        // Generates a random initialization vector
        $initVector = random_bytes(16);

        // Inserts the login with an encrypted password
        $sql = "INSERT INTO logsInto (userID, websiteID, username, password, initVector, comment)
                VALUES (?, ?, ?, AES_ENCRYPT(?, @key_str, ?), ?, ?)";

        $stmt = $connection->prepare($sql);
        $stmt->bind_param("iisssss", $userID, $websiteID, $username, $password, $initVector, $initVector, $comment);
        $stmt->execute();

        $connection->commit();
        return true;
    } catch (Exception $e) {
        $connection->rollback();
        return false;
    }
}

// Updates account information using a matching field
function updateEntry($connection, $matchField, $matchValue, $updateField, $newValue) {
    // Allowed database fields
    $fields = [
        "websiteName" => "website.websiteName",
        "websiteURL" => "website.websiteURL",
        "email" => "user.email",
        "username" => "logsInto.username",
        "password" => "logsInto.password",
        "comment" => "logsInto.comment",
        "timestamp" => "logsInto.timestamp"
    ];

    // Checks that both fields are valid
    if (!isset($fields[$matchField]) || !isset($fields[$updateField]) || trim($matchValue) == "") {
        return false;
    }

    $matchColumn = $fields[$matchField];
    $updateColumn = $fields[$updateField];
    $pattern = '%' . strtr($matchValue, [ '!' => '!!', '%' => '!%', '_' => '!_']) . '%';

    // Decrypts the password if used for matching
    if ($matchField === "password") {
        $matchColumn = "CAST(AES_DECRYPT(
            logsInto.password, @key_str, logsInto.initVector) AS CHAR)";
    }

    $sql = "UPDATE logsInto
        JOIN website USING (websiteID)
        JOIN user USING (userID)";

    // Encrypts the new password if updating it
    if ($updateField === "password") {
        $sql = "SELECT loginID FROM logsInto
                JOIN website USING (websiteID)
                JOIN user USING (userID)
                WHERE $matchColumn LIKE ? ESCAPE '!'";
    
        $stmt = $connection->prepare($sql);
        $stmt->bind_param("s", $pattern);
        $stmt->execute();
    
        $results = $stmt->get_result();
        $updated = 0;
    
        $connection->begin_transaction();
    
        try {
            while ($row = $results->fetch_assoc()) {
                $loginID = $row['loginID'];
                $initVector = random_bytes(16);
    
                $sql = "UPDATE logsInto
                        SET password = AES_ENCRYPT(?, @key_str, ?), initVector = ?
                        WHERE loginID = ?";
    
                $stmt = $connection->prepare($sql);
                $stmt->bind_param("sssi", $newValue,
                    $initVector, $initVector, $loginID);
    
                $stmt->execute();
                $updated += $stmt->affected_rows;
            }
    
            $connection->commit();
            return $updated;
    
        } catch (Exception $e) {
            $connection->rollback();
            throw $e;
        }
    } else {
        $sql .= " SET $updateColumn = ?
                WHERE $matchColumn LIKE ? ESCAPE '!'";
                
        $stmt = $connection->prepare($sql);
        $stmt->bind_param("ss", $newValue, $pattern);
    }
    
    $stmt->execute();
    
    return $stmt->affected_rows;
}

// Deletes accounts using a matching field
function deleteEntry($connection, $matchField, $matchValue, $secondField = "", $secondValue = "") {
    // Allowed database fields
    $fields = [
        "websiteName" => "website.websiteName",
        "websiteURL" => "website.websiteURL",
        "email" => "user.email",
        "username" => "logsInto.username",
        "password" => "logsInto.password",
        "comment" => "logsInto.comment",
        "timestamp" => "logsInto.timestamp"
    ];

    // Checks that the field and value are valid
    if (!isset($fields[$matchField]) || trim($matchValue) === "") {
        return false;
    }

    $matchColumn = $fields[$matchField];
    $pattern = '%' . strtr($matchValue, [ '!' => '!!', '%' => '!%', '_' => '!_']) . '%';

    // Decrypts the password if used for matching
    if ($matchField === "password") {
        $matchColumn = "CAST(AES_DECRYPT(logsInto.password, @key_str, logsInto.initVector) AS CHAR)";
    }

    // Deletes matching login entries
    $sql = "DELETE logsInto FROM logsInto
            JOIN website USING (websiteID)
            JOIN user USING (userID)
            WHERE $matchColumn LIKE ? ESCAPE '!'";

    // Checks if an additional matching field is provided
    if ($secondField !== "" || $secondValue !== "") {

        if (!isset($fields[$secondField]) || trim($secondValue) === "") {
            return false;
        }
    
        $secondColumn = $fields[$secondField];
    
        $secondPattern = '%' . strtr($secondValue, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
    
        // Decrypts the password if used for additional matching
        if ($secondField === "password") {
            $secondColumn = "CAST(AES_DECRYPT(logsInto.password, @key_str, logsInto.initVector) AS CHAR)";
        }
    
        $sql .= " AND $secondColumn LIKE ? ESCAPE '!'";
    
        $stmt = $connection->prepare($sql);
        $stmt->bind_param("ss", $pattern, $secondPattern);
    } else {
        $stmt = $connection->prepare($sql);
        $stmt->bind_param("s", $pattern);
    }

    $stmt->execute();

    return $stmt->affected_rows;
}