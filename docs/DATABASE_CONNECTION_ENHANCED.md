# Database Connection Management in BookSwap

## Table of Contents

1. [Architecture Overview](#architecture-overview)
2. [Connection Lifecycle](#connection-lifecycle)
3. [Configuration Details](#configuration-details)
4. [Implementation Patterns](#implementation-patterns)
5. [Security Considerations](#security-considerations)
6. [Performance Optimizations](#performance-optimizations)
7. [Error Handling Strategy](#error-handling-strategy)
8. [Usage Examples](#usage-examples)
9. [Best Practices](#best-practices)
10. [Troubleshooting](#troubleshooting)

## Architecture Overview

The BookSwap application implements a robust database connection management system using the Singleton pattern through PHP's PDO (PHP Data Objects) extension. This design ensures:

- Single database connection per request
- Thread-safe operation
- Centralized configuration
- Consistent error handling
- Secure connection management

## Connection Lifecycle

### 1. Initialization

When `database.php` is included, the following sequence occurs:

1. The `Database` class is loaded
2. A new `Database` instance is created
3. Connection parameters are initialized
4. The connection is established via `getConnection()`
5. The connection object is stored in the global `$db` variable

### 2. Request Processing

During page execution:

- The connection remains active
- Multiple queries can be executed
- Transactions can be managed
- Connection settings are consistent

### 3. Termination

At the end of the request:

- PHP automatically closes the connection
- Any uncommitted transactions are rolled back
- Resources are freed

## Configuration Details

### Core Configuration (database.php)

```php
class Database {
    // Default connection parameters
    private $host = "localhost";
    private $db_name = "bookswap";
    private $username = "root";
    private $password = "";

    // Connection instance and error tracking
    public $conn;
    private $error;

    // PDO options for security and performance
    private $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
        PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci"
    ];
}
```

### Environment-Based Configuration

The system checks for environment-specific overrides:

```php
if (defined('DB_HOST')) $this->host = DB_HOST;
if (defined('DB_NAME')) $this->db_name = DB_NAME;
if (defined('DB_USER')) $this->username = DB_USER;
if (defined('DB_PASS')) $this->password = DB_PASS;
```

## Implementation Patterns

### Singleton Pattern Implementation

```php
// In config/database.php
$database = new Database();
$db = $database->getConnection();
```

### Dependency Injection in Models

```php
class Book {
    private $conn;

    public function __construct($db) {
        $this->conn = $db;
    }

    public function read($id) {
        $query = "SELECT * FROM books WHERE id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->execute([$id]);
        return $stmt->fetch();
    }
}
```

## Security Considerations

### 1. SQL Injection Prevention

- Uses PDO prepared statements
- Parameter binding for all queries
- No direct string concatenation in SQL

### 2. Connection Security

- UTF-8 character set enforcement
- Disabled emulated prepared statements
- Proper error handling without exposing sensitive data

### 3. Input Validation

- Type checking
- Data sanitization
- Parameter binding

## Performance Optimizations

### 1. Persistent Connections

- Single connection per request
- Reduced overhead from connection establishment
- Proper resource cleanup

### 2. Query Optimization

- Prepared statement reuse
- Proper indexing guidance
- Efficient data fetching modes

### 3. Caching Strategies

- Query result caching
- Connection pooling (when needed)
- Efficient memory management

## Error Handling Strategy

### 1. Development Mode

```php
if (defined('DEVELOPMENT_MODE') && DEVELOPMENT_MODE === true) {
    die("Database Connection Error: " . $this->error);
}
```

### 2. Production Mode

```php
die("A database error occurred. Please try again later.");
```

### 3. Error Logging

```php
error_log("Database Connection Error: " . $this->error);
```

## Usage Examples

### Basic Query Execution

```php
try {
    $query = "SELECT * FROM users WHERE email = :email";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':email', $email);
    $stmt->execute();
    $user = $stmt->fetch();
} catch(PDOException $e) {
    error_log("Query failed: " . $e->getMessage());
    // Handle error appropriately
}
```

### Transaction Handling

```php
try {
    $db->beginTransaction();

    // Multiple queries
    $stmt1 = $db->prepare("UPDATE accounts SET balance = balance - ? WHERE id = ?");
    $stmt2 = $db->prepare("UPDATE accounts SET balance = balance + ? WHERE id = ?");

    $stmt1->execute([100, $from_account]);
    $stmt2->execute([100, $to_account]);

    $db->commit();
} catch(Exception $e) {
    $db->rollBack();
    error_log("Transaction failed: " . $e->getMessage());
}
```

## Best Practices

### 1. Connection Management

- Always close statements after use
- Use transactions for multiple related operations
- Implement proper connection timeouts

### 2. Query Construction

- Use prepared statements exclusively
- Validate all input data
- Implement proper indexing

### 3. Error Handling

- Log all database errors
- Never expose raw error messages to users
- Implement custom error pages

## Troubleshooting

### Common Issues

1. **Connection Refused**

   - Verify database server is running
   - Check credentials and permissions
   - Verify network connectivity

2. **Authentication Failed**

   - Double-check username/password
   - Verify user has proper privileges
   - Check for account lockouts

3. **Query Errors**
   - Check SQL syntax
   - Verify table and column names
   - Examine query logs

### Debugging Tips

1. Enable detailed error reporting in development:

   ```php
   ini_set('display_errors', 1);
   error_reporting(E_ALL);
   ```

2. Check database logs:

   ```sql
   SHOW VARIABLES LIKE 'log_error';
   ```

3. Test connection directly:
   ```php
   try {
       $test = new PDO($dsn, $username, $password, $options);
       echo "Connection successful";
   } catch(PDOException $e) {
       echo "Connection failed: " . $e->getMessage();
   }
   ```

## Conclusion

The database connection system in BookSwap is designed with security, performance, and maintainability in mind. By following the patterns and practices outlined in this document, developers can ensure reliable and efficient database operations throughout the application.
