<?php
// ------------------------------------------------------------
// Application base URL — used for all links and redirects.
// This must match the folder name inside /var/www/html/.
// ------------------------------------------------------------
define('BASE_URL', '/oxford-academy-tcms');

// ------------------------------------------------------------
// Database connection configuration
// ------------------------------------------------------------

define('DB_HOST', 'localhost');
define('DB_NAME', 'oxford_academy');
define('DB_USER', 'oxford_user');
define('DB_PASS', 'Oxford@2024');
define('DB_CHARSET', 'utf8mb4');

// ------------------------------------------------------------
// Create a PDO connection and return it.
// PDO is used instead of mysqli for cleaner prepared statements.
// The function is called once per page and the connection is stored
// in a variable for use throughout that page.
// ------------------------------------------------------------
function get_db_connection() {
    $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        return $pdo;
    } catch (PDOException $e) {
        die('Database connection failed: ' . $e->getMessage());
    }
}
