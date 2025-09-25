# Security Implementation in BookSwap

## Table of Contents
1. [Introduction](#introduction)
2. [Session Security](#session-security)
3. [Authentication](#authentication)
4. [Authorization](#authorization)
5. [CSRF Protection](#csrf-protection)
6. [Input Validation](#input-validation)
7. [Password Security](#password-security)
8. [Security Headers](#security-headers)
9. [Example Scenarios](#example-scenarios)
10. [Best Practices](#best-practices)
11. [Troubleshooting](#troubleshooting)

## Introduction

This document outlines the security measures implemented in the BookSwap application to protect against common web vulnerabilities. The security features are implemented in the `includes/auth.php` file and other utility files.

## Session Security

### 1. Secure Session Initialization
```php
/**
 * Initialize secure session with proper configuration
 */
function init_secure_session() {
    if (session_status() === PHP_SESSION_NONE) {
        $cookie_params = [
            'lifetime' => 86400 * 30, // 30 days
            'path' => '/',
            'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
            'httponly' => true,
            'samesite' => 'Lax'
        ];
        
        session_set_cookie_params($cookie_params);
        session_start();
        
        // Regenerate session ID periodically
        if (!isset($_SESSION['created'])) {
            session_regenerate_id(true);
            $_SESSION['created'] = time();
        } elseif (time() - $_SESSION['created'] > 1800) {
            session_regenerate_id(true);
            $_SESSION['created'] = time();
        }
    }
}
```

### 2. Session Regeneration
```php
/**
 * Regenerate session ID to prevent session fixation
 */
function secure_session_regenerate() {
    session_regenerate_id(true);
    $_SESSION['created'] = time();
}
```

## Authentication

### 1. Login Check
```php
/**
 * Check if a user is logged in
 * @return bool True if user is logged in
 */
function is_logged_in() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}
```

### 2. Admin Check
```php
/**
 * Check if the logged-in user is an administrator
 * @return bool True if user is admin
 */
function is_admin() {
    return is_logged_in() && 
           isset($_SESSION['is_admin']) && 
           ($_SESSION['is_admin'] === true || $_SESSION['is_admin'] == 1);
}
```

## Authorization

### 1. Require Login
```php
/**
 * Require user to be logged in, redirect if not
 * @param string|null $redirect_url URL to redirect to after login
 */
function require_login($redirect_url = null) {
    if (!is_logged_in()) {
        $_SESSION['redirect_after_login'] = $redirect_url ?? $_SERVER['REQUEST_URI'];
        header('Location: /login.php');
        exit();
    }
}
```

### 2. Require Admin
```php
/**
 * Require admin privileges, redirect if not admin
 */
function require_admin() {
    require_login();
    
    if (!is_admin()) {
        set_flash_message('error', 'Unauthorized access');
        header('Location: /');
        exit();
    }
}
```

## CSRF Protection

### 1. Generate CSRF Token
```php
/**
 * Generate and store CSRF token
 * @param string $form_name Form identifier
 * @return string Token
 */
function generate_csrf_token($form_name = 'default') {
    if (!isset($_SESSION['csrf_tokens'])) {
        $_SESSION['csrf_tokens'] = [];
    }
    
    if (empty($_SESSION['csrf_tokens'][$form_name])) {
        $_SESSION['csrf_tokens'][$form_name] = [
            'token' => bin2hex(random_bytes(32)),
            'expires' => time() + 3600 // 1 hour
        ];
    }
    
    return $_SESSION['csrf_tokens'][$form_name]['token'];
}
```

### 2. Validate CSRF Token
```php
/**
 * Validate CSRF token
 * @param string $token Token to validate
 * @param string $form_name Form identifier
 * @return bool True if valid
 */
function validate_csrf_token($token, $form_name = 'default') {
    if (empty($token) || empty($_SESSION['csrf_tokens'][$form_name])) {
        return false;
    }
    
    $stored_token = $_SESSION['csrf_tokens'][$form_name];
    
    // Remove expired tokens
    if (time() > $stored_token['expires']) {
        unset($_SESSION['csrf_tokens'][$form_name]);
        return false;
    }
    
    // Timing attack safe comparison
    return hash_equals($stored_token['token'], $token);
}
```

## Input Validation

### 1. Email Validation
```php
/**
 * Validate email format
 * @param string $email Email to validate
 * @return bool True if valid
 */
function validate_email($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}
```

### 2. Output Sanitization
```php
/**
 * Sanitize output to prevent XSS
 * @param string $data Data to sanitize
 * @param bool $allow_html Whether to allow HTML
 * @return string Sanitized data
 */
function sanitize_output($data, $allow_html = false) {
    if (empty($data)) {
        return '';
    }
    
    if (is_array($data)) {
        return array_map('sanitize_output', $data);
    }
    
    $data = trim($data);
    
    if (!$allow_html) {
        $data = htmlspecialchars($data, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }
    
    return $data;
}
```

## Password Security

### 1. Password Hashing
```php
// Example from User model
public function create() {
    // ...
    $hashed_password = password_hash($this->password, PASSWORD_BCRYPT);
    // ...
}
```

### 2. Password Verification
```php
// Example from login process
if (password_verify($password, $user['password'])) {
    // Password is correct
}
```

## Security Headers

### 1. Set Security Headers
```php
// In your bootstrap or configuration file
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('X-XSS-Protection: 1; mode=block');
header('Content-Security-Policy: default-src \'self\'');
```

## Example Scenarios

### 1. Secure Form Submission
```php
// In form.php
$csrf_token = generate_csrf_token('contact_form');

// In form HTML
<form method="POST" action="/submit.php">
    <?php echo csrf_field('contact_form'); ?>
    <!-- form fields -->
    <input type="text" name="name">
    <button type="submit">Submit</button>
</form>

// In submit.php
require_csrf('contact_form');
// Process form data...
```

### 2. Protected Admin Area
```php
// In admin/dashboard.php
require_admin();
// Admin-only content...
```

### 3. Secure File Upload
```php
function handle_file_upload($file) {
    $allowed_types = ['image/jpeg', 'image/png', 'application/pdf'];
    $max_size = 5 * 1024 * 1024; // 5MB
    
    // Validate file type
    if (!in_array($file['type'], $allowed_types)) {
        throw new Exception('Invalid file type');
    }
    
    // Validate file size
    if ($file['size'] > $max_size) {
        throw new Exception('File too large');
    }
    
    // Generate secure filename
    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = bin2hex(random_bytes(16)) . '.' . $extension;
    $destination = '/path/to/uploads/' . $filename;
    
    // Move uploaded file
    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        throw new Exception('Failed to move uploaded file');
    }
    
    return $filename;
}
```

## Best Practices

### 1. Session Management
- Always use secure session settings
- Regenerate session ID after login
- Set appropriate session timeouts
- Destroy sessions on logout

### 2. Password Security
- Use strong hashing (bcrypt)
- Enforce password policies
- Never store plaintext passwords
- Implement account lockout

### 3. CSRF Protection
- Use tokens for all state-changing requests
- Implement token expiration
- Use different tokens for different forms

### 4. Input Validation
- Validate all user input
- Use prepared statements for database queries
- Sanitize output to prevent XSS

### 5. Secure File Handling
- Validate file types and sizes
- Use secure filenames
- Store files outside web root if possible

## Troubleshooting

### Common Issues
1. **Session Not Persisting**
   - Check session cookie settings
   - Verify session storage permissions
   - Ensure session_start() is called before output

2. **CSRF Token Mismatch**
   - Check token expiration
   - Verify token is being sent correctly
   - Ensure session is not being regenerated after token creation

3. **Login Issues**
   - Verify password hashing
   - Check session configuration
   - Look for PHP errors in logs

### Debugging Tips
```php
// Check session status
var_dump(session_status());

// View session data
var_dump($_SESSION);

// Check CSRF tokens
var_dump($_SESSION['csrf_tokens'] ?? 'No CSRF tokens');

// Check headers
var_dump(headers_list());
```

## Security Headers Reference

| Header | Purpose | Example |
|--------|---------|---------|
| X-Content-Type-Options | Prevent MIME type sniffing | `nosniff` |
| X-Frame-Options | Prevent clickjacking | `DENY` |
| X-XSS-Protection | Enable XSS filter | `1; mode=block` |
| Content-Security-Policy | Control resource loading | `default-src 'self'` |
| Strict-Transport-Security | Enforce HTTPS | `max-age=31536000; includeSubDomains` |

## Conclusion

The BookSwap application implements comprehensive security measures to protect against common web vulnerabilities. By following the patterns and best practices outlined in this document, you can ensure a secure application environment.
