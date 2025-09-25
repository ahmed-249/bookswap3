<?php
/**
 * Database Configuration and Connection Class
 * 
 * Handles database connections with proper error handling and security
 */

class Database {
    private $host = "localhost";
    private $db_name = "bookswap";
    private $username = "root";
    private $password = "";
    public $conn;
    private $error;

    public function __construct() {
        // Load environment-specific settings if available
        if (defined('DB_HOST')) {
            $this->host = DB_HOST;
        }
        if (defined('DB_NAME')) {
            $this->db_name = DB_NAME;
        }
        if (defined('DB_USER')) {
            $this->username = DB_USER;
        }
        if (defined('DB_PASS')) {
            $this->password = DB_PASS;
        }
    }

    public function getConnection() {
        $this->conn = null;
        $this->error = null;

        try {
            $dsn = "mysql:host=" . $this->host . ";dbname=" . $this->db_name . ";charset=utf8mb4";
            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci"
            ];
            
            $this->conn = new PDO($dsn, $this->username, $this->password, $options);
            
        } catch(PDOException $e) {
            $this->error = $e->getMessage();
            error_log("Database Connection Error: " . $this->error);
            
            // Show appropriate error based on environment
            if (defined('DEVELOPMENT_MODE') && DEVELOPMENT_MODE === true) {
                die("Database Connection Error: " . $this->error);
            } else {
                die("حدث خطأ في الاتصال بقاعدة البيانات. يرجى المحاولة مرة أخرى لاحقًا.");
            }
        }

        return $this->conn;
    }
    
    public function getError() {
        return $this->error;
    }
    
    public function isConnected() {
        return $this->conn !== null;
    }
}

// Create global database connection instance
$database = new Database();
$db = $database->getConnection();
?>
