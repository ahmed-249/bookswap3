<?php
/**
 * Database Connection and Helper Functions
 * 
 * This file handles all database connections and provides helper functions
 * for common database operations with enhanced security and error handling.
 * 
 * @package BookSwap
 * @version 1.0
 */

// ============================================================================
// CONFIGURATION AND INITIALIZATION
// ============================================================================

// Error reporting configuration
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Timezone setting
date_default_timezone_set('Africa/Khartoum');

// Session configuration - only set if session hasn't started yet
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_only_cookies', 1);
    ini_set('session.cookie_secure', defined('FORCE_HTTPS') && FORCE_HTTPS ? 1 : 0);
    session_start();
}

// Define application paths
if (!defined('APP_ROOT')) {
    define('APP_ROOT', dirname(dirname(__FILE__)));
}

if (!defined('INCLUDES_PATH')) {
    define('INCLUDES_PATH', dirname(__FILE__));
}

// Include database configuration
if (!class_exists('Database')) {
    require_once APP_ROOT . '/config/database.php';
}

// ============================================================================
// DATABASE CONNECTION CLASS
// ============================================================================

/**
 * Database connection singleton class
 * Provides secure database connection with proper error handling
 */
class DB {
    private static $instance = null;
    private $pdo;
    private $connection_time;
    
    /**
     * Private constructor to prevent direct instantiation
     */
    private function __construct() {
        try {
            $database = new Database();
            $this->pdo = $database->getConnection();
            $this->connection_time = time();
            
            // Set PDO attributes for better security and performance
            $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $this->pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
            $this->pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
            $this->pdo->setAttribute(PDO::ATTR_PERSISTENT, false);
            
            // Set character set and collation
            $this->pdo->exec('SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci');
            $this->pdo->exec('SET CHARACTER SET utf8mb4');
            $this->pdo->exec('SET collation_connection = utf8mb4_unicode_ci');
            
        } catch (PDOException $e) {
            $this->handleError($e);
        }
    }
    
    /**
     * Get database instance (singleton pattern)
     * 
     * @return PDO Database connection
     */
    public static function getInstance() {
        if (!self::$instance) {
            self::$instance = new self();
        }
        return self::$instance->pdo;
    }
    
    /**
     * Handle database connection errors
     * 
     * @param PDOException $e The exception to handle
     * @return void
     */
    private function handleError($e) {
        // Log the error with detailed information
        error_log('Database Error: ' . $e->getMessage());
        error_log('Error in ' . $e->getFile() . ' on line ' . $e->getLine());
        error_log('Error Code: ' . $e->getCode());
        
        // Set appropriate HTTP headers
        if (!headers_sent()) {
            header('HTTP/1.1 503 Service Unavailable');
            header('Content-Type: text/html; charset=utf-8');
        }
        
        // Show appropriate error message based on environment
        if (defined('ENVIRONMENT') && ENVIRONMENT === 'development') {
            die('Database Error: ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8'));
        } else {
            die('عذراً، حدث خطأ في النظام. يرجى المحاولة مرة أخرى لاحقاً.');
        }
    }
    
    /**
     * Check if connection is still valid
     * 
     * @return bool True if connection is valid, false otherwise
     */
    public function isConnected() {
        try {
            $this->pdo->query('SELECT 1');
            return true;
        } catch (PDOException $e) {
            return false;
        }
    }
    
    /**
     * Get connection time
     * 
     * @return int Connection timestamp
     */
    public function getConnectionTime() {
        return $this->connection_time;
    }
    
    // Prevent cloning of the instance
    private function __clone() {}
    
    // Prevent unserializing of the instance
    public function __wakeup() {
        throw new Exception('Cannot unserialize singleton');
    }
}

// ============================================================================
// DATABASE INITIALIZATION
// ============================================================================

// Initialize database connection
try {
    $pdo = DB::getInstance();
} catch (Exception $e) {
    error_log('Failed to initialize database: ' . $e->getMessage());
    die('Failed to initialize database. Please try again later.');
}

// ============================================================================
// CENTRALIZED DATABASE CONNECTION FUNCTION
// ============================================================================

/**
 * Get database connection - centralized function to replace direct Database instantiation
 * 
 * @return PDO Database connection
 * @throws Exception If connection fails
 */
