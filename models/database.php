<?php
// DATABASE the single MySQL connection every other model uses through databaseConnection().

// Keep connection details out of public error pages and PHP logs technical errors.
ini_set('display_errors', '0');
ini_set('log_errors', '1');

function databaseConnection(): PDO
{
    // Reuse one connection during each request.
    static $connection = null; // static = keeps its value between calls

    if ($connection === null) { // only connect on the first call
        $config = require __DIR__ . '/../config/database.php'; // host, port, database name, user, password
        $dsn = sprintf( // "mysql:host=127.0.0.1;port=3306;dbname=spa_beauty_center;charset=utf8mb4"
            'mysql:host=%s;port=%d;dbname=%s;charset=%s',
            $config['host'],
            $config['port'],
            $config['database'],
            $config['charset'] // utf8mb4 = full Unicode so Vietnamese text can be stored
        );

        $connection = new PDO($dsn, $config['username'], $config['password'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, // a failed query throws PDOException instead of returning false
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, // rows come back as ['name' => ...] arrays
            PDO::ATTR_EMULATE_PREPARES => false, // real prepared statements: SQL and values are sent separately (no SQL injection)
            PDO::ATTR_TIMEOUT => 5, // give up after 5 seconds
        ]);
    }

    return $connection;
}
