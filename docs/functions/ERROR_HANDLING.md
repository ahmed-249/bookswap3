# Error Handling in BookSwap

## Table of Contents
1. [Introduction](#introduction)
2. [Error Handling Architecture](#error-handling-architecture)
3. [Core Error Handlers](#core-error-handlers)
4. [Custom Error Functions](#custom-error-functions)
5. [Error Logging](#error-logging)
6. [User-Friendly Error Display](#user-friendly-error-display)
7. [Example Scenarios](#example-scenarios)
8. [Best Practices](#best-practices)
9. [Common Issues and Solutions](#common-issues-and-solutions)

## Introduction

This document outlines the error handling system in the BookSwap application. The system is designed to provide comprehensive error management, logging, and user-friendly error messages while maintaining security and performance.

## Error Handling Architecture

BookSwap implements a multi-layered error handling system:

1. **Custom Error Handler** - Catches and processes PHP errors
2. **Exception Handler** - Manages uncaught exceptions
3. **Fatal Error Handler** - Handles fatal errors during script shutdown
4. **Custom Logging** - Provides detailed error logging with context

## Core Error Handlers

### 1. Custom Error Handler
```php
/**
 * Custom error handler for better error management
 * @param int $errno Error level (E_ERROR, E_WARNING, etc.)
 * @param string $errstr Error message
 * @param string $errfile File where error occurred
 * @param int $errline Line number where error occurred
 * @return bool True if error was handled, false otherwise
 */
function custom_error_handler($errno, $errstr, $errfile, $errline)
```

### 2. Exception Handler
```php
/**
 * Custom exception handler
 * @param Exception $exception The exception that was thrown
 * @return void
 */
function custom_exception_handler($exception)
```

### 3. Fatal Error Handler
```php
/**
 * Handle fatal errors that occur during shutdown
 * @return void
 */
function fatal_error_handler()
```

## Custom Error Functions

### 1. Log Error
```php
/**
 * Log an error message with context
 * @param string $message Error message
 * @param string $level Error level (ERROR, WARNING, INFO, DEBUG)
 * @param array $context Additional context data
 * @return void
 */
function log_error($message, $level = 'ERROR', $context = [])
```

### 2. Display Error to User
```php
/**
 * Display a user-friendly error message
 * @param string $message Error message
 * @param string $type Error type (error, warning, info)
 * @return void
 */
function display_error($message, $type = 'error')
```

## Error Logging

### Log File Location
- Development: `/logs/php_errors.log`
- Production: System log (configured in PHP.ini)

### Log Format
```
[YYYY-MM-DD HH:MM:SS] LEVEL: Message | URL: /path | IP: 127.0.0.1 | Context: {...}
```

### Log Levels
- `ERROR`: Critical issues that prevent normal operation
- `WARNING`: Non-critical issues that should be addressed
- `INFO`: General information about application flow
- `DEBUG`: Detailed debugging information

## User-Friendly Error Display

### Development Mode
- Detailed error messages with stack traces
- Colored error boxes for better visibility
- File paths and line numbers

### Production Mode
- Generic error messages
- No sensitive information exposed
- Custom error pages (404, 500, etc.)

## Example Scenarios

### 1. Handling Database Errors
```php
try {
    $db = Database::getConnection();
    $stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();
    
    if (!$user) {
        throw new Exception("User not found");
    }
    
    // Process user data
} catch (PDOException $e) {
    // Log the database error
    log_error("Database error: " . $e->getMessage(), 'ERROR', [
        'query' => $query ?? 'N/A',
        'params' => $params ?? []
    ]);
    
    // Show user-friendly message
    display_error("An error occurred while accessing the database. Please try again later.");
    
} catch (Exception $e) {
    // Handle other exceptions
    log_error("Application error: " . $e->getMessage());
    display_error($e->getMessage());
}
```

### 2. Custom Error Triggering
```php
// Trigger a user notice
if ($age < 18) {
    trigger_error("User is under 18", E_USER_NOTICE);
}

// Trigger a user error
if (empty($username)) {
    trigger_error("Username is required", E_USER_ERROR);
}
```

### 3. Handling Fatal Errors
```php
// This function will be called on shutdown
function cleanup_resources() {
    // Clean up resources (close files, DB connections, etc.)
}

// Register the cleanup function
register_shutdown_function('cleanup_resources');

// Your application code here...
```

## Best Practices

### 1. Error Reporting
- Use `error_reporting(E_ALL)` in development
- Disable error display in production
- Log all errors in production

### 2. Exception Handling
- Catch specific exceptions when possible
- Always log exceptions with context
- Provide user-friendly messages

### 3. Logging
- Include relevant context with log messages
- Use appropriate log levels
- Rotate log files regularly

### 4. Security
- Never expose sensitive information in error messages
- Sanitize error output
- Use custom error pages in production

## Common Issues and Solutions

### 1. Errors Not Being Logged
**Issue:** Errors are not appearing in the log file.
**Solution:**
- Check file permissions on the log directory
- Verify error_log path in php.ini
- Ensure error logging is enabled

### 2. Blank White Screen
**Issue:** Page shows a blank white screen.
**Solution:**
- Check PHP error log for fatal errors
- Enable display_errors in development
- Look for syntax errors in included files

### 3. Memory Exhaustion
**Issue:** "Allowed memory size exhausted" error.
**Solution:**
- Increase memory_limit in php.ini
- Optimize memory-intensive operations
- Use pagination for large datasets

## Error Response Codes

| Code | Description | When to Use |
|------|-------------|-------------|
| 400 | Bad Request | Invalid request parameters |
| 401 | Unauthorized | Authentication required |
| 403 | Forbidden | Insufficient permissions |
| 404 | Not Found | Resource doesn't exist |
| 405 | Method Not Allowed | Invalid HTTP method |
| 422 | Unprocessable Entity | Validation errors |
| 429 | Too Many Requests | Rate limiting |
| 500 | Internal Server Error | Server-side error |
| 503 | Service Unavailable | Maintenance or overload |

## Custom Error Pages

BookSwap includes custom error pages for common HTTP status codes:

- `400.php` - Bad Request
- `401.php` - Unauthorized
- `403.php` - Forbidden
- `404.php` - Not Found
- `500.php` - Internal Server Error
- `503.php` - Service Unavailable

These pages are located in the `/error_pages` directory and are automatically displayed when the corresponding error occurs.

## Monitoring and Alerts

For production environments, consider implementing:

1. **Error Monitoring** - Tools like Sentry or Rollbar
2. **Log Aggregation** - ELK stack or Graylog
3. **Alerting** - Email/SMS notifications for critical errors
4. **Performance Monitoring** - New Relic or Blackfire

## Conclusion

The error handling system in BookSwap is designed to provide a robust and secure way to manage errors and exceptions. By following the patterns and best practices outlined in this document, developers can ensure that the application remains stable and provides a good user experience even when errors occur.