function get_database_connection() {
    return DB::getInstance();
}

/**
 * Get database connection with error handling
 * 
 * @return PDO Database connection
 * @throws Exception If connection fails
 */
function get_db() {
    return get_database_connection();
}

// ============================================================================
// CORE DATABASE OPERATIONS
// ============================================================================

/**
 * Execute prepared statements with enhanced error handling
 * 
 * @param string $query The SQL query
 * @param array $params Query parameters
 * @return PDOStatement The executed statement
 * @throws PDOException
 */
function executeQuery($query, $params = []) {
    try {
        $pdo = DB::getInstance();
        
        // Validate query is not empty
        if (empty(trim($query))) {
            throw new PDOException('Empty query provided');
        }
        
        // Prepare and execute the statement
        $stmt = $pdo->prepare($query);
        
        if (!$stmt) {
            throw new PDOException('Failed to prepare statement');
        }
        
        $stmt->execute($params);
        return $stmt;
        
    } catch (PDOException $e) {
        // Log the error with query details (sanitized)
        $sanitized_query = preg_replace('/\s+/', ' ', trim($query));
        error_log('Query Error: ' . $e->getMessage() . ' | Query: ' . $sanitized_query);
        throw $e;
    }
}

/**
 * Get a single row from the database
 * 
 * @param string $query The SQL query
 * @param array $params Query parameters
 * @return array|false The row as an associative array or false if no rows
 */
function getRow($query, $params = []) {
    $stmt = executeQuery($query, $params);
    return $stmt->fetch();
}

/**
 * Get multiple rows from the database
 * 
 * @param string $query The SQL query
 * @param array $params Query parameters
 * @return array Array of rows
 */
function getRows($query, $params = []) {
    $stmt = executeQuery($query, $params);
    return $stmt->fetchAll();
}

/**
 * Get a single value from the database
 * 
 * @param string $query The SQL query
 * @param array $params Query parameters
 * @return mixed The value of the first column of the first row
 */
function getValue($query, $params = []) {
    $stmt = executeQuery($query, $params);
    return $stmt->fetchColumn();
}

// ============================================================================
// CRUD OPERATIONS
// ============================================================================

/**
 * Insert a row into a table with validation
 * 
 * @param string $table Table name
 * @param array $data Associative array of column => value
 * @return int The ID of the inserted row
 * @throws PDOException
 */
function insert($table, $data) {
    // Validate table name
    if (empty($table) || !preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $table)) {
        throw new PDOException('Invalid table name');
    }
    
    // Validate data array
    if (empty($data) || !is_array($data)) {
        throw new PDOException('Invalid data provided for insert');
    }
    
    $pdo = DB::getInstance();
    
    // Sanitize column names
    $columns = array_map(function($col) {
        return '`' . str_replace('`', '', $col) . '`';
    }, array_keys($data));
    
    $placeholders = ':' . implode(', :', array_keys($data));
    $query = "INSERT INTO `{$table}` (" . implode(', ', $columns) . ") VALUES ({$placeholders})";
    
    $stmt = executeQuery($query, $data);
    return $pdo->lastInsertId();
}

/**
 * Update rows in a table with validation
 * 
 * @param string $table Table name
 * @param array $data Associative array of column => value
 * @param string $where WHERE clause (without WHERE keyword)
 * @param array $whereParams Parameters for WHERE clause
 * @return int Number of affected rows
 * @throws PDOException
 */
function update($table, $data, $where, $whereParams = []) {
    // Validate table name
    if (empty($table) || !preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $table)) {
        throw new PDOException('Invalid table name');
    }
    
    // Validate data array
    if (empty($data) || !is_array($data)) {
        throw new PDOException('Invalid data provided for update');
    }
    
    // Validate WHERE clause
    if (empty($where)) {
        throw new PDOException('WHERE clause is required for update operations');
    }
    
    // Sanitize column names
    $set = [];
    foreach (array_keys($data) as $column) {
        $set[] = "`" . str_replace('`', '', $column) . "` = :{$column}";
    }
    $setClause = implode(', ', $set);
    
    $query = "UPDATE `{$table}` SET {$setClause} WHERE {$where}";
    $params = array_merge($data, $whereParams);
    
    $stmt = executeQuery($query, $params);
    return $stmt->rowCount();
}

