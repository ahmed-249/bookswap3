# BookSwap Authentication System Documentation

## Table of Contents
1. [Introduction](#introduction)
2. [Authentication Flow](#authentication-flow)
3. [Session Management](#session-management)
4. [Password Security](#password-security)
5. [CSRF Protection](#csrf-protection)
6. [Rate Limiting](#rate-limiting)
7. [Remember Me Functionality](#remember-me-functionality)
8. [Password Reset Process](#password-reset-process)
9. [Security Headers](#security-headers)
10. [Error Handling](#error-handling)
11. [Database Schema](#database-schema)
12. [API Reference](#api-reference)
13. [Testing Scenarios](#testing-scenarios)
14. [Common Issues](#common-issues)
15. [Future Enhancements](#future-enhancements)

## Introduction

The BookSwap authentication system is designed to provide secure and reliable user authentication while maintaining a good user experience. This document provides a comprehensive overview of the authentication process, security measures, and implementation details.

## Authentication Flow

### 1. Login Process

#### 1.1 Initial Request
- User visits the login page (`/login.php`)
- System checks if user is already logged in via `is_logged_in()`
- If logged in, redirects to home page or intended URL

#### 1.2 Form Submission
- User submits login form with email and password
- Client-side validation occurs first
- Form is submitted via POST to `/login.php`

#### 1.3 Server-Side Processing
```php
// 1. Validate CSRF token
if (!isset($_POST['csrf_token']) || !validate_csrf_token($_POST['csrf_token'])) {
    // Handle invalid CSRF token
}

// 2. Validate email format
if (empty(trim($_POST["email"])) || !filter_var($_POST["email"], FILTER_VALIDATE_EMAIL)) {
    $email_err = "البريد الإلكتروني غير صحيح.";
}

// 3. Check password
if (empty(trim($_POST["password"]))) {
    $password_err = "الرجاء إدخال كلمة المرور.";
}

// 4. Check rate limiting
if ($attempt['blocked_until'] > time()) {
    $login_err = 'تم حظر تسجيل الدخول مؤقتاً بسبب محاولات فاشلة متكررة.';
}

// 5. Verify credentials
if (empty($email_err) && empty($password_err)) {
    $user = new User($db);
    $user->email = $email;
    
    if ($user->emailExists() && password_verify($password, $user->password)) {
        // Login successful
        $_SESSION["user_id"] = $user->id;
        $_SESSION["username"] = $user->username;
        $_SESSION["is_admin"] = $user->is_admin;
        $_SESSION["city_id"] = $user->city_id;
        
        // Handle "Remember Me" if checked
        if (isset($_POST['remember_me'])) {
            $token = bin2hex(random_bytes(32));
            $user->createRememberToken($user->id, $token);
            setcookie('remember_token', $token, time() + (86400 * 30), "/", "", true, true);
        }
        
        // Redirect to intended URL or home page
        header("Location: " . ($_SESSION['redirect_url'] ?? 'index.php'));
        exit();
    } else {
        // Handle failed login
        $login_err = "البريد الإلكتروني أو كلمة المرور غير صحيحة.";
    }
}
```

## Session Management

### 1. Session Initialization
```php
function init_secure_session() {
    if (session_status() === PHP_SESSION_NONE) {
        $cookie_params = [
            'lifetime' => 86400 * 30, // 30 days
            'path' => '/',
            'domain' => '',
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
        
        // Set security headers
        if (!headers_sent()) {
            header('X-Content-Type-Options: nosniff');
            header('X-Frame-Options: DENY');
            header('X-XSS-Protection: 1; mode=block');
        }
    }
}
```

### 2. Session Validation
```php
function is_logged_in() {
    // Check session
    if (isset($_SESSION['user_id']) && !empty($_SESSION['user_id'])) {
        return true;
    }
    
    // Check remember me cookie
    if (isset($_COOKIE['remember_token'])) {
        $user = new User($db);
        $user_id = $user->validateRememberToken($_COOKIE['remember_token']);
        
        if ($user_id) {
            // Log the user in
            $user->getById($user_id);
            $_SESSION['user_id'] = $user->id;
            $_SESSION['username'] = $user->username;
            $_SESSION['is_admin'] = $user->is_admin;
            $_SESSION['city_id'] = $user->city_id;
            return true;
        }
    }
    
    return false;
}
```

## Password Security

### 1. Password Hashing
```php
// When creating/updating password
$hashed_password = password_hash($password, PASSWORD_BCRYPT);

// When verifying password
if (password_verify($password, $hashed_password_from_db)) {
    // Password is correct
}
```

### 2. Password Requirements
- Minimum 8 characters
- At least one uppercase letter
- At least one lowercase letter
- At least one number
- At least one special character

## CSRF Protection

### 1. Token Generation
```php
function generate_csrf_token($form_name = 'default') {
    if (empty($_SESSION['csrf_tokens'][$form_name])) {
        $_SESSION['csrf_tokens'][$form_name] = [
            'token' => bin2hex(random_bytes(32)),
            'expires' => time() + 3600 // 1 hour expiration
        ];
    }
    return $_SESSION['csrf_tokens'][$form_name]['token'];
}
```

### 2. Token Validation
```php
function validate_csrf_token($token, $form_name = 'default') {
    if (empty($_SESSION['csrf_tokens'][$form_name])) {
        return false;
    }
    
    $stored_token = $_SESSION['csrf_tokens'][$form_name];
    
    // Remove expired tokens
    if ($stored_token['expires'] < time()) {
        unset($_SESSION['csrf_tokens'][$form_name]);
        return false;
    }
    
    // Validate token
    if (hash_equals($stored_token['token'], $token)) {
        // Token is valid, consume it
        unset($_SESSION['csrf_tokens'][$form_name]);
        return true;
    }
    
    return false;
}
```

## Rate Limiting

### 1. Login Attempt Tracking
```php
// Track failed login attempts
if (!isset($_SESSION['login_attempts'])) {
    $_SESSION['login_attempts'] = [];
}

$ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';

if (!isset($_SESSION['login_attempts'][$ip])) {
    $_SESSION['login_attempts'][$ip] = [
        'count' => 0,
        'last' => 0,
        'blocked_until' => 0
    ];
}

$attempt = &$_SESSION['login_attempts'][$ip];

// Check if blocked
if ($attempt['blocked_until'] > time()) {
    $login_err = 'تم حظر تسجيل الدخول مؤقتاً بسبب محاولات فاشلة متكررة.';
} else {
    // Process login attempt
    if (/* login failed */) {
        $attempt['count']++;
        $attempt['last'] = time();
        
        // Block after 5 failed attempts
        if ($attempt['count'] >= 5) {
            $attempt['blocked_until'] = time() + (15 * 60); // 15 minutes
        }
    } else {
        // Reset on successful login
        $attempt = ['count' => 0, 'last' => 0, 'blocked_until' => 0];
    }
}
```

## Remember Me Functionality

### 1. Token Creation
```php
public function createRememberToken($user_id, $token, $expiry_days = 30, $user_agent = null, $ip_address = null) {
    $expires_at = date('Y-m-d H:i:s', strtotime("+{$expiry_days} days"));
    
    $query = "INSERT INTO remember_tokens 
             (user_id, token, expires_at, user_agent, ip_address) 
             VALUES (:user_id, :token, :expires_at, :user_agent, :ip_address)";
    
    $stmt = $this->conn->prepare($query);
    
    // Bind values
    $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
    $stmt->bindParam(':token', $token);
    $stmt->bindParam(':expires_at', $expires_at);
    $stmt->bindParam(':user_agent', $user_agent);
    $stmt->bindParam(':ip_address', $ip_address);
    
    return $stmt->execute();
}
```

## Password Reset Process

### 1. Request Reset
1. User enters email on password reset page
2. System generates a reset token and sends email

### 2. Process Reset
1. User clicks link in email
2. System validates token
3. User enters new password
4. System updates password and invalidates token

## Security Headers
```php
// Set security headers
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('X-XSS-Protection: 1; mode=block');
header('Content-Security-Policy: default-src \'self\'');
header('Referrer-Policy: strict-origin-when-cross-origin');
```

## Error Handling

### 1. Login Errors
- Invalid credentials
- Account locked
- CSRF token mismatch
- Session expiration

### 2. Logging
```php
function log_error($message, $context = []) {
    $log_entry = sprintf(
        "[%s] %s %s\n",
        date('Y-m-d H:i:s'),
        $message,
        json_encode($context, JSON_PRETTY_PRINT)
    );
    
    error_log($log_entry, 3, __DIR__ . '/../logs/auth_errors.log');
}
```

## Database Schema

### 1. Users Table
```sql
CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `city_id` int(11) DEFAULT NULL,
  `profile_image` varchar(255) DEFAULT NULL,
  `is_admin` tinyint(1) DEFAULT 0,
  `is_active` tinyint(1) DEFAULT 1,
  `safety_disclaimer_acknowledged_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`),
  KEY `city_id` (`city_id`),
  CONSTRAINT `users_ibfk_1` FOREIGN KEY (`city_id`) REFERENCES `cities` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

### 2. Remember Tokens Table
```sql
CREATE TABLE `remember_tokens` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `token` varchar(255) NOT NULL,
  `expires_at` datetime NOT NULL,
  `user_agent` varchar(255) DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `token` (`token`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `remember_tokens_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

## API Reference

### 1. Login Endpoint
- **URL**: `/api/login`
- **Method**: `POST`
- **Content-Type**: `application/x-www-form-urlencoded`
- **Parameters**:
  - `email`: User's email
  - `password`: User's password
  - `remember_me`: (optional) Boolean
  - `csrf_token`: CSRF token

### 2. Logout Endpoint
- **URL**: `/api/logout`
- **Method**: `POST`
- **Content-Type**: `application/x-www-form-urlencoded`
- **Parameters**:
  - `csrf_token`: CSRF token

## Testing Scenarios

### 1. Successful Login
1. Enter valid credentials
2. Verify session is created
3. Verify redirect to intended URL

### 2. Failed Login
1. Enter invalid credentials
2. Verify error message
3. Verify failed attempt is logged

### 3. Rate Limiting
1. Make 5 failed login attempts
2. Verify account is locked for 15 minutes
3. Verify correct error message is shown

## Common Issues

### 1. Session Not Persisting
- Verify session configuration
- Check cookie settings
- Ensure session directory is writable

### 2. CSRF Token Mismatch
- Verify token generation and validation
- Check session handling
- Ensure forms include CSRF token

## Future Enhancements

### 1. Multi-Factor Authentication
- Implement TOTP support
- Add SMS verification
- Support for hardware tokens

### 2. Account Lockout
- Implement account lockout after multiple failed attempts
- Add account recovery options
- Admin notification for suspicious activity

### 3. Security Enhancements
- Implement password strength meter
- Add password history
- Support for passwordless authentication

### 4. Session Management
- View active sessions
- Remote session termination
- Session timeout warnings
