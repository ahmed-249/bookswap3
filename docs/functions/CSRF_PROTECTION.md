# CSRF Protection in BookSwap

## Table of Contents
1. [Introduction to CSRF](#introduction-to-csrf)
2. [CSRF Protection Implementation](#csrf-protection-implementation)
3. [Token Generation and Validation](#token-generation-and-validation)
4. [Example Scenarios](#example-scenarios)
5. [Security Considerations](#security-considerations)
6. [Troubleshooting](#troubleshooting)
7. [Best Practices](#best-practices)

## Introduction to CSRF

Cross-Site Request Forgery (CSRF) is an attack that tricks the victim into submitting a malicious request. It uses the identity and privileges of the victim to perform an undesired function on their behalf.

### How CSRF Works
1. User logs into a trusted site (e.g., BookSwap)
2. Without logging out, user visits a malicious site
3. Malicious site sends a request to the trusted site
4. The request includes the user's session cookie
5. Trusted site processes the request as if it was made by the user

## CSRF Protection Implementation

BookSwap implements CSRF protection using the following components:

1. **Token Generation** - Unique token for each form
2. **Token Validation** - Server-side verification
3. **Token Expiration** - Limited token lifetime
4. **Same-Site Cookies** - Additional protection layer

## Token Generation and Validation

### 1. Token Generation

```php
/**
 * Generate a CSRF token and store it in the session
 * 
 * @param string $form_name Optional form identifier for multiple forms
 * @return string The generated CSRF token
 */
function generate_csrf_token($form_name = 'default') {
    if (!isset($_SESSION['csrf_tokens'])) {
        $_SESSION['csrf_tokens'] = [];
    }
    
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
/**
 * Validate a CSRF token
 * 
 * @param string $token The token to validate
 * @param string $form_name The form identifier
 * @return bool True if the token is valid, false otherwise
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
    
    // Validate token using hash_equals for timing attack protection
    return hash_equals($stored_token['token'], $token);
}
```

### 3. Token Cleanup

```php
/**
 * Clean up expired CSRF tokens
 */
function cleanup_expired_csrf_tokens() {
    if (!empty($_SESSION['csrf_tokens'])) {
        foreach ($_SESSION['csrf_tokens'] as $form_name => $token_data) {
            if (time() > $token_data['expires']) {
                unset($_SESSION['csrf_tokens'][$form_name]);
            }
        }
    }
}
```

## Example Scenarios

### 1. Simple Form Submission

**Form (HTML):**
```php
<form method="POST" action="/submit_form.php">
    <?php echo csrf_field('contact_form'); ?>
    <input type="text" name="message">
    <button type="submit">Send</button>
</form>
```

**Processing (PHP):**
```php
// submit_form.php
require_once 'includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf('contact_form')) {
        die('Invalid CSRF token');
    }
    
    // Process form data
    $message = $_POST['message'] ?? '';
    // ...
}
```

### 2. AJAX Request

**JavaScript:**
```javascript
// Get CSRF token first
fetch('/get_csrf_token.php')
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Use the token in your AJAX request
            return fetch('/api/update_profile.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': data.csrf_token
                },
                body: JSON.stringify({ name: 'New Name' })
            });
        }
    });
```

**get_csrf_token.php:**
```php
<?php
require_once 'includes/auth.php';
header('Content-Type: application/json');

echo json_encode([
    'success' => true,
    'csrf_token' => generate_csrf_token('ajax_request')
]);
```

### 3. Multiple Forms on Same Page

**HTML:**
```php
<!-- Login Form -->
<form method="POST" action="/login.php">
    <?php echo csrf_field('login_form'); ?>
    <!-- form fields -->
</form>

<!-- Registration Form -->
<form method="POST" action="/register.php">
    <?php echo csrf_field('register_form'); ?>
    <!-- form fields -->
</form>
```

## Security Considerations

### 1. Token Generation
- Uses `random_bytes()` for cryptographically secure tokens
- Each token is unique per form/action
- Tokens are stored in the server-side session

### 2. Token Validation
- Uses `hash_equals()` for timing attack prevention
- Verifies token existence and expiration
- One-time use tokens (optional)

### 3. Additional Protections
- Same-Site cookie attribute
- Token expiration (1 hour)
- Automatic cleanup of expired tokens

## Troubleshooting

### Common Issues

1. **Token Mismatch**
   - Ensure session is started before generating tokens
   - Verify the same form name is used for generation and validation
   - Check for session regeneration between requests

2. **Expired Tokens**
   - Default token lifetime is 1 hour
   - Consider increasing for long forms
   - Implement token refresh for long-running forms

3. **AJAX Requests**
   - Include token in request headers or body
   - Handle token refresh when expired
   - Set appropriate CORS headers

### Debugging

```php
// Check if session is active
var_dump(session_status() === PHP_SESSION_ACTIVE);

// View all CSRF tokens
var_dump($_SESSION['csrf_tokens'] ?? []);

// Check if token exists and is valid
$token = $_POST['_token'] ?? '';
var_dump(validate_csrf_token($token, 'form_name'));
```

## Best Practices

1. **Always Use CSRF Protection**
   - Protect all state-changing requests (POST, PUT, DELETE)
   - Include tokens in forms and AJAX requests

2. **Token Management**
   - Generate tokens per form/action
   - Set appropriate expiration times
   - Clean up expired tokens

3. **Security Headers**
   ```php
   // In your PHP configuration or bootstrap file
   header('X-Frame-Options: DENY');
   header('X-Content-Type-Options: nosniff');
   header('X-XSS-Protection: 1; mode=block');
   ```

4. **Form Submission**
   - Always validate tokens on the server side
   - Use the `require_csrf()` helper for protected actions
   - Provide clear error messages for token failures

5. **AJAX Requests**
   - Include tokens in headers or request body
   - Handle token expiration gracefully
   - Implement token refresh mechanism

## Integration with Other Security Measures

### 1. Combined with Authentication
CSRF tokens work alongside session-based authentication to provide layered security.

### 2. Rate Limiting
Implement rate limiting to prevent token brute force attacks.

### 3. Content Security Policy (CSP)
Use CSP headers to mitigate XSS attacks that could compromise CSRF tokens.

## Testing CSRF Protection

1. **Manual Testing**
   - Submit forms without tokens
   - Submit forms with invalid tokens
   - Test token expiration

2. **Automated Testing**
   - Include CSRF token validation in test suites
   - Test token generation and validation
   - Verify token cleanup

## Conclusion

The CSRF protection in BookSwap provides a robust defense against cross-site request forgery attacks. By implementing secure token generation, validation, and management, the application ensures that all state-changing requests are intentionally made by the user.
