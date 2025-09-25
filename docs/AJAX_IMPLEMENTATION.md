# AJAX Implementation in BookSwap

This document explains how AJAX (Asynchronous JavaScript and XML) is implemented in the BookSwap project, providing a seamless user experience by enabling asynchronous data exchange between the client and server.

## Table of Contents
1. [Overview](#overview)
2. [AJAX Patterns Used](#ajax-patterns-used)
3. [Implementation Details](#implementation-details)
4. [Error Handling](#error-handling)
5. [Security Considerations](#security-considerations)
6. [Common AJAX Endpoints](#common-ajax-endpoints)
7. [Best Practices](#best-practices)

## Overview

BookSwap uses AJAX to create a dynamic and responsive user interface without full page reloads. The implementation primarily uses the modern `fetch()` API for making asynchronous requests, with some legacy code using jQuery's `$.ajax()`.

## AJAX Patterns Used

### 1. Form Submission
- **Purpose**: Submit forms without page reload
- **Example**: Contact form, book submission
- **Files**:
  - `about.php` (contact form)
  - `add_book.php`
  - `update_book.php`

### 2. Dynamic Content Loading
- **Purpose**: Load content dynamically based on user actions
- **Example**: Loading cities based on selected state
- **Files**:
  - `get_cities.php`
  - `register.php`
  - `profile.php`

### 3. Status Updates
- **Purpose**: Update status without page refresh
- **Example**: Updating book status (available/traded)
- **Files**:
  - `update_book_status.php`

### 4. CSRF Token Management
- **Purpose**: Secure AJAX requests with CSRF protection
- **Example**: Getting CSRF tokens for forms
- **Files**:
  - `get_csrf_token.php`
  - `includes/auth.php`

## Implementation Details

### 1. Fetch API Implementation

BookSwap primarily uses the modern `fetch()` API for AJAX requests. Here's a typical implementation:

```javascript
// Example from register.php
fetch('get_cities.php?state_id=' + stateId)
    .then(response => {
        if (!response.ok) {
            throw new Error('Network response was not ok');
        }
        return response.json();
    })
    .then(cities => {
        // Process the response data
        let options = '<option value="">اختر المدينة</option>';
        cities.forEach(city => {
            options += `<option value="${city.id}">${city.name}</option>`;
        });
        citySelect.innerHTML = options;
    })
    .catch(error => {
        console.error('Error:', error);
        showToast('حدث خطأ أثناء تحميل المدن', 'error');
    });
```

### 2. Form Data Submission

For form submissions, the application uses `FormData` to handle file uploads and form data:

```javascript
// Example from about.php (contact form)
const form = document.getElementById('contactForm');
form.addEventListener('submit', function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    
    fetch('process_contact.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showToast('تم إرسال رسالتك بنجاح', 'success');
            form.reset();
        } else {
            showToast(data.message || 'حدث خطأ أثناء إرسال الرسالة', 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showToast('حدث خطأ غير متوقع', 'error');
    });
});
```

### 3. JSON Response Handling

Server-side endpoints return JSON responses with a consistent structure:

```php
// Example from get_cities.php
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit();
}

try {
    $state_id = filter_input(INPUT_GET, 'state_id', FILTER_VALIDATE_INT);
    if (!$state_id) {
        throw new Exception('Invalid state ID');
    }
    
    $city = new City($db);
    $cities = $city->getByState($state_id);
    
    echo json_encode([
        'success' => true,
        'data' => $cities
    ]);
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
```

## Error Handling

### Client-Side Error Handling

```javascript
fetch('some_endpoint.php')
    .then(response => {
        if (!response.ok) {
            return response.json().then(err => {
                throw new Error(err.message || 'Something went wrong');
            });
        }
        return response.json();
    })
    .then(data => {
        // Handle success
    })
    .catch(error => {
        console.error('Error:', error);
        showToast(error.message, 'error');
    });
```

### Server-Side Error Handling

```php
try {
    // Process request
    
    if ($someErrorCondition) {
        throw new Exception('Something went wrong');
    }
    
    echo json_encode([
        'success' => true,
        'data' => $result
    ]);
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
```

## Security Considerations

### 1. CSRF Protection

All state-changing requests are protected with CSRF tokens:

```php
// Server-side validation
if (!isset($_POST['csrf_token']) || !validate_csrf_token($_POST['csrf_token'])) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
    exit();
}
```

### 2. Input Validation

All user inputs are validated server-side before processing:

```php
$state_id = filter_input(INPUT_GET, 'state_id', FILTER_VALIDATE_INT);
if (!$state_id) {
    throw new Exception('Invalid state ID');
}
```

### 3. Content Security Policy (CSP)

The application implements CSP headers to prevent XSS attacks:

```php
header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net; style-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net; img-src 'self' data:;");
```

## Common AJAX Endpoints

### 1. `get_cities.php`
- **Method**: GET
- **Parameters**: `state_id` (required)
- **Response**: List of cities for the given state
- **Usage**: Populate city dropdown based on selected state

### 2. `update_book_status.php`
- **Method**: POST
- **Parameters**: 
  - `book_id` (required)
  - `status` (required)
  - `csrf_token` (required)
- **Response**: Success/failure status
- **Usage**: Update book status (available/traded)

### 3. `get_csrf_token.php`
- **Method**: GET
- **Response**: CSRF token for form submission
- **Usage**: Get CSRF token for AJAX requests

### 4. `add_city.php`
- **Method**: POST
- **Parameters**: 
  - `state_id` (required)
  - `city_name` (required)
  - `csrf_token` (required)
- **Response**: New city details or error message
- **Usage**: Add a new city to the database

## Best Practices

1. **Use fetch() API**: Prefer the modern `fetch()` API over older methods like `XMLHttpRequest` or jQuery's `$.ajax()`.

2. **Consistent Response Format**:
   ```json
   {
       "success": true|false,
       "message": "Status message",
       "data": {}
   }
   ```

3. **Error Handling**: Always handle both network errors and application-level errors.

4. **Loading States**: Show loading indicators during AJAX operations.

5. **CSRF Protection**: Include CSRF tokens in all state-changing requests.

6. **Input Validation**: Validate all inputs on the server side.

7. **Error Messages**: Provide user-friendly error messages.

8. **Request Timeout**: Implement timeouts for AJAX requests.

9. **Caching**: Disable caching for dynamic content:
   ```php
   header('Cache-Control: no-cache, must-revalidate');
   header('Expires: 0');
   ```

10. **Content Type**: Always set the correct content type for JSON responses:
    ```php
    header('Content-Type: application/json; charset=utf-8');
    ```

This document provides a comprehensive overview of AJAX implementation in the BookSwap project, covering patterns, security considerations, and best practices for maintaining a robust and secure application.
