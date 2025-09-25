# BookSwap URL and Redirection System

This document explains how URL handling and redirection work in the BookSwap project, including base URL management, redirection functions, and security considerations.

## Table of Contents
1. [Base URL Management](#base-url-management)
2. [Redirection Functions](#redirection-functions)
3. [Authentication Flow](#authentication-flow)
4. [Security Considerations](#security-considerations)
5. [Example Scenarios](#example-scenarios)

## Base URL Management

### `get_base_url()` Function

Located in `includes/path_utils.php`, this function determines the application's base URL:

```php
function get_base_url($absolute = false) {
    if ($absolute) {
        $protocol = (defined('FORCE_HTTPS') && FORCE_HTTPS) ? 'https://' : 'http://';
        $host = $_SERVER['HTTP_HOST'];
        $script_name = dirname($_SERVER['SCRIPT_NAME']);
        $script_name = str_replace('/admin', '', $script_name);
        return rtrim($protocol . $host . $script_name, '/') . '/';
    } else {
        $script_name = dirname($_SERVER['SCRIPT_NAME']);
        $script_name = str_replace('/admin', '', $script_name);
        $base_url = rtrim($script_name, '/') . '/';
        return ($base_url === '//') ? '/' : $base_url;
    }
}
```

### Key Features:
- Supports both absolute and relative URLs
- Handles HTTPS enforcement via `FORCE_HTTPS` constant
- Removes `/admin` from the path when needed
- Ensures proper URL formatting with trailing slashes

## Redirection Functions

### 1. `redirect($url)`

A general-purpose redirect function with security checks:

```php
function redirect($url) {
    if (empty($url) || !filter_var($url, FILTER_VALIDATE_URL) && !preg_match('/^[a-zA-Z0-9\/\-_\.]+$/', $url)) {
        $url = '/';
    }
    header('Location: ' . $url);
    exit();
}
```

### 2. `require_login($redirect_url = null)`

Ensures user is authenticated, redirecting to login if not:

```php
function require_login($redirect_url = null) {
    if (!is_logged_in()) {
        $_SESSION['redirect_url'] = $redirect_url ?: $_SERVER['REQUEST_URI'];
        $_SESSION['error'] = 'يجب تسجيل الدخول للوصول إلى هذه الصفحة';
        $login_url = rtrim(BASE_URL, '/') . '/login.php';
        header('Location: ' . $login_url);
        exit();
    }
}
```

### 3. `redirect_if_logged_in($redirect_url = null)`

Redirects already-logged-in users from login/register pages:

```php
function redirect_if_logged_in($redirect_url = null) {
    if (is_logged_in()) {
        $url = $redirect_url ?: (is_admin() ? ADMIN_URL : rtrim(BASE_URL, '/'));
        header('Location: ' . $url);
        exit();
    }
}
```

## Authentication Flow

### Login Process:
1. User accesses a protected page
2. `require_login()` checks authentication
3. If not logged in:
   - Stores requested URL in `$_SESSION['redirect_url']`
   - Redirects to login page
4. After successful login:
   - User is redirected back to the original URL
   - Or to a default page if no redirect URL exists

## Security Considerations

1. **Open Redirect Protection**:
   - The `redirect()` function validates URLs to prevent open redirect attacks
   - Only allows relative URLs or properly formatted absolute URLs

2. **HTTPS Enforcement**:
   ```php
   if (defined('FORCE_HTTPS') && FORCE_HTTPS) {
       if (empty($_SERVER['HTTPS']) || $_SERVER['HTTPS'] === 'off') {
           $redirect = 'https://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'];
           header('Location: ' . $redirect);
           exit();
       }
   }
   ```

3. **Session Management**:
   - Redirect URLs are stored in the session
   - Session is properly started and validated
   - CSRF protection for forms

## Example Scenarios

### 1. Accessing a Protected Page
```php
// In book_edit.php
require_login();
// User will be redirected to login if not authenticated
// After login, returns to book_edit.php
```

### 2. Admin Area Access
```php
// In admin/dashboard.php
require_login();
if (!is_admin()) {
    set_flash_message('error', 'غير مصرح بالوصول');
    redirect(BASE_URL);
}
```

### 3. After Login Redirect
```php
// In login.php after successful authentication
if (isset($_SESSION['redirect_url'])) {
    $redirect_url = $_SESSION['redirect_url'];
    unset($_SESSION['redirect_url']);
    redirect($redirect_url);
} else {
    redirect('dashboard.php');
}
```

### 4. Form Submission Handling
```php
// After processing a form
if ($success) {
    set_flash_message('success', 'تم الحفظ بنجاح');
    redirect('books.php');
} else {
    set_flash_message('error', 'حدث خطأ أثناء الحفظ');
    redirect($_SERVER['HTTP_REFERER'] ?? 'index.php');
}
```

## Best Practices

1. Always use the provided `redirect()` function instead of direct `header('Location:')` calls
2. Store user-intended URLs before redirecting to login
3. Clear redirect URLs from session after use
4. Use absolute URLs for redirects when crossing subdomains
5. Always call `exit()` after `header('Location:')` to prevent further script execution
6. Validate all user-provided redirect URLs
