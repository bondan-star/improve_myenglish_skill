<?php
/**
 * Database Configuration
 * English Learning Website
 */

define('DB_HOST', 'localhost');
define('DB_NAME', 'english_learning');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

/**
 * PDO Connection
 * @return PDO
 */
function getConnection()
{
    static $conn = null;

    if ($conn === null) {
        try {
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false
            ];
            $conn = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            die("Connection failed: " . $e->getMessage());
        }
    }

    return $conn;
}

/**
 * Helper function to execute queries
 * @return PDOStatement
 */
function query($sql, $params = [])
{
    $conn = getConnection();
    $stmt = $conn->prepare($sql);

    if (!empty($params)) {
        foreach ($params as $key => $value) {
            // Determine parameter type
            $type = PDO::PARAM_STR;
            if (is_int($value))
                $type = PDO::PARAM_INT;
            elseif (is_bool($value))
                $type = PDO::PARAM_BOOL;
            elseif (is_null($value))
                $type = PDO::PARAM_NULL;

            // PDO parameters are 1-indexed for positional placeholders
            $stmt->bindValue(is_int($key) ? $key + 1 : $key, $value, $type);
        }
    }

    $stmt->execute();
    return $stmt;
}

/**
 * Get single row
 */
function fetchOne($sql, $params = [])
{
    return query($sql, $params)->fetch();
}

/**
 * Get all rows
 */
function fetchAll($sql, $params = [])
{
    return query($sql, $params)->fetchAll();
}

/**
 * Get last insert ID
 */
function lastInsertId()
{
    return getConnection()->lastInsertId();
}
?>