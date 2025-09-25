# BookSwap - System Architecture

This document provides a comprehensive overview of the BookSwap system architecture, including its components, security measures, database schema, and API endpoints.

## Table of Contents
1. [System Overview](#system-overview)
2. [Directory Structure](#directory-structure)
3. [Core Components](#core-components)
4. [Database Schema](#database-schema)
5. [Security Implementation](#security-implementation)
6. [API Endpoints](#api-endpoints)
7. [Authentication Flow](#authentication-flow)
8. [Error Handling](#error-handling)
9. [Deployment](#deployment)

## System Overview

BookSwap is a web-based platform that allows users to exchange books with others in their community. The system is built using PHP with a MySQL database, following the MVC (Model-View-Controller) architectural pattern.

### Key Features
- User authentication and authorization
- Book listing and search functionality
- Book exchange requests
- User profiles and ratings
- Admin dashboard for content management
- Responsive design for mobile and desktop

## Directory Structure

```
bookswap/
├── admin/                  # Admin panel files
├── assets/                 # Static assets (CSS, JS, images)
│   ├── css/
│   ├── js/
│   └── images/
├── config/                 # Configuration files
├── database/               # Database schema and migrations
├── docs/                   # Documentation
├── error_pages/            # Custom error pages
├── includes/               # Reusable PHP components
├── models/                 # Data models
├── vendor/                 # Composer dependencies
├── .htaccess               # Apache configuration
├── index.php               # Entry point
└── README.md               # Project documentation
```

## Core Components

### Models

#### 1. Book Model
- **File**: `models/Book.php`
- **Purpose**: Handles all book-related database operations
- **Key Methods**:
  - `create()`: Add a new book
  - `update()`: Update book details
  - `delete()`: Remove a book
  - `getById()`: Retrieve a book by ID
  - `search()`: Search books with filters
  - `getByUser()`: Get books by user ID

#### 2. User Model
- **File**: `models/User.php`
- **Purpose**: Manages user accounts and authentication
- **Key Methods**:
  - `create()`: Register a new user
  - `authenticate()`: Verify login credentials
  - `updateProfile()`: Update user information
  - `changePassword()`: Update user password

#### 3. Category Model
- **File**: `models/Category.php`
- **Purpose**: Manages book categories
- **Key Methods**:
  - `getAll()`: List all categories
  - `addBookToCategory()`: Categorize a book

#### 4. City Model
- **File**: `models/City.php`
- **Purpose**: Manages city information for users
- **Key Methods**:
  - `getAll()`: List all cities
  - `getByState()`: Get cities by state

### Controllers

#### 1. Book Controller
- **File**: `controllers/BookController.php`
- **Purpose**: Handles book-related HTTP requests
- **Key Actions**:
  - `index()`: List all books
  - `show()`: Show book details
  - `create()`: Display book creation form
  - `store()`: Save new book
  - `edit()`: Display edit form
  - `update()`: Update book
  - `delete()`: Remove book

#### 2. User Controller
- **File**: `controllers/UserController.php`
- **Purpose**: Handles user-related HTTP requests
- **Key Actions**:
  - `register()`: Show registration form
  - `login()`: Show login form
  - `authenticate()`: Process login
  - `profile()`: Show user profile
  - `updateProfile()`: Update profile
  - `changePassword()`: Change password

### Views

Views are organized by feature in the root directory:
- `login.php`: User login form
- `register.php`: User registration form
- `books.php`: Book listing
- `book.php`: Single book view
- `profile.php`: User profile
- `dashboard.php`: User dashboard
- `admin/`: Admin panel views

## Database Schema

### Users Table
```sql
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    phone VARCHAR(20),
    city_id INT,
    profile_image VARCHAR(255),
    is_admin BOOLEAN DEFAULT 0,
    is_active BOOLEAN DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (city_id) REFERENCES cities(id)
);
```

### Books Table
```sql
CREATE TABLE books (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    title VARCHAR(255) NOT NULL,
    author VARCHAR(100) NOT NULL,
    description TEXT,
    condition ENUM('new', 'like_new', 'good', 'fair', 'poor') NOT NULL,
    status ENUM('available', 'pending', 'traded') DEFAULT 'available',
    image_path VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)
);
```

### Categories Table
```sql
CREATE TABLE categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
```

### Book Categories Table
```sql
CREATE TABLE book_categories (
    book_id INT,
    category_id INT,
    PRIMARY KEY (book_id, category_id),
    FOREIGN KEY (book_id) REFERENCES books(id) ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE
);
```

### Cities Table
```sql
CREATE TABLE cities (
    id INT AUTO_INCREMENT PRIMARY KEY,
    state_id INT,
    name VARCHAR(100) NOT NULL,
    FOREIGN KEY (state_id) REFERENCES states(id)
);
```

## Security Implementation

### 1. Authentication
- Session-based authentication
- Password hashing using `password_hash()` with `PASSWORD_BCRYPT`
- Secure session management with `session_regenerate_id()`
- Login attempt throttling

### 2. Authorization
- Role-based access control (User/Admin)
- Middleware for protected routes
- CSRF protection for all forms

### 3. Input Validation
- Server-side validation for all user inputs
- Prepared statements for database queries
- HTML entity encoding for output

### 4. CSRF Protection
- Token generation and validation
- Token expiration (1 hour)
- Separate tokens for different forms

### 5. XSS Prevention
- Output escaping with `htmlspecialchars()`
- Content Security Policy (CSP) headers

### 6. SQL Injection Prevention
- Prepared statements with PDO
- Parameterized queries
- Input sanitization

## API Endpoints

### Authentication
- `POST /api/login` - User login
- `POST /api/register` - User registration
- `POST /api/logout` - User logout

### Books
- `GET /api/books` - List all books
- `GET /api/books/:id` - Get book details
- `POST /api/books` - Create new book (auth required)
- `PUT /api/books/:id` - Update book (auth required)
- `DELETE /api/books/:id` - Delete book (auth required)

### Users
- `GET /api/users/me` - Get current user profile (auth required)
- `PUT /api/users/me` - Update profile (auth required)
- `PUT /api/users/me/password` - Change password (auth required)

## Authentication Flow

1. **Login Process**
   - User submits login form with email/username and password
   - Server validates credentials
   - On success, creates session and sets user data
   - Redirects to dashboard or intended URL

2. **Registration Process**
   - User submits registration form
   - Server validates input and checks for duplicate email/username
   - Creates new user account with hashed password
   - Logs user in automatically or sends verification email

3. **Password Reset**
   - User requests password reset with email
   - System generates reset token and sends email
   - User clicks link and submits new password
   - System validates token and updates password

## Error Handling

### Error Types
1. **Client Errors (4xx)**
   - 400 Bad Request: Invalid input
   - 401 Unauthorized: Authentication required
   - 403 Forbidden: Insufficient permissions
   - 404 Not Found: Resource not found
   - 422 Unprocessable Entity: Validation errors

2. **Server Errors (5xx)**
   - 500 Internal Server Error: Unexpected error
   - 503 Service Unavailable: Maintenance mode

### Error Logging
- All errors are logged to `logs/error.log`
- Sensitive information is redacted from logs
- Detailed stack traces in development mode

## Deployment

### Requirements
- PHP 7.4+
- MySQL 5.7+ or MariaDB 10.3+
- Web server (Apache/Nginx)
- Composer for dependencies

### Setup Steps
1. Clone the repository
2. Run `composer install`
3. Copy `.env.example` to `.env` and configure
4. Import database schema from `database/schema.sql`
5. Set up web server to point to `public/` directory
6. Set proper file permissions
7. Configure cron jobs for maintenance tasks

### Environment Variables
```
DB_HOST=localhost
DB_NAME=bookswap
DB_USER=username
DB_PASS=password

APP_ENV=production
APP_DEBUG=false
APP_URL=https://example.com

MAIL_DRIVER=smtp
MAIL_HOST=smtp.example.com
MAIL_PORT=587
MAIL_USERNAME=user@example.com
MAIL_PASSWORD=password
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=noreply@example.com
MAIL_FROM_NAME="BookSwap"
```

### Maintenance Tasks
- Clean up expired password reset tokens
- Remove unverified accounts
- Generate sitemap
- Backup database

## Conclusion

This document provides a high-level overview of the BookSwap system architecture. For more detailed information about specific components, please refer to the inline documentation and additional documentation in the `docs/` directory.
