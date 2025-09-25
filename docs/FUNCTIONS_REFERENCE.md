# BookSwap Project - Comprehensive Functions Reference

## Table of Contents
1. [Database Functions](#database-functions)
2. [Authentication & Session Management](#authentication--session-management)
3. [User Management](#user-management)
4. [Book Management](#book-management)
5. [Location Services](#location-services)
6. [Security Functions](#security-functions)
7. [Utility Functions](#utility-functions)
8. [Error Handling](#error-handling)
9. [Template & View Helpers](#template--view-helpers)
10. [API Endpoints](#api-endpoints)

## Database Functions

### Core Database Operations

#### `DB::getInstance()`
- **Description**: Returns a singleton instance of the database connection
- **Parameters**: None
- **Returns**: PDO instance
- **Throws**: PDOException on connection failure
- **Usage**:
  ```php
  $pdo = DB::getInstance();
  ```

#### `executeQuery($query, $params = [])`
- **Description**: Executes a prepared statement with parameters
- **Parameters**:
  - `$query` (string): SQL query with placeholders
  - `$params` (array): Associative array of parameters
- **Returns**: PDOStatement object
- **Throws**: PDOException on query failure
- **Usage**:
  ```php
  $stmt = executeQuery("SELECT * FROM users WHERE id = :id", ['id' => 1]);
  ```

#### `getRow($query, $params = [])`
- **Description**: Fetches a single row from the database
- **Parameters**: Same as `executeQuery`
- **Returns**: Associative array or false if no rows
- **Usage**:
  ```php
  $user = getRow("SELECT * FROM users WHERE email = :email", ['email' => 'user@example.com']);
  ```

#### `getRows($query, $params = [])`
- **Description**: Fetches multiple rows from the database
- **Parameters**: Same as `executeQuery`
- **Returns**: Array of associative arrays
- **Usage**:
  ```php
  $books = getRows("SELECT * FROM books WHERE status = 'available'");
  ```

#### `insert($table, $data)`
- **Description**: Inserts a row into a table
- **Parameters**:
  - `$table` (string): Table name
  - `$data` (array): Associative array of column => value
- **Returns**: Last insert ID
- **Throws**: PDOException on failure
- **Usage**:
  ```php
  $userId = insert('users', [
      'name' => 'John Doe',
      'email' => 'john@example.com',
      'password_hash' => password_hash('secret', PASSWORD_DEFAULT)
  ]);
  ```

#### `update($table, $data, $where, $whereParams = [])`
- **Description**: Updates rows in a table
- **Parameters**:
  - `$table` (string): Table name
  - `$data` (array): Associative array of column => value
  - `$where` (string): WHERE clause without 'WHERE' keyword
  - `$whereParams` (array): Parameters for WHERE clause
- **Returns**: Number of affected rows
- **Usage**:
  ```php
  $updated = update('users', 
      ['last_login' => date('Y-m-d H:i:s')],
      'id = :id',
      ['id' => 1]
  );
  ```

#### `delete($table, $where, $params = [])`
- **Description**: Deletes rows from a table
- **Parameters**:
  - `$table` (string): Table name
  - `$where` (string): WHERE clause without 'WHERE' keyword
  - `$params` (array): Parameters for WHERE clause
- **Returns**: Number of affected rows
- **Usage**:
  ```php
  $deleted = delete('sessions', 'expires_at < :now', ['now' => date('Y-m-d H:i:s')]);
  ```

### Transaction Management

#### `beginTransaction()`
- **Description**: Begins a transaction
- **Returns**: bool
- **Usage**:
  ```php
  beginTransaction();
  try {
      // Database operations
      commit();
  } catch (Exception $e) {
      rollback();
  }
  ```

#### `commit()`
- **Description**: Commits the current transaction
- **Returns**: bool

#### `rollback()`
- **Description**: Rolls back the current transaction
- **Returns**: bool

## Authentication & Session Management

### Session Management

#### `init_secure_session()`
- **Description**: Initializes a secure session with proper configuration
- **Returns**: void
- **Security Features**:
  - Secure cookie settings
  - Session regeneration
  - Security headers

#### `is_logged_in()`
- **Description**: Checks if a user is logged in
- **Returns**: bool

#### `is_admin()`
- **Description**: Checks if the current user is an administrator
- **Returns**: bool

#### `get_user_id()`
- **Description**: Gets the current user's ID
- **Returns**: int|null

### Authentication

#### `require_login($redirect_url = null)`
- **Description**: Redirects to login if user is not authenticated
- **Parameters**:
  - `$redirect_url` (string|null): URL to redirect to after login
- **Returns**: void

#### `require_admin()`
- **Description**: Requires admin privileges, redirects if not admin
- **Returns**: void

### CSRF Protection

#### `generate_csrf_token($form_name = 'default')`
- **Description**: Generates and stores a CSRF token
- **Parameters**:
  - `$form_name` (string): Form identifier
- **Returns**: string (token)

#### `validate_csrf_token($token, $form_name = 'default')`
- **Description**: Validates a CSRF token
- **Parameters**:
  - `$token` (string): Token to validate
  - `$form_name` (string): Form identifier
- **Returns**: bool

### Flash Messages

#### `set_flash_message($type, $message)`
- **Description**: Sets a flash message
- **Parameters**:
  - `$type` (string): Message type (success, error, etc.)
  - `$message` (string): Message content
- **Returns**: void

#### `get_flash_messages($clear = true)`
- **Description**: Gets all flash messages
- **Parameters**:
  - `$clear` (bool): Whether to clear messages after retrieval
- **Returns**: array

## User Management

### User Functions

#### `create_user($userData)`
- **Description**: Creates a new user account
- **Parameters**:
  - `$userData` (array): User data (name, email, password, etc.)
- **Returns**: int (user ID)

#### `update_user($userId, $userData)`
- **Description**: Updates user information
- **Parameters**:
  - `$userId` (int): User ID
  - `$userData` (array): Updated user data
- **Returns**: bool

#### `authenticate_user($email, $password)`
- **Description**: Authenticates a user
- **Parameters**:
  - `$email` (string): User's email
  - `$password` (string): Plain text password
- **Returns**: array|false (User data or false on failure)

## Book Management

### Book Functions

#### `add_book($bookData, $userId)`
- **Description**: Adds a new book to the system
- **Parameters**:
  - `$bookData` (array): Book information
  - `$userId` (int): Owner's user ID
- **Returns**: int (book ID)

#### `update_book($bookId, $bookData)`
- **Description**: Updates book information
- **Parameters**:
  - `$bookId` (int): Book ID
  - `$bookData` (array): Updated book data
- **Returns**: bool

#### `delete_book($bookId, $userId)`
- **Description**: Removes a book from the system
- **Parameters**:
  - `$bookId` (int): Book ID
  - `$userId` (int): Owner's user ID
- **Returns**: bool

## Location Services

### Location Functions

#### `get_cities($stateId = null)`
- **Description**: Gets cities, optionally filtered by state
- **Parameters**:
  - `$stateId` (int|null): Optional state ID filter
- **Returns**: array

#### `get_nearby_books($latitude, $longitude, $radius = 10)`
- **Description**: Finds books within a certain radius
- **Parameters**:
  - `$latitude` (float): Center point latitude
  - `$longitude` (float): Center point longitude
  - `$radius` (int): Search radius in kilometers
- **Returns**: array

## Security Functions

### Input Validation

#### `sanitize_input($input)`
- **Description**: Sanitizes user input
- **Parameters**:
  - `$input` (string): Input to sanitize
- **Returns**: string

#### `validate_email($email)`
- **Description**: Validates an email address
- **Parameters**:
  - `$email` (string): Email to validate
- **Returns**: bool

### Password Hashing

#### `hash_password($password)`
- **Description**: Creates a secure password hash
- **Parameters**:
  - `$password` (string): Plain text password
- **Returns**: string (hashed password)

#### `verify_password($password, $hash)`
- **Description**: Verifies a password against a hash
- **Parameters**:
  - `$password` (string): Plain text password
  - `$hash` (string): Hashed password
- **Returns**: bool

## Utility Functions

### General Utilities

#### `redirect($url, $statusCode = 302)`
- **Description**: Redirects to a URL
- **Parameters**:
  - `$url` (string): Target URL
  - `$statusCode` (int): HTTP status code
- **Returns**: void

#### `is_ajax()`
- **Description**: Checks if the request is an AJAX request
- **Returns**: bool

### String Manipulation

#### `truncate($string, $length = 100, $append = '...')`
- **Description**: Truncates a string to a specified length
- **Parameters**:
  - `$string` (string): Input string
  - `$length` (int): Maximum length
  - `$append` (string): String to append if truncated
- **Returns**: string

## Error Handling

### Error Reporting

#### `log_error($message, $data = [])`
- **Description**: Logs an error message
- **Parameters**:
  - `$message` (string): Error message
  - `$data` (array): Additional error data
- **Returns**: void

#### `handle_exception($exception)`
- **Description**: Handles uncaught exceptions
- **Parameters**:
  - `$exception` (Exception): The exception object
- **Returns**: void

## Template & View Helpers

### View Functions

#### `view($view, $data = [])`
- **Description**: Renders a view template
- **Parameters**:
  - `$view` (string): View file name (without .php)
  - `$data` (array): Data to pass to the view
- **Returns**: void

#### `partial($partial, $data = [])`
- **Description**: Includes a partial template
- **Parameters**:
  - `$partial` (string): Partial file name
  - `$data` (array): Data for the partial
- **Returns**: void

## API Endpoints

### User API

#### `POST /api/v1/register`
- **Description**: Registers a new user
- **Request**:
  ```json
  {
    "name": "John Doe",
    "email": "john@example.com",
    "password": "securepassword123"
  }
  ```
- **Response**:
  ```json
  {
    "success": true,
    "user_id": 123
  }
  ```

#### `POST /api/v1/login`
- **Description**: Authenticates a user
- **Request**:
  ```json
  {
    "email": "john@example.com",
    "password": "securepassword123"
  }
  ```
- **Response**:
  ```json
  {
    "success": true,
    "token": "abc123..."
  }
  ```

### Books API

#### `GET /api/v1/books`
- **Description**: Lists available books
- **Query Parameters**:
  - `page` (int): Page number
  - `per_page` (int): Items per page
  - `category` (int): Category ID filter
  - `location` (string): Location filter
- **Response**:
  ```json
  {
    "data": [
      {
        "id": 1,
        "title": "Sample Book",
        "author": "Author Name",
        "status": "available"
      }
    ],
    "pagination": {
      "total": 1,
      "per_page": 10,
      "current_page": 1,
      "last_page": 1
    }
  }
  ```

#### `POST /api/v1/books`
- **Description**: Adds a new book (requires authentication)
- **Headers**:
  - `Authorization: Bearer <token>`
- **Request**:
  ```json
  {
    "title": "New Book",
    "author": "Author Name",
    "isbn": "1234567890123",
    "condition": "good"
  }
  ```
- **Response**:
  ```json
  {
    "success": true,
    "book_id": 123
  }
  ```

## Conclusion

This document provides a comprehensive reference to the functions and APIs available in the BookSwap project. For more detailed implementation details, please refer to the source code and inline documentation.

## Appendix: Database Schema

### Users Table
```sql
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(255) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    is_admin BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);
```

### Books Table
```sql
CREATE TABLE books (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    title VARCHAR(255) NOT NULL,
    author VARCHAR(255) NOT NULL,
    isbn VARCHAR(13) UNIQUE,
    condition ENUM('new', 'like_new', 'good', 'fair', 'poor') NOT NULL,
    status ENUM('available', 'pending', 'traded') DEFAULT 'available',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);
```

### Categories Table
```sql
CREATE TABLE categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(120) NOT NULL UNIQUE,
    description TEXT,
    parent_id INT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (parent_id) REFERENCES categories(id) ON DELETE SET NULL
);
```

### Book Categories (Many-to-Many)
```sql
CREATE TABLE book_categories (
    book_id INT NOT NULL,
    category_id INT NOT NULL,
    PRIMARY KEY (book_id, category_id),
    FOREIGN KEY (book_id) REFERENCES books(id) ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE
);
```

### Locations
```sql
CREATE TABLE locations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    city_id INT NOT NULL,
    address TEXT,
    latitude DECIMAL(10, 8),
    longitude DECIMAL(11, 8),
    FOREIGN KEY (city_id) REFERENCES cities(id)
);
```

### User Locations
```sql
CREATE TABLE user_locations (
    user_id INT NOT NULL,
    location_id INT NOT NULL,
    is_primary BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, location_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (location_id) REFERENCES locations(id) ON DELETE CASCADE
);
```

## Appendix: Error Codes

| Code | Description |
|------|-------------|
| 400 | Bad Request - Invalid input data |
| 401 | Unauthorized - Authentication required |
| 403 | Forbidden - Insufficient permissions |
| 404 | Not Found - Resource not found |
| 422 | Unprocessable Entity - Validation failed |
| 500 | Internal Server Error - Something went wrong |

## Appendix: Environment Variables

```env
# Database Configuration
DB_HOST=localhost
DB_NAME=bookswap
DB_USER=root
DB_PASS=

# Application Settings
APP_ENV=production
APP_DEBUG=false
APP_URL=http://localhost
APP_KEY=base64:randomstring

# Mail Configuration
MAIL_MAILER=smtp
MAIL_HOST=mailhog
MAIL_PORT=1025
MAIL_USERNAME=null
MAIL_PASSWORD=null
MAIL_ENCRYPTION=null
MAIL_FROM_ADDRESS="hello@example.com"
MAIL_FROM_NAME="${APP_NAME}"

# Session Configuration
SESSION_DRIVER=file
SESSION_LIFETIME=120
SESSION_SECURE_COOKIE=true

# Security
APP_KEY=base64:randomstring
PUSHER_APP_ID=
PUSHER_APP_KEY=
PUSHER_APP_SECRET=
PUSHER_APP_CLUSTER=mt1

# Caching
CACHE_DRIVER=file
QUEUE_CONNECTION=sync
```

## Appendix: Dependencies

### Backend Dependencies
- PHP 7.4+
- MySQL 5.7+ / MariaDB 10.3+
- Composer
- PHP Extensions:
  - PDO
  - OpenSSL
  - Mbstring
  - JSON
  - cURL
  - Fileinfo
  - BCMath
  - XML

### Frontend Dependencies
- jQuery 3.6.0+
- Bootstrap 5.1.3+
- Select2 4.0.13+
- DataTables 1.11.3+
- Font Awesome 5.15.4+

## Appendix: Deployment

### Requirements
- Web server (Apache/Nginx)
- PHP 7.4+
- MySQL 5.7+ / MariaDB 10.3+
- Composer
- Node.js 14+ (for asset compilation)

### Installation Steps
1. Clone the repository
2. Run `composer install`
3. Copy `.env.example` to `.env`
4. Generate application key: `php artisan key:generate`
5. Configure database in `.env`
6. Run migrations: `php artisan migrate`
7. Install frontend dependencies: `npm install`
8. Build assets: `npm run production`
9. Set up web server to point to `public/` directory
10. Set proper permissions:
    ```bash
    chown -R www-data:www-data storage bootstrap/cache
    chmod -R 775 storage bootstrap/cache
    ```

## Appendix: Testing

### Running Tests
```bash
# Run all tests
phpunit

# Run specific test file
phpunit tests/Feature/UserTest.php

# Run with coverage report
phpunit --coverage-html coverage
```

### Test Coverage
- Unit Tests: Models, Services, Helpers
- Feature Tests: Authentication, Books, API Endpoints
- Browser Tests: Critical user flows

## Appendix: Security Considerations

### Input Validation
- Always validate and sanitize user input
- Use prepared statements for database queries
- Implement CSRF protection for forms
- Validate file uploads

### Authentication
- Use strong password hashing (bcrypt/Argon2id)
- Implement rate limiting for login attempts
- Use secure session handling
- Implement password reset securely

### Data Protection
- Encrypt sensitive data at rest
- Use HTTPS for all communications
- Implement proper CORS policies
- Regular security audits
