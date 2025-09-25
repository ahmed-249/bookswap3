# BookSwap User Event Processing System

## Table of Contents
1. [Introduction](#introduction)
2. [System Architecture Overview](#system-architecture-overview)
3. [Authentication Flow](#authentication-flow)
4. [Session Management](#session-management)
5. [User Navigation Flow](#user-navigation-flow)
6. [Book Management](#book-management)
7. [Search and Discovery](#search-and-discovery)
8. [User Interactions](#user-interactions)
9. [Notification System](#notification-system)
10. [Security Measures](#security-measures)
11. [Error Handling](#error-handling)
12. [Performance Considerations](#performance-considerations)
13. [Database Schema](#database-schema)
14. [API Endpoints](#api-endpoints)
15. [Testing Scenarios](#testing-scenarios)
16. [Common Issues](#common-issues)
17. [Future Enhancements](#future-enhancements)

## Introduction

This document provides a comprehensive overview of how the BookSwap platform processes user events from login through all subsequent interactions. It covers the complete user journey, system architecture, and technical implementation details.

## System Architecture Overview

### 1. Frontend Components
- **User Interface**: Responsive web interface built with HTML5, CSS3, and JavaScript
- **Templating**: PHP-based templates with Bootstrap 5 for responsive design
- **Client-Side Validation**: JavaScript form validation before submission
- **AJAX Requests**: For dynamic content loading and form submissions

### 2. Backend Components
- **Web Server**: Apache/Nginx with PHP 7.4+
- **Database**: MySQL 8.0+ with PDO for database operations
- **Authentication**: Custom session-based authentication system
- **Routing**: PHP-based routing with clean URLs

### 3. Core Modules
- **Authentication Module**: Handles user login/logout and session management
- **User Module**: Manages user profiles and preferences
- **Book Module**: Handles book listings, search, and management
- **Notification System**: Manages user notifications and alerts
- **Search Engine**: Handles book and user searches

## Authentication Flow

### 1. Login Process

#### 1.1 Initial Request
```mermaid
sequenceDiagram
    participant User
    participant Browser
    participant Server
    participant Database
    
    User->>Browser: Enters credentials
    Browser->>Server: GET /login.php
    Server-->>Browser: Returns login form with CSRF token
    Browser->>User: Displays login form
```

#### 1.2 Form Submission
```mermaid
sequenceDiagram
    participant User
    participant Browser
    participant Server
    participant Database
    
    User->>Browser: Submits login form
    Browser->>Server: POST /login.php (with credentials & CSRF token)
    
    alt Valid CSRF Token
        Server->>Database: Verify credentials
        alt Valid Credentials
            Database-->>Server: User data
            Server->>Server: Create session
            Server-->>Browser: Redirect to dashboard
            Browser->>User: Display dashboard
        else Invalid Credentials
            Server-->>Browser: Show error message
            Browser->>User: Display error
        end
    else Invalid CSRF Token
        Server-->>Browser: 403 Forbidden
        Browser->>User: Show security error
    end
```

### 2. Session Management

#### 2.1 Session Initialization
```php
// In includes/auth.php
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
    }
}
```

#### 2.2 Session Validation
```php
// In includes/auth.php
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

## User Navigation Flow

### 1. Post-Login Redirect
```mermaid
graph TD
    A[User Logs In] --> B{Session Created?}
    B -->|Yes| C[Check for Redirect URL]
    C -->|Exists| D[Redirect to Saved URL]
    C -->|Not Exists| E[Redirect to Dashboard]
    B -->|No| F[Show Login Form]
```

### 2. Protected Route Access
```php
// In includes/auth.php
function require_login($redirect_url = null) {
    if (!is_logged_in()) {
        // Store the intended destination
        $_SESSION['redirect_url'] = $redirect_url ?: $_SERVER['REQUEST_URI'];
        $_SESSION['error'] = 'يجب تسجيل الدخول للوصول إلى هذه الصفحة';
        
        // Redirect to login page
        $login_url = rtrim(BASE_URL, '/') . '/login.php';
        header('Location: ' . $login_url);
        exit();
    }
}
```

## Book Management

### 1. Adding a New Book

#### 1.1 Form Submission
```mermaid
sequenceDiagram
    participant User
    participant Browser
    participant Server
    participant Database
    
    User->>Browser: Fills book form
    Browser->>Server: GET /add_book.php
    Server-->>Browser: Returns book form with CSRF token
    
    User->>Browser: Submits form with book details
    Browser->>Server: POST /add_book.php (with form data)
    
    Server->>Server: Validate CSRF token
    Server->>Server: Validate form data
    Server->>Server: Process image upload
    Server->>Database: Insert book record
    Server->>Database: Insert book categories
    
    alt Success
        Server-->>Browser: Redirect to book page
        Browser->>User: Show success message
    else Error
        Server-->>Browser: Show error messages
        Browser->>User: Display form with errors
    end
```

### 2. Book Search and Discovery

#### 2.1 Search Process
```php
// In books.php
$search_query = isset($_GET['q']) ? trim($_GET['q']) : '';
$category_id = isset($_GET['category']) ? (int)$_GET['category'] : 0;
$city_id = isset($_GET['city']) ? (int)$_GET['city'] : 0;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$per_page = 12;
$offset = ($page - 1) * $per_page;

// Build query
$query = "SELECT b.*, u.username, u.city_id, c.name as city_name 
          FROM books b 
          JOIN users u ON b.user_id = u.id 
          LEFT JOIN cities c ON u.city_id = c.id 
          WHERE b.status = 'available'";

$params = [];

// Add search conditions
if (!empty($search_query)) {
    $query .= " AND (b.title LIKE ? OR b.author LIKE ? OR b.description LIKE ?)";
    $search_term = "%$search_query%";
    $params = array_merge($params, [$search_term, $search_term, $search_term]);
}

// Add category filter
if ($category_id > 0) {
    $query .= " AND EXISTS (SELECT 1 FROM book_categories bc WHERE bc.book_id = b.id AND bc.category_id = ?)";
    $params[] = $category_id;
}

// Add city filter
if ($city_id > 0) {
    $query .= " AND u.city_id = ?";
    $params[] = $city_id;
}

// Add pagination
$query .= " ORDER BY b.created_at DESC LIMIT ? OFFSET ?";
$params[] = $per_page;
$params[] = $offset;

// Execute query
$stmt = $db->prepare($query);
$stmt->execute($params);
$books = $stmt->fetchAll(PDO::FETCH_ASSOC);
```

## User Interactions

### 1. Contacting Book Owners

#### 1.1 Contact Request Flow
```mermaid
sequenceDiagram
    participant UserA
    participant Browser
    participant Server
    participant Database
    participant UserB
    
    UserA->>Browser: Clicks 'Contact Owner' on a book
    Browser->>Server: GET /contact.php?book_id=123
    Server-->>Browser: Show contact form with CSRF token
    
    UserA->>Browser: Fills and submits contact form
    Browser->>Server: POST /contact.php (with message & CSRF token)
    
    Server->>Server: Validate CSRF token
    Server->>Server: Validate form data
    Server->>Database: Create contact request
    Server->>UserB: Send notification email
    
    Server-->>Browser: Show success message
    Browser->>UserA: Display success notification
```

## Notification System

### 1. Real-time Notifications

#### 1.1 Notification Polling
```javascript
// In includes/footer.php
function checkNotifications() {
    if (typeof isLoggedIn !== 'undefined' && isLoggedIn) {
        fetch('/api/notifications/unread-count')
            .then(response => response.json())
            .then(data => {
                if (data.count > 0) {
                    // Update notification badge
                    const badge = document.getElementById('notification-badge');
                    if (badge) {
                        badge.textContent = data.count;
                        badge.classList.remove('d-none');
                    }
                    
                    // Show desktop notification if needed
                    if (Notification.permission === 'granted') {
                        new Notification('New Notifications', {
                            body: `You have ${data.count} new notifications`,
                            icon: '/assets/img/notification-icon.png'
                        });
                    }
                }
            });
    }
}

// Check every 5 minutes
setInterval(checkNotifications, 300000);
```

## Security Measures

### 1. CSRF Protection

#### 1.1 Token Generation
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

#### 1.2 Token Validation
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

## Error Handling

### 1. Global Error Handler
```php
// In includes/error_handler.php
set_error_handler(function($errno, $errstr, $errfile, $errline) {
    $error_types = [
        E_ERROR => 'Error',
        E_WARNING => 'Warning',
        E_PARSE => 'Parse Error',
        E_NOTICE => 'Notice',
        E_CORE_ERROR => 'Core Error',
        E_CORE_WARNING => 'Core Warning',
        E_COMPILE_ERROR => 'Compile Error',
        E_COMPILE_WARNING => 'Compile Warning',
        E_USER_ERROR => 'User Error',
        E_USER_WARNING => 'User Warning',
        E_USER_NOTICE => 'User Notice',
        E_STRICT => 'Strict Standards',
        E_RECOVERABLE_ERROR => 'Recoverable Error',
        E_DEPRECATED => 'Deprecated',
        E_USER_DEPRECATED => 'User Deprecated'
    ];
    
    $error_type = $error_types[$errno] ?? 'Unknown Error';
    $error_message = "$error_type: $errstr in $errfile on line $errline";
    
    // Log the error
    error_log($error_message);
    
    // Display error if in development
    if (defined('ENVIRONMENT') && ENVIRONMENT === 'development') {
        echo "<div class='alert alert-danger'><strong>$error_type</strong>: $errstr<br>File: $errfile<br>Line: $errline</div>";
    } else {
        // In production, show generic error page
        if (!headers_sent()) {
            header('HTTP/1.1 500 Internal Server Error');
            include('error_pages/500.php');
            exit();
        }
    }
    
    return true; // Don't execute PHP internal error handler
});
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

### 2. Books Table
```sql
CREATE TABLE `books` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `author` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `condition` enum('new','like_new','good','fair','poor') NOT NULL,
  `language` varchar(50) DEFAULT NULL,
  `pages` int(11) DEFAULT NULL,
  `image_path` varchar(255) DEFAULT NULL,
  `status` enum('available','pending','exchanged') NOT NULL DEFAULT 'available',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `status` (`status`),
  FULLTEXT KEY `search` (`title`,`author`,`description`),
  CONSTRAINT `books_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

## API Endpoints

### 1. User Endpoints

#### 1.1 Get Current User
- **URL**: `/api/user`
- **Method**: `GET`
- **Authentication**: Required
- **Response**:
  ```json
  {
    "id": 123,
    "username": "example_user",
    "email": "user@example.com",
    "city_id": 1,
    "profile_image": "/uploads/profiles/123.jpg",
    "is_admin": 0
  }
  ```

### 2. Book Endpoints

#### 2.1 Search Books
- **URL**: `/api/books/search`
- **Method**: `GET`
- **Parameters**:
  - `q`: Search query (optional)
  - `category`: Category ID (optional)
  - `city`: City ID (optional)
  - `page`: Page number (default: 1)
  - `per_page`: Items per page (default: 12)
- **Response**:
  ```json
  {
    "data": [
      {
        "id": 1,
        "title": "Example Book",
        "author": "John Doe",
        "description": "A great book",
        "image_path": "/uploads/books/1.jpg",
        "user": {
          "id": 123,
          "username": "example_user",
          "city_name": "Example City"
        }
      }
    ],
    "pagination": {
      "total": 25,
      "per_page": 12,
      "current_page": 1,
      "last_page": 3
    }
  }
  ```

## Testing Scenarios

### 1. User Authentication

#### 1.1 Successful Login
1. Navigate to login page
2. Enter valid credentials
3. Verify redirect to dashboard
4. Verify session is created
5. Verify "Remember Me" functionality

#### 1.2 Failed Login
1. Navigate to login page
2. Enter invalid credentials
3. Verify error message is displayed
4. Verify session is not created
5. Verify rate limiting after multiple failed attempts

### 2. Book Management

#### 2.1 Adding a Book
1. Log in as a user
2. Navigate to "Add Book" page
3. Fill out the form with valid data
4. Submit the form
5. Verify book is added to the database
6. Verify redirect to book details page

## Common Issues

### 1. Session Expiration
**Symptom**: Users are logged out unexpectedly
**Solution**:
- Increase session lifetime in PHP configuration
- Implement session keep-alive with AJAX
- Add warning before session expires

### 2. File Upload Failures
**Symptom**: Book images fail to upload
**Solution**:
- Check file permissions on upload directory
- Verify PHP upload limits in php.ini
- Add proper error handling for file uploads

## Future Enhancements

### 1. Real-time Updates
- Implement WebSockets for real-time notifications
- Add live chat between users
- Real-time book status updates

### 2. Advanced Search
- Implement Elasticsearch for better search performance
- Add filters for book condition, language, etc.
- Save recent searches for quick access

### 3. Mobile App
- Develop native mobile apps for iOS and Android
- Implement push notifications
- Offline access to saved books

### 4. Social Features
- User following/followers
- Book recommendations based on reading history
- Social media sharing options

### 5. Enhanced Security
- Two-factor authentication
- Login notifications
- Suspicious activity monitoring
