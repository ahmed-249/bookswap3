# User Management in BookSwap

## Table of Contents
1. [Introduction](#introduction)
2. [User Model Properties](#user-model-properties)
3. [Core User Functions](#core-user-functions)
4. [Authentication & Security](#authentication--security)
5. [Password Management](#password-management)
6. [Profile Management](#profile-management)
7. [Remember Me Functionality](#remember-me-functionality)
8. [Password Reset Flow](#password-reset-flow)
9. [Example Scenarios](#example-scenarios)
10. [Best Practices](#best-practices)

## Introduction

The `User` class in BookSwap is responsible for all user-related operations including authentication, profile management, and security features. This document provides a comprehensive guide to the User model's functionality.

## User Model Properties

| Property | Type | Description |
|----------|------|-------------|
| `$id` | int | Unique user identifier |
| `$username` | string | User's login name |
| `$password` | string | Hashed password |
| `$email` | string | User's email address |
| `$phone` | string | User's phone number |
| `$city_id` | int | Reference to user's city |
| `$profile_image` | string | Path to profile image |
| `$is_admin` | bool | Admin status flag |
| `$is_active` | bool | Account active status |
| `$created_at` | datetime | Account creation timestamp |
| `$updated_at` | datetime | Last update timestamp |
| `$safety_disclaimer_acknowledged_at` | datetime | When user accepted terms |
| `$city_name` | string | Name of user's city |
| `$state_name` | string | Name of user's state |
| `$books_count` | int | Number of books user has listed |

## Core User Functions

### 1. User Creation
```php
/**
 * Create a new user account
 * @return bool True on success, false on failure
 */
public function create()
```

### 2. User Retrieval
```php
/**
 * Get user by ID with related data
 * @param int $id User ID
 * @return bool True if user found, false otherwise
 */
public function getById($id)

/**
 * Check if email exists in the system
 * @return bool True if email exists, false otherwise
 */
public function emailExists()
```

## Authentication & Security

### 1. Session Management
```php
// In auth.php
function init_secure_session()
function is_logged_in()
function require_login()
function is_admin()
function require_admin()
function destroy_user_session()
```

### 2. CSRF Protection
```php
// In auth.php
function generate_csrf_token($form_name = 'default')
function validate_csrf_token($token, $form_name = 'default')
function csrf_field($form_name = 'default')
function verify_csrf($form_name = 'default')
```

## Password Management

### 1. Password Update
```php
/**
 * Update user's password
 * @param string $new_password New plaintext password
 * @return bool True on success, false on failure
 */
public function updatePassword($new_password)
```

### 2. Password Reset
```php
// Create password reset token
public function createPasswordResetToken($email, $token)

// Validate password reset token
public function validatePasswordResetToken($token)

// Delete used reset token
public function deletePasswordResetToken($token)
```

## Profile Management

### 1. Update Profile
```php
/**
 * Update user profile information
 * @return bool True on success, false on failure
 */
public function update()
```

### 2. Profile Image
```php
/**
 * Update user's profile image
 * @param string $image_path Path to the uploaded image
 * @return bool True on success, false on failure
 */
public function updateProfileImage($image_path)
```

## Remember Me Functionality

### 1. Token Management
```php
// Create remember token
public function createRememberToken($user_id, $token, $expiry_days = 30, $user_agent = null, $ip_address = null)

// Validate remember token
public function validateRememberToken($token)

// Delete specific remember token
public function deleteRememberToken($token)

// Delete all user's remember tokens
public function deleteAllRememberTokens($user_id)
```

## Password Reset Flow

1. **Request Reset**
   - User enters email on password reset form
   - System generates token and sends reset email
   ```php
   $token = bin2hex(random_bytes(32));
   $user->createPasswordResetToken($email, $token);
   send_reset_email($email, $token);
   ```

2. **Process Reset**
   - User clicks reset link with token
   - System validates token and shows password form
   ```php
   $email = $user->validatePasswordResetToken($token);
   if ($email) {
       // Show password reset form
   }
   ```

3. **Complete Reset**
   - User submits new password
   - System updates password and invalidates token
   ```php
   if ($user->updatePassword($new_password)) {
       $user->deletePasswordResetToken($token);
   }
   ```

## Example Scenarios

### 1. User Registration
```php
// Create new user
$user = new User($db);
$user->username = 'newuser';
$user->password = 'securepassword123';
$user->email = 'user@example.com';
$user->phone = '1234567890';
$user->city_id = 1;
$user->is_admin = false;

if ($user->create()) {
    // Registration successful
    $_SESSION['user_id'] = $user->id;
    redirect('dashboard.php');
}
```

### 2. User Login with Remember Me
```php
// Check credentials
if ($user->emailExists() && password_verify($password, $user->password)) {
    // Set session
    $_SESSION['user_id'] = $user->id;
    
    // Set remember me cookie if requested
    if ($remember_me) {
        $token = bin2hex(random_bytes(32));
        $user->createRememberToken($user->id, $token);
        setcookie('remember_token', $token, time() + (86400 * 30), '/', '', true, true);
    }
    
    redirect('dashboard.php');
}
```

### 3. Update Profile with Image Upload
```php
// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user = new User($db);
    $user->id = $_SESSION['user_id'];
    $user->username = $_POST['username'];
    $user->email = $_POST['email'];
    $user->phone = $_POST['phone'];
    $user->city_id = $_POST['city_id'];
    
    // Handle file upload
    if (isset($_FILES['profile_image'])) {
        $upload_dir = 'uploads/profiles/';
        $file_name = uniqid() . '_' . basename($_FILES['profile_image']['name']);
        $target_file = $upload_dir . $file_name;
        
        if (move_uploaded_file($_FILES['profile_image']['tmp_name'], $target_file)) {
            $user->updateProfileImage($target_file);
        }
    }
    
    if ($user->update()) {
        set_flash_message('success', 'تم تحديث الملف الشخصي بنجاح');
    } else {
        set_flash_message('error', 'حدث خطأ أثناء تحديث الملف الشخصي');
    }
    
    redirect('profile.php');
}
```

## Best Practices

### 1. Password Security
- Always use `password_hash()` with PASSWORD_BCRYPT
- Never store plaintext passwords
- Implement password strength requirements
- Enforce password changes periodically

### 2. Session Security
- Use secure session configuration
- Regenerate session ID after login
- Implement session timeout
- Set secure cookie attributes

### 3. Input Validation
- Always validate and sanitize user input
- Use prepared statements for database queries
- Implement CSRF protection for all forms
- Validate file uploads properly

### 4. Error Handling
- Log errors securely
- Show user-friendly error messages
- Don't leak sensitive information in error messages

### 5. Performance
- Use transactions for multiple related operations
- Optimize database queries
- Cache frequently accessed user data
- Clean up expired tokens and sessions

## Security Considerations

1. **SQL Injection**
   - Always use prepared statements
   - Never concatenate user input into SQL queries

2. **XSS Prevention**
   - Use `htmlspecialchars()` when outputting user content
   - Set Content Security Policy headers

3. **CSRF Protection**
   - Include CSRF tokens in all forms
   - Validate tokens on form submission

4. **Session Security**
   - Use secure and HttpOnly cookies
   - Implement proper session timeout
   - Regenerate session ID on privilege changes

5. **Password Security**
   - Enforce strong password policies
   - Use proper password hashing
   - Implement account lockout after failed attempts

## Troubleshooting

### Common Issues
1. **Login Fails**
   - Verify password hashing matches
   - Check if account is active
   - Verify session configuration

2. **Token Validation Fails**
   - Check token expiration
   - Verify token storage in session
   - Ensure proper token transmission

3. **Session Issues**
   - Verify session_start() is called
   - Check cookie settings
   - Verify session storage permissions

### Debugging Tips
```php
// Check if user is logged in
var_dump(is_logged_in());

// View current user data
var_dump($_SESSION['user'] ?? 'No user data');

// Check session configuration
var_dump(session_get_cookie_params());

// Check CSRF token
var_dump($_SESSION['csrf_tokens'] ?? 'No CSRF tokens');
```

## Conclusion

The User model in BookSwap provides a robust set of features for user management, authentication, and security. By following the patterns and best practices outlined in this document, you can ensure a secure and reliable user experience in your application.
