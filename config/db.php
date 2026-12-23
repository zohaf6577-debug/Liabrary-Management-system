<?php
/**
 * Database Connection Configuration
 * Library Management System - University of Chakwal
 */

// Database credentials
define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'library_db');
define('DB_USER', 'library');
define('DB_PASS', '1234');
define('DB_CHARSET', 'utf8mb4');

/**
 * Returns a singleton PDO connection
 * @return PDO
 */
function getDBConnection() {
    static $pdo = null;

    if ($pdo === null) {
        $dsn = "mysql:host=" . DB_HOST . ";port=3307;dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];

        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            // Check if database doesn't exist
            if ($e->getCode() === 1049) {
                die("
                <div style='font-family: Arial, sans-serif; max-width: 650px; margin: 50px auto; padding: 25px; border: 1px solid #f87171; border-radius: 8px; background: #fef2f2; color: #991b1b;'>
                    <h2 style='margin-top: 0;'>Database Not Found: `library_db`</h2>
                    <p>The system could not find the database <strong>library_db</strong> in MySQL.</p>
                    <p><strong>To fix this in XAMPP:</strong></p>
                    <ol>
                        <li>Open <a href='http://localhost/phpmyadmin' target='_blank'>phpMyAdmin</a> (or MySQL console).</li>
                        <li>Create a new database named <code>library_db</code>.</li>
                        <li>Import the <code>database.sql</code> file included in this project root.</li>
                        <li>Refresh this page.</li>
                    </ol>
                    <small>System Error: " . htmlspecialchars($e->getMessage()) . "</small>
                </div>
                ");
            }

            die("
            <div style='font-family: Arial, sans-serif; max-width: 650px; margin: 50px auto; padding: 25px; border: 1px solid #f87171; border-radius: 8px; background: #fef2f2; color: #991b1b;'>
                <h2 style='margin-top: 0;'>Database Connection Error</h2>
                <p>Could not connect to MySQL server at <strong>" . DB_HOST . "</strong>.</p>
                <p><strong>Please ensure:</strong></p>
                <ul>
                    <li>The MySQL module is started in the <strong>XAMPP Control Panel</strong>.</li>
                    <li>The default port 3306 is accessible.</li>
                </ul>
                <small>System Error: " . htmlspecialchars($e->getMessage()) . "</small>
            </div>
            ");
        }
    }

    return $pdo;
}

// Global convenience PDO handle
try {
    $pdo = getDBConnection();
} catch (Exception $e) {
    // Handled in getDBConnection()
}