/**
 * Delete rows from a table with validation
 * 
 * @param string $table Table name
 * @param string $where WHERE clause (without WHERE keyword)
 * @param array $params Parameters for WHERE clause
 * @return int Number of affected rows
 * @throws PDOException
 */
function delete($table, $where, $params = []) {
    // Validate table name
    if (empty($table) || !preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $table)) {
        throw new PDOException('Invalid table name');
    }
    
    // Validate WHERE clause
    if (empty($where)) {
        throw new PDOException('WHERE clause is required for delete operations');
    }
    
    $query = "DELETE FROM `{$table}` WHERE {$where}";
    $stmt = executeQuery($query, $params);
    return $stmt->rowCount();
}

// ============================================================================
// UTILITY FUNCTIONS
// ============================================================================

/**
 * Check if a table exists in the database
 * 
 * @param string $tableName The name of the table to check
 * @return bool True if table exists, false otherwise
 */
function tableExists($tableName) {
    try {
        // Validate table name
        if (empty($tableName) || !preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $tableName)) {
            return false;
        }
        
        $pdo = DB::getInstance();
        $query = "SHOW TABLES LIKE :table_name";
        $stmt = $pdo->prepare($query);
        $stmt->execute(['table_name' => $tableName]);
        return $stmt->rowCount() > 0;
        
    } catch (PDOException $e) {
        error_log('Error checking table existence: ' . $e->getMessage());
        return false;
    }
}

/**
 * Get current timestamp in MySQL format
 * 
 * @return string Current timestamp
 */
function now() {
    return date('Y-m-d H:i:s');
}

// ============================================================================
// TRANSACTION MANAGEMENT
// ============================================================================

/**
 * Begin a database transaction
 * 
 * @return bool True on success, false on failure
 */
function beginTransaction() {
    try {
        $pdo = DB::getInstance();
        return $pdo->beginTransaction();
    } catch (PDOException $e) {
        error_log('Error beginning transaction: ' . $e->getMessage());
        return false;
    }
}

/**
 * Commit a database transaction
 * 
 * @return bool True on success, false on failure
 */
function commit() {
    try {
        $pdo = DB::getInstance();
        return $pdo->commit();
    } catch (PDOException $e) {
        error_log('Error committing transaction: ' . $e->getMessage());
        return false;
    }
}

/**
 * Rollback a database transaction
 * 
 * @return bool True on success, false on failure
 */
function rollback() {
    try {
        $pdo = DB::getInstance();
        return $pdo->rollback();
    } catch (PDOException $e) {
        error_log('Error rolling back transaction: ' . $e->getMessage());
        return false;
    }
}

// ============================================================================
// SECURITY AND VALIDATION FUNCTIONS
// ============================================================================

/**
 * Sanitize table name to prevent SQL injection
 * 
 * @param string $tableName The table name to sanitize
 * @return string Sanitized table name
 */
function sanitizeTableName($tableName) {
    return preg_replace('/[^a-zA-Z0-9_]/', '', $tableName);
}

/**
 * Validate and sanitize column name
 * 
 * @param string $columnName The column name to validate
 * @return string Sanitized column name
 */
function sanitizeColumnName($columnName) {
    return preg_replace('/[^a-zA-Z0-9_]/', '', $columnName);
}

/**
 * Check if database connection is healthy
 * 
 * @return bool True if connection is healthy, false otherwise
 */
function isDatabaseHealthy() {
    try {
        $pdo = DB::getInstance();
        $pdo->query('SELECT 1');
        return true;
    } catch (PDOException $e) {
        error_log('Database health check failed: ' . $e->getMessage());
        return false;
    }
}

/**
 * Get database connection statistics
 * 
 * @return array Connection statistics
 */
function getDatabaseStats() {
    try {
        $pdo = DB::getInstance();
        return [
            'connected' => true,
            'server_info' => $pdo->getAttribute(PDO::ATTR_SERVER_VERSION),
            'connection_status' => $pdo->getAttribute(PDO::ATTR_CONNECTION_STATUS)
        ];
    } catch (PDOException $e) {
        return [
            'connected' => false,
            'error' => $e->getMessage()
        ];
    }
}
?>
