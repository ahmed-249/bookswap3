# Session Management in BookSwap

## Table of Contents
1. [Session Lifecycle](#session-lifecycle)
2. [Key Session Functions](#key-session-functions)
3. [Security Features](#security-features)
4. [Example Scenario: User Login Flow](#example-scenario-user-login-flow)
5. [CSRF Protection](#csrf-protection)
6. [Flash Messages](#flash-messages)
7. [Best Practices](#best-practices)
8. [Troubleshooting](#troubleshooting)

## Session Lifecycle

### 1. Initialization
When a user first visits the site, the session is initialized with secure defaults:

```php
// In includes/auth.php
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

### 2. Authentication
After successful login, user data is stored in the session:

```php
// After successful authentication
$_SESSION['user_id'] = $user->id;
$_SESSION['username'] = $user->username;
$_SESSION['is_admin'] = $user->is_admin;
$_SESSION['last_activity'] = time();
```

### 3. Termination
Sessions are destroyed on logout or expiration:

```php
function destroy_user_session() {
    // Unset all session variables
    $_SESSION = [];
    
    // Delete the session cookie
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    
    // Destroy the session
    session_destroy();
}
```

## Key Session Functions

### 1. `ensure_session_started()`
Ensures a session is started if one isn't already active.

### 2. `is_logged_in()`
Checks if a user is logged in.

### 3. `is_admin()`
Verifies if the current user has admin privileges.

### 4. `require_login()`
Redirects to login page if user is not authenticated.

### 5. `require_admin()`
Restricts access to admin-only pages.

## Security Features

### 1. Session Regeneration
- Session ID is regenerated:
  - On first session creation
  - Every 30 minutes
  - After privilege level changes

### 2. Secure Cookie Settings
- HttpOnly flag
- Secure flag (HTTPS only)
- SameSite=Lax policy
- Limited lifetime

### 3. Session Fixation Protection
- Regenerates session ID on login
- Invalidates old session data

## Example Scenario: User Login Flow

### 1. User Accesses Login Page
```php
// login.php
require_once 'includes/auth.php';
ensure_session_started();
redirect_if_logged_in();
```

### 2. Form Submission
```php
// login.php (continued)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf(); // Verify CSRF token
    
    // Validate credentials
    $user = authenticate_user($_POST['email'], $_POST['password']);
    
    if ($user) {
        // Start new session
        session_regenerate_id(true);
        
        // Store user data
        $_SESSION['user_id'] = $user->id;
        $_SESSION['username'] = $user->username;
        $_SESSION['is_admin'] = $user->is_admin;
        $_SESSION['last_activity'] = time();
        
        // Set success message
        set_flash_message('success', 'تم تسجيل الدخول بنجاح!');
        
        // Redirect to intended page or home
        $redirect_url = $_SESSION['redirect_url'] ?? '/';
        unset($_SESSION['redirect_url']);
        header('Location: ' . $redirect_url);
        exit;
    } else {
        set_flash_message('error', 'بيانات الدخول غير صحيحة');
    }
}
```

### 3. Accessing Protected Pages
```php
// dashboard.php
require_once 'includes/auth.php';
ensure_session_started();
require_login();

// Page content...
```

## CSRF Protection

### 1. Generate CSRF Token
```php
function generate_csrf_token($form_name = 'default') {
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
function validate_csrf_token($token, $form_name = 'default') {
    if (empty($_SESSION['csrf_tokens'][$form_name])) {
        return false;
    }
    
    $stored = $_SESSION['csrf_tokens'][$form_name];
    
    // Remove expired token
    if ($stored['expires'] < time()) {
        unset($_SESSION['csrf_tokens'][$form_name]);
        return false;
    }
    
    // Validate token
    return hash_equals($stored['token'], $token);
}
```

## Flash Messages

### 1. Setting Flash Messages
```php
set_flash_message('success', 'تم تحديث الملف الشخصي بنجاح');
set_flash_message('error', 'حدث خطأ أثناء الحفظ');
```

### 2. Displaying Flash Messages
```php
// In your template
$messages = get_flash_messages();
foreach ($messages as $message) {
    echo "<div class='alert alert-{$message['type']}'>";
    echo htmlspecialchars($message['message']);
    echo "</div>";
}
```

## Best Practices

1. **Always Use `ensure_session_started()`**
   - Never call `session_start()` directly
   - Ensures consistent session configuration

2. **Validate Session Data**
   - Always validate session data before use
   - Don't trust data from `$_SESSION` without validation

3. **Regenerate Session ID**
   - On login/logout
   - When privilege levels change
   - Periodically for sensitive operations

4. **Set Appropriate Timeouts**
   - Session lifetime: 30 days
   - CSRF token lifetime: 1 hour
   - Session inactivity timeout: 30 minutes

## Troubleshooting

### Common Issues

1. **Session Not Persisting**
   - Verify cookie settings
   - Check PHP session.save_path permissions
   - Ensure session_start() is called before any output

2. **CSRF Token Mismatch**
   - Verify form includes the CSRF token
   - Check token expiration time
   - Ensure proper form submission method (POST)

3. **Session Hijacking**
   - Verify secure cookie settings
   - Check for proper session regeneration
   - Ensure HTTPS is enforced in production

### Debugging Tips

1. Check session status:
   ```php
   echo 'Session status: ' . session_status() . "\n";
   echo 'Session ID: ' . session_id() . "\n";
   echo '<pre>'; print_r($_SESSION); echo '</pre>';
   ```

2. Verify cookie settings:
   ```php
   print_r(session_get_cookie_params());
   ```

3. Check PHP error logs for session-related errors
