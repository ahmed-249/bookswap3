# BookSwap User Registration Process

## Table of Contents
1. [Introduction](#introduction)
2. [Registration Flow Overview](#registration-flow-overview)
3. [Pre-Registration Checks](#pre-registration-checks)
4. [Registration Form Structure](#registration-form-structure)
5. [Client-Side Validation](#client-side-validation)
6. [Server-Side Processing](#server-side-processing)
7. [Database Operations](#database-operations)
8. [Security Measures](#security-measures)
9. [Error Handling](#error-handling)
10. [Post-Registration Flow](#post-registration-flow)
11. [Security Considerations](#security-considerations)
12. [Performance Optimizations](#performance-optimizations)
13. [Testing Scenarios](#testing-scenarios)
14. [Common Issues and Solutions](#common-issues-and-solutions)
15. [API Reference](#api-reference)

## Introduction

The user registration process in BookSwap is a critical component that ensures secure and efficient onboarding of new users. This document provides a comprehensive, line-by-line explanation of how the system creates a new user, covering all aspects from form submission to database storage and beyond.

## Registration Flow Overview

1. **Initial Access**: User navigates to the registration page
2. **Pre-registration Checks**: System verifies if registration is enabled
3. **Form Display**: Registration form is presented to the user
4. **Form Submission**: User submits registration details
5. **Client-Side Validation**: Basic validation occurs in the browser
6. **Server-Side Processing**: Comprehensive validation and processing
7. **Database Operations**: User record creation and related operations
8. **Response Handling**: Success/error messages and redirects
9. **Post-Registration Actions**: Welcome email, session initialization, etc.

## Pre-Registration Checks

### 1. Registration Feature Flag
```php
if (!is_feature_enabled('enable_registration')) {
    http_response_code(403);
    // Display registration disabled message
    exit();
}
```
- Checks if registration is enabled via a feature flag
- Returns 403 Forbidden if registration is disabled
- Displays a user-friendly message

### 2. Session Initialization
```php
require_once 'includes/auth.php';
require_once 'includes/functions.php';
require_once 'includes/db.php';
require_once 'models/User.php';
ensure_session_started();
redirect_if_logged_in();
```
- Includes necessary dependencies
- Ensures session is started
- Redirects already logged-in users

### 3. Rate Limiting and Brute Force Protection
```php
$ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
if (!isset($_SESSION['register_attempts'])) {
    $_SESSION['register_attempts'] = [];
}
if (!isset($_SESSION['register_attempts'][$ip])) {
    $_SESSION['register_attempts'][$ip] = ['count' => 0, 'last' => 0, 'blocked_until' => 0];
}
$attempt = &$_SESSION['register_attempts'][$ip];
if ($attempt['blocked_until'] > time()) {
    die('تم حظر التسجيل مؤقتاً بسبب محاولات متكررة. الرجاء المحاولة بعد 15 دقيقة.');
}
```
- Tracks registration attempts per IP address
- Implements a sliding window for rate limiting
- Blocks IPs after 5 failed attempts for 15 minutes
- Prevents brute force and denial of service attacks

## Registration Form Structure

The registration form collects the following information:

1. **Username**
   - Required field
   - Minimum 3 characters
   - Must be unique

2. **Email Address**
   - Required field
   - Must be a valid email format
   - Must be unique

3. **Phone Number**
   - Required field
   - Validates Sudanese phone number format
   - Supports multiple input formats (e.g., 0912345678, +24912345678, 0024912345678)
   - Normalizes to local format (0912345678)

4. **Password**
   - Required field
   - Minimum 8 characters
   - Must include:
     - At least one uppercase letter
     - At least one lowercase letter
     - At least one number
     - At least one special character

5. **Confirm Password**
   - Must match the password field

6. **Location**
   - State (required)
   - City (required)
   - Dynamically populated based on selected state

## Client-Side Validation

### 1. Form Validation
```javascript
function validateForm() {
    let isValid = true;
    // Validate username
    if (username.value.length < 3) {
        showError('username', 'يجب أن يكون اسم المستخدم 3 أحرف على الأقل');
        isValid = false;
    }
    // Validate email format
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email.value)) {
        showError('email', 'البريد الإلكتروني غير صالح');
        isValid = false;
    }
    // Validate password strength
    if (!/(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[^a-zA-Z0-9]).{8,}/.test(password.value)) {
        showError('password', 'يجب أن تحتوي كلمة المرور على 8 أحرف على الأقل وتشمل حرف كبير وصغير ورقم ورمز');
        isValid = false;
    }
    // Validate password match
    if (password.value !== confirm_password.value) {
        showError('confirm_password', 'كلمتا المرور غير متطابقتين');
        isValid = false;
    }
    // Validate city selection
    if (!city_id.value) {
        showError('city_id', 'الرجاء اختيار المدينة');
        isValid = false;
    }
    return isValid;
}
```

### 2. Dynamic City Loading
```javascript
function loadCities(stateId) {
    if (!stateId) {
        citySelect.innerHTML = '<option value="">اختر المدينة</option>';
        return;
    }
    
    // Show loading state
    citySelect.disabled = true;
    const currentValue = citySelect.value;
    citySelect.innerHTML = '<option value="">جاري التحميل...</option>';
    
    // Fetch cities via AJAX
    fetch('api/get_cities.php?state_id=' + stateId)
        .then(response => response.json())
        .then(data => {
            let options = '<option value="">اختر المدينة</option>';
            data.forEach(city => {
                options += `<option value="${city.id}" ${city.id == currentValue ? 'selected' : ''}>${city.name}</option>`;
            });
            citySelect.innerHTML = options;
            citySelect.disabled = false;
        })
        .catch(error => {
            console.error('Error loading cities:', error);
            citySelect.innerHTML = '<option value="">خطأ في تحميل المدن</option>';
        });
}
```

## Server-Side Processing

### 1. CSRF Protection
```php
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // CSRF Token Validation
    if (!isset($_POST['csrf_token']) || !validate_csrf_token($_POST['csrf_token'])) {
        die('Invalid CSRF token');
    }
    // ... rest of the code
}
```

### 2. Input Validation

#### Username Validation
```php
if (empty(trim($_POST["username"]))) {
    $username_err = "الرجاء إدخال اسم المستخدم.";
} else {
    $username = trim($_POST["username"]);
    // Check if username already exists
    $user = new User($db);
    $user->username = $username;
    if ($user->usernameExists()) {
        $username_err = "اسم المستخدم مسجل مسبقاً.";
    }
}
```

#### Email Validation
```php
if (empty(trim($_POST["email"]))) {
    $email_err = "الرجاء إدخال البريد الإلكتروني.";
} else {
    $email = filter_var(trim($_POST["email"]), FILTER_SANITIZE_EMAIL);
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $email_err = "البريد الإلكتروني غير صالح.";
    } else {
        // Check if email already exists
        $user = new User($db);
        $user->email = $email;
        if ($user->emailExists()) {
            $email_err = "البريد الإلكتروني مسجل مسبقاً.";
        }
    }
}
```

#### Phone Number Validation
```php
if (empty(trim($_POST["phone"]))) {
    $phone_err = "الرجاء إدخال رقم الهاتف.";
} else {
    $phone = trim($_POST["phone"]);
    // Normalize phone number
    $phone = preg_replace('/[^0-9+]/', '', $phone);
    
    // Handle different formats (00249, +249, 09)
    if (str_starts_with($phone, '00249')) {
        $phone = '0' . substr($phone, 5);
    } elseif (str_starts_with($phone, '+249')) {
        $phone = '0' . substr($phone, 4);
    }
    
    // Validate Sudanese phone number format
    if (!preg_match("/^(09|01)[0-9]{8}$/", $phone)) {
        $phone_err = "رقم الهاتف غير صالح. الرجاء إدخال رقم سوداني صحيح (مثال: 0912345678 أو +24912345678)";
    }
}
```

#### Password Validation
```php
if (empty(trim($_POST["password"]))) {
    $password_err = "الرجاء إدخال كلمة المرور.";
} elseif (strlen(trim($_POST["password"])) < 8 ||
          !preg_match('/[A-Z]/', $_POST["password"]) ||
          !preg_match('/[a-z]/', $_POST["password"]) ||
          !preg_match('/[0-9]/', $_POST["password"]) ||
          !preg_match('/[^a-zA-Z0-9]/', $_POST["password"])) {
    $password_err = "يجب أن تتكون كلمة المرور من 8 أحرف على الأقل وتحتوي على حرف كبير وحرف صغير ورقم ورمز خاص.";
} else {
    $password = trim($_POST["password"]);
}
```

#### Password Confirmation
```php
if (empty(trim($_POST["confirm_password"]))) {
    $confirm_password_err = "الرجاء تأكيد كلمة المرور.";
} else {
    $confirm_password = trim($_POST["confirm_password"]);
    if (empty($password_err) && ($password != $confirm_password)) {
        $confirm_password_err = "كلمتا المرور غير متطابقتين.";
    }
}
```

#### City Validation
```php
if (empty(trim($_POST["city_id"] ?? ''))) {
    $city_err = "الرجاء اختيار المدينة.";
} else {
    $city_id = (int)trim($_POST["city_id"]);
    // Verify city exists in the database
    $city = new City($db);
    $city->id = $city_id;
    if (!$city->readOne()) {
        $city_err = "المدينة المحددة غير صالحة.";
    }
}
```

## Database Operations

### 1. User Creation
```php
if (empty($username_err) && empty($email_err) && empty($phone_err) && 
    empty($password_err) && empty($confirm_password_err) && empty($city_err)) {
    
    // Initialize database connection
    $db = get_database_connection();
    
    // Create new user object
    $user = new User($db);
    
    // Set user properties
    $user->username = $username;
    $user->email = $email;
    $user->phone = $phone;
    $user->password = $password; // Will be hashed in create()
    $user->city_id = $city_id;
    $user->is_admin = 0; // Regular user by default
    $user->is_active = 1; // Active by default
    
    // Attempt to create user
    if ($user->create()) {
        // Registration successful
        
        // Log the registration
        log_activity($user->id, 'user', 'register', 'User registered successfully');
        
        // Send welcome email (in background)
        send_welcome_email($user->email, $user->username);
        
        // Set success message
        set_flash_message('success', 'تم التسجيل بنجاح! يمكنك الآن تسجيل الدخول.');
        
        // Redirect to login page
        header("Location: login.php");
        exit();
    } else {
        // Database error
        set_flash_message('danger', 'حدث خطأ ما. الرجاء المحاولة مرة أخرى لاحقاً.');
    }
}
```

### 2. User Model Create Method
```php
public function create() {
    // Prepare SQL query
    $query = "INSERT INTO " . $this->table_name . " 
              (username, password, email, phone, city_id, is_admin, is_active, created_at, updated_at) 
              VALUES 
              (:username, :password, :email, :phone, :city_id, :is_admin, :is_active, NOW(), NOW())";
    
    // Prepare statement
    $stmt = $this->conn->prepare($query);
    
    // Sanitize input
    $this->username = htmlspecialchars(strip_tags($this->username));
    $this->email = htmlspecialchars(strip_tags($this->email));
    $this->phone = htmlspecialchars(strip_tags($this->phone));
    $this->city_id = (int)$this->city_id;
    $this->is_admin = $this->is_admin ? 1 : 0;
    $this->is_active = $this->is_active ? 1 : 0;
    
    // Hash the password
    $hashed_password = password_hash($this->password, PASSWORD_BCRYPT);
    
    // Bind parameters
    $stmt->bindParam(":username", $this->username);
    $stmt->bindParam(":password", $hashed_password);
    $stmt->bindParam(":email", $this->email);
    $stmt->bindParam(":phone", $this->phone);
    $stmt->bindParam(":city_id", $this->city_id, PDO::PARAM_INT);
    $stmt->bindParam(":is_admin", $this->is_admin, PDO::PARAM_INT);
    $stmt->bindParam(":is_active", $this->is_active, PDO::PARAM_INT);
    
    // Execute query
    if ($stmt->execute()) {
        $this->id = $this->conn->lastInsertId();
        return true;
    }
    
    return false;
}
```

## Security Measures

### 1. Password Hashing
- Uses PHP's `password_hash()` with `PASSWORD_BCRYPT`
- Automatically generates and manages salts
- Future-proof against increasing computational power

### 2. CSRF Protection
- Generates and validates unique tokens for each form submission
- Prevents cross-site request forgery attacks
- Tokens expire after a set period

### 3. Input Sanitization
- All user input is sanitized before processing
- Uses prepared statements to prevent SQL injection
- HTML special characters are escaped

### 4. Rate Limiting
- Tracks registration attempts per IP
- Implements exponential backoff
- Locks out suspicious activity

### 5. Session Security
- Secure session configuration
- Session regeneration on privilege changes
- Session timeout after inactivity

## Error Handling

### 1. Form Error Display
```php
<div class="form-group mb-3">
    <label for="username">اسم المستخدم <span class="text-danger">*</span></label>
    <input type="text" name="username" class="form-control <?php echo (!empty($username_err)) ? 'is-invalid' : ''; ?>" 
           value="<?php echo htmlspecialchars($username); ?>">
    <span class="invalid-feedback"><?php echo $username_err; ?></span>
</div>
```

### 2. Logging
```php
function log_activity($user_id, $entity_type, $action, $details = '') {
    $db = get_database_connection();
    $query = "INSERT INTO activity_log (user_id, entity_type, action, details, ip_address, user_agent) 
              VALUES (:user_id, :entity_type, :action, :details, :ip_address, :user_agent)";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
    $stmt->bindParam(':entity_type', $entity_type);
    $stmt->bindParam(':action', $action);
    $stmt->bindParam(':details', $details);
    $stmt->bindValue(':ip_address', $_SERVER['REMOTE_ADDR'] ?? 'unknown');
    $stmt->bindValue(':user_agent', $_SERVER['HTTP_USER_AGENT'] ?? 'unknown');
    
    return $stmt->execute();
}
```

## Post-Registration Flow

### 1. Welcome Email
```php
function send_welcome_email($email, $username) {
    $to = $email;
    $subject = 'مرحباً بك في BookSwap';
    $message = "
    <html>
    <head>
        <title>مرحباً بك في BookSwap</title>
    </head>
    <body>
        <h2>مرحباً {$username}!</h2>
        <p>شكراً لتسجيلك في BookSwap. نتمنى لك تجربة ممتعة في تبادل الكتب مع مجتمعنا.</p>
        <p>يمكنك الآن تسجيل الدخول والبدء في استكشاف الكتب المتاحة.</p>
        <p>مع أطيب التمنيات،<br>فريق BookSwap</p>
    </body>
    </html>
    ";
    
    $headers = [
        'MIME-Version: 1.0',
        'Content-type: text/html; charset=utf-8',
        'From: BookSwap <noreply@bookswap.com>',
        'Reply-To: support@bookswap.com',
        'X-Mailer: PHP/' . phpversion()
    ];
    
    // Use a background process to send email
    execInBackground("php send_email.php \"$to\" \"$subject\" \"$message\"");
}
```

### 2. Background Email Processing
```php
function execInBackground($cmd) {
    if (substr(php_uname(), 0, 7) == "Windows") {
        pclose(popen("start /B " . $cmd, "r"));
    } else {
        exec($cmd . " > /dev/null &");
    }
}
```

## Performance Optimizations

### 1. Database Indexing
```sql
CREATE INDEX idx_users_email ON users(email);
CREATE INDEX idx_users_username ON users(username);
CREATE INDEX idx_users_phone ON users(phone);
```

### 2. Caching
- Caches city/state data
- Implements query result caching
- Uses opcode caching

### 3. Lazy Loading
- Loads related data on demand
- Implements pagination for large datasets

## Testing Scenarios

### 1. Successful Registration
1. Fill in all required fields with valid data
2. Submit the form
3. Verify user is created in the database
4. Check welcome email is sent
5. Verify redirect to login page

### 2. Duplicate Email
1. Register with an existing email
2. Verify appropriate error message is shown
3. Check no duplicate user is created

### 3. Weak Password
1. Try to register with a weak password
2. Verify password strength requirements are enforced
3. Check appropriate error message is shown

### 4. Rate Limiting
1. Attempt multiple registrations in quick succession
2. Verify rate limiting is enforced
3. Check IP is temporarily blocked after too many attempts

## Common Issues and Solutions

### 1. Email Delivery Failures
- **Issue**: Welcome emails not being delivered
- **Solution**: 
  - Check mail server configuration
  - Verify spam folder
  - Implement email queue system

### 2. Duplicate Usernames/Emails
- **Issue**: Users with same email/username being created
- **Solution**:
  - Add UNIQUE constraints in database
  - Implement proper error handling
  - Provide clear error messages

### 3. Slow Registration
- **Issue**: Registration process is slow
- **Solution**:
  - Optimize database queries
  - Implement caching
  - Move non-critical operations to background jobs

## API Reference

### Register User
- **Endpoint**: `POST /api/register`
- **Content-Type**: `application/json`
- **Request Body**:
  ```json
  {
    "username": "johndoe",
    "email": "john@example.com",
    "phone": "0912345678",
    "password": "SecurePass123!",
    "city_id": 1
  }
  ```
- **Success Response**:
  ```json
  {
    "success": true,
    "message": "تم التسجيل بنجاح",
    "user_id": 123
  }
  ```
- **Error Response**:
  ```json
  {
    "success": false,
    "error": {
      "code": "validation_error",
      "message": "Validation failed",
      "details": {
        "email": ["البريد الإلكتروني مسجل مسبقاً"]
      }
    }
  }
  ```

## Conclusion

The user registration process in BookSwap is designed with security, usability, and performance in mind. It implements multiple layers of validation, robust error handling, and follows security best practices to ensure a smooth and secure user onboarding experience.
