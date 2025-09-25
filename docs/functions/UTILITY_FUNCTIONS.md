# Utility Functions in BookSwap

## Table of Contents
1. [Introduction](#introduction)
2. [Path and URL Utilities](#path-and-url-utilities)
3. [Input/Output Sanitization](#inputoutput-sanitization)
4. [File Handling](#file-handling)
5. [Data Validation](#data-validation)
6. [HTTP and AJAX](#http-and-ajax)
7. [Caching](#caching)
8. [System Settings](#system-settings)
9. [Example Scenarios](#example-scenarios)
10. [Best Practices](#best-practices)

## Introduction

This document outlines the utility functions available in the BookSwap application. These functions provide common functionality used throughout the application, including path resolution, input/output sanitization, file handling, and more.

## Path and URL Utilities

### 1. Get Base URL
```php
/**
 * Get the base URL of the application
 * @param bool $absolute Whether to return absolute URL (with protocol and host)
 * @return string Base URL
 */
function get_base_url($absolute = false)
```

### 2. Get Absolute Path
```php
/**
 * Convert a relative path to absolute file system path
 * @param string $path Relative path
 * @return string Absolute path
 */
function get_absolute_path($path)
```

### 3. Get URL Path
```php
/**
 * Convert a file system path to a URL path
 * @param string $path File system path
 * @return string URL path
 */
function get_url_path($path)
```

## Input/Output Sanitization

### 1. Sanitize Output
```php
/**
 * Sanitize data for safe output
 * @param mixed $data Data to sanitize
 * @param bool $allow_html Whether to allow HTML tags
 * @return string Sanitized data
 */
function sanitize_output($data, $allow_html = false)
```

### 2. Safe Echo
```php
/**
 * Safely echo data with HTML escaping
 * @param string $data Data to output
 * @param bool $allow_html Whether to allow HTML tags
 */
function safe_echo($data, $allow_html = false)
```

### 3. Safe Form Value
```php
/**
 * Sanitize form input values
 * @param string $data Form data
 * @return string Sanitized form value
 */
function safe_form_value($data)
```

## File Handling

### 1. Get File Extension
```php
/**
 * Get file extension in lowercase
 * @param string $filename Filename
 * @return string File extension (without dot)
 */
function get_file_extension($filename)
```

### 2. Check if File is Image
```php
/**
 * Check if a file is an image
 * @param string $filename Filename or path
 * @return bool True if image, false otherwise
 */
function is_image_file($filename)
```

### 3. Format File Size
```php
/**
 * Format bytes to human-readable format
 * @param int $bytes File size in bytes
 * @param int $precision Number of decimal places
 * @return string Formatted file size
 */
function format_file_size($bytes, $precision = 2)
```

## Data Validation

### 1. Validate Email
```php
/**
 * Validate email format
 * @param string $email Email to validate
 * @return bool True if valid, false otherwise
 */
function validate_email($email)
```

### 2. Clean Input
```php
/**
 * Clean and validate input data
 * @param mixed $data Input data
 * @param string $type Type of validation ('string', 'email', 'int', 'float')
 * @return mixed Cleaned data or false if invalid
 */
function clean_input($data, $type = 'string')
```

## HTTP and AJAX

### 1. Check AJAX Request
```php
/**
 * Check if the current request is an AJAX request
 * @return bool True if AJAX request, false otherwise
 */
function is_ajax()
```

### 2. JSON Response
```php
/**
 * Send JSON response
 * @param mixed $data Response data
 * @param int $statusCode HTTP status code
 */
function json_response($data, $statusCode = 200)
```

## Caching

### 1. Get Cached Data
```php
/**
 * Get data from cache or generate it if not exists
 * @param string $key Cache key
 * @param callable $callback Function to generate data if not in cache
 * @param int $ttl Time to live in seconds (default: 1800)
 * @return mixed Cached data
 */
function get_cached_data($key, $callback, $ttl = 1800)
```

## System Settings

### 1. Get Setting
```php
/**
 * Get a system setting
 * @param string $key Setting key
 * @param mixed $default Default value if setting not found
 * @return mixed The setting value or default
 */
function get_setting($key, $default = null)
```

### 2. Check Feature Flag
```php
/**
 * Check if a feature is enabled
 * @param string $feature The feature name
 * @return bool True if enabled, false otherwise
 */
function is_feature_enabled($feature)
```

### 3. Check Maintenance Mode
```php
/**
 * Check if maintenance mode is enabled
 * @return bool True if maintenance mode is enabled
 */
function is_maintenance_mode()
```

## Example Scenarios

### 1. Handling File Uploads
```php
// In your upload handler
if (isset($_FILES['image'])) {
    $file = $_FILES['image'];
    
    // Validate file type
    if (!is_image_file($file['name'])) {
        die('Invalid file type. Only images are allowed.');
    }
    
    // Generate safe filename
    $ext = get_file_extension($file['name']);
    $filename = uniqid() . '.' . $ext;
    $upload_dir = get_absolute_path('uploads/images/');
    $target_file = $upload_dir . $filename;
    
    // Create directory if it doesn't exist
    if (!file_exists($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }
    
    // Move uploaded file
    if (move_uploaded_file($file['tmp_name'], $target_file)) {
        // Return URL to the uploaded file
        $file_url = get_url_path($target_file);
        echo "File uploaded successfully: " . safe_echo($file_url);
    } else {
        echo "Error uploading file.";
    }
}
```

### 2. Processing Form Input
```php
// In your form processor
$name = clean_input($_POST['name'] ?? '', 'string');
$email = clean_input($_POST['email'] ?? '', 'email');
$age = (int)clean_input($_POST['age'] ?? 0, 'int');

if (!$name || !$email) {
    die('Name and email are required.');
}

// Save to database (using prepared statements)
$stmt = $pdo->prepare("INSERT INTO users (name, email, age) VALUES (?, ?, ?)");
$stmt->execute([$name, $email, $age]);

echo "User registered successfully!";
```

### 3. Caching Expensive Operations
```php
// Get data with caching
$popular_books = get_cached_data('popular_books', function() {
    // This code only runs if the cache is empty or expired
    $stmt = $pdo->query("SELECT * FROM books ORDER BY views DESC LIMIT 10");
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}, 3600); // Cache for 1 hour

// $popular_books now contains either cached data or fresh data
foreach ($popular_books as $book) {
    echo "<li>" . safe_echo($book['title']) . "</li>";
}
```

## Best Practices

### 1. Security
- Always sanitize user input before processing
- Use prepared statements for database queries
- Validate file uploads carefully
- Set proper file permissions

### 2. Performance
- Use caching for expensive operations
- Optimize image uploads
- Minimize database queries

### 3. Error Handling
- Use try-catch blocks for database operations
- Log errors appropriately
- Show user-friendly error messages

### 4. Code Organization
- Keep utility functions in dedicated files
- Use meaningful function and variable names
- Document function parameters and return values

## Common Utility Functions Reference

| Function | Description | Example |
|----------|-------------|---------|
| `get_base_url()` | Get application base URL | `get_base_url(true)` |
| `get_absolute_path()` | Convert relative to absolute path | `get_absolute_path('images/logo.png')` |
| `sanitize_output()` | Sanitize data for output | `sanitize_output($user_input)` |
| `safe_echo()` | Safely echo with HTML escaping | `safe_echo($user_content)` |
| `validate_email()` | Validate email format | `if (validate_email($email)) { ... }` |
| `is_ajax()` | Check for AJAX requests | `if (is_ajax()) { ... }` |
| `json_response()` | Send JSON response | `json_response(['success' => true])` |
| `get_cached_data()` | Get or generate cached data | `get_cached_data('key', $callback, 3600)` |

## Conclusion

The utility functions in BookSwap provide a consistent and secure way to handle common tasks throughout the application. By using these functions, developers can ensure that their code follows security best practices and maintains a high level of reliability.
