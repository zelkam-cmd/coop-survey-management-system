<?php
/**
 * CampusVoice — Database Connection
 * Single PDO connection used across the entire application.
 * Uses prepared statements exclusively for SQL injection prevention.
 */

// Database credentials — Auto-detect Localhost vs InfinityFree
$isLocal = in_array($_SERVER['HTTP_HOST'] ?? 'localhost', ['localhost', '127.0.0.1', '::1']) || php_sapi_name() === 'cli';

if ($isLocal) {
    define('DB_HOST', 'localhost');
    define('DB_NAME', 'campusvoice');
    define('DB_USER', 'root');
    define('DB_PASS', '');
} else {
    define('DB_HOST', 'sql201.infinityfree.com');
    define('DB_NAME', 'if0_42727048_campusvoice2');
    define('DB_USER', 'if0_42727048');
    define('DB_PASS', '5NegqMUeiTYwCy');
}
define('DB_CHARSET', 'utf8mb4');


/**
 * Get PDO database connection (singleton pattern)
 * @return PDO
 */
function getDBConnection() {
    static $pdo = null;
    
    if ($pdo === null) {
        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
        
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES " . DB_CHARSET
        ];
        
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
            // Set timezone to Asia/Manila for both MySQL and PHP
            date_default_timezone_set('Asia/Manila');
            $pdo->exec("SET time_zone = '+08:00'");
        } catch (PDOException $e) {
            // Log error but don't expose details to users
            error_log("Database Connection Error: " . $e->getMessage());
            
            // Render error page directly if available
            if (file_exists(__DIR__ . '/../system-pages/error.php')) {
                require_once __DIR__ . '/../system-pages/error.php';
                exit;
            }
            
            die('Database connection failed. Please contact the administrator.');
        }
    }
    
    return $pdo;
}

// Shorthand alias
function db() {
    return getDBConnection();
}
