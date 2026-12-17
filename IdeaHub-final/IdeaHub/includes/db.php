<?php
// Database connection and a short helper for prepared statements.

function db()
{
    static $pdo = null;

    if ($pdo === null) {
        try {
            $pdo = new PDO(
                'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
                DB_USER,
                DB_PASS,
                [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ]
            );
        } catch (PDOException $exception) {
            // Details go to the server log only.
            error_log('IdeaHub database: ' . $exception->getMessage());
            http_response_code(500);
            exit('Database connection failed. Make sure MySQL is running and check config/config.php.');
        }
    }

    return $pdo;
}

function query($sql, array $params = [])
{
    $statement = db()->prepare($sql);
    $statement->execute($params);

    return $statement;
}
