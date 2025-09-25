# BookSwap Project - Objects Reference

## Table of Contents
1. [Introduction](#introduction)
2. [Core Objects](#core-objects)
   - [User](#user)
   - [Book](#book)
   - [Category](#category)
   - [City](#city)
3. [Database Schema](#database-schema)
4. [Object Relationships](#object-relationships)
5. [Business Logic](#business-logic)
6. [Security Considerations](#security-considerations)
7. [Performance Optimizations](#performance-optimizations)
8. [API Endpoints](#api-endpoints)

## Introduction

This document provides a comprehensive reference to all major objects in the BookSwap project. Each object is documented with its properties, methods, and relationships to other objects. This reference is essential for developers working on the project to understand the data model and business logic.

## Core Objects

### User

#### Description
Represents a user in the BookSwap system. Handles user authentication, profile management, and related operations.

#### Properties
- `id` (int): Unique identifier
- `username` (string): User's display name
- `password` (string): Hashed password
- `phone` (string): User's contact number
- `email` (string): User's email (unique)
- `city_id` (int): Reference to user's city
- `profile_image` (string): Path to profile image
- `is_admin` (bool): Admin status flag
- `is_active` (bool): Account status flag
- `created_at` (datetime): Account creation timestamp
- `updated_at` (datetime): Last update timestamp
- `safety_disclaimer_acknowledged_at` (datetime): When user accepted safety terms
- `city_name` (string, derived): User's city name
- `state_name` (string, derived): User's state name
- `books_count` (int, derived): Number of books listed by user

#### Key Methods
- `emailExists()`: Checks if email is already registered
- `getById($id)`: Retrieves user by ID with related data
- `update()`: Updates user profile
- `updatePassword($new_password)`: Updates user password
- `updateProfileImage($image_path)`: Updates profile image
- `createRememberToken(...)`: Creates persistent login token
- `validateRememberToken($token)`: Validates remember token

### Book

#### Description
Represents a book listing in the system. Handles all book-related operations including creation, updates, and queries.

#### Properties
- `id` (int): Unique identifier
- `user_id` (int): Owner's user ID
- `title` (string): Book title
- `slug` (string): URL-friendly title
- `author` (string): Book author
- `isbn` (string): ISBN number
- `publisher` (string): Publisher name
- `year_published` (int): Publication year
- `language` (string): Book language
- `edition` (string): Edition information
- `pages` (int): Number of pages
- `image_path` (string): Path to book cover image
- `description` (text): Book description
- `condition` (enum): Physical condition (new, good, fair, poor)
- `status` (enum): Availability status (available, pending, traded)
- `views` (int): View counter
- `city_id` (int): Location reference
- `created_at` (datetime): Listing creation time
- `updated_at` (datetime): Last update time

#### Key Methods
- `read()`: Gets all books
- `readByUserPaginated($user_id, $offset, $limit)`: Gets user's books with pagination
- `getById($id)`: Gets book details by ID
- `create()`: Creates new book listing
- `update()`: Updates book details
- `delete()`: Removes book listing
- `search($filters)`: Searches books with filters
- `incrementViews($id)`: Increments view counter

### Category

#### Description
Represents book categories for classification and filtering.

#### Properties
- `id` (int): Unique identifier
- `name` (string): Category name
- `description` (text): Category description
- `created_at` (datetime): Creation timestamp
- `updated_at` (datetime): Last update timestamp

#### Key Methods
- `read()`: Gets all categories
- `readOne()`: Gets single category by ID
- `create()`: Creates new category
- `update()`: Updates category
- `delete()`: Removes category

### City

#### Description
Represents geographical cities for location-based services.

#### Properties
- `id` (int): Unique identifier
- `state_id` (int): Parent state ID
- `name` (string): City name

#### Key Methods
- `read()`: Gets all cities
- `readOne()`: Gets single city by ID
- `readByState($state_id)`: Gets cities by state
- `create()`: Adds new city
- `update()`: Updates city
- `delete()`: Removes city

## Database Schema

### Users Table
```sql
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL,
    password VARCHAR(255) NOT NULL,
    phone VARCHAR(20),
    email VARCHAR(100) UNIQUE NOT NULL,
    city_id INT,
    profile_image VARCHAR(255),
    is_admin BOOLEAN DEFAULT FALSE,
    is_active BOOLEAN DEFAULT TRUE,
    safety_disclaimer_acknowledged_at DATETIME,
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
    slug VARCHAR(255) NOT NULL,
    author VARCHAR(255) NOT NULL,
    isbn VARCHAR(13),
    publisher VARCHAR(255),
    year_published INT,
    language VARCHAR(50),
    edition VARCHAR(50),
    pages INT,
    image_path VARCHAR(255),
    description TEXT,
    `condition` ENUM('new', 'good', 'fair', 'poor') NOT NULL,
    status ENUM('available', 'pending', 'traded') DEFAULT 'available',
    views INT DEFAULT 0,
    city_id INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (city_id) REFERENCES cities(id)
);
```

### Categories Table
```sql
CREATE TABLE categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);
```

### Book Categories (Many-to-Many)
```sql
CREATE TABLE book_categories (
    book_id INT NOT NULL,
    category_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (book_id, category_id),
    FOREIGN KEY (book_id) REFERENCES books(id) ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE
);
```

### Cities Table
```sql
CREATE TABLE cities (
    id INT AUTO_INCREMENT PRIMARY KEY,
    state_id INT NOT NULL,
    name VARCHAR(100) NOT NULL,
    FOREIGN KEY (state_id) REFERENCES states(id)
);
```

### States Table
```sql
CREATE TABLE states (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    country_id INT,
    FOREIGN KEY (country_id) REFERENCES countries(id)
);
```

### Remember Tokens Table
```sql
CREATE TABLE remember_tokens (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    token VARCHAR(255) NOT NULL,
    expires_at DATETIME NOT NULL,
    user_agent TEXT,
    ip_address VARCHAR(45),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);
```

## Object Relationships

### User Relationships
- **One-to-Many** with Book (User has many Books)
- **Many-to-One** with City (User belongs to one City)
- **One-to-Many** with RememberToken (User has many RememberTokens)

### Book Relationships
- **Many-to-One** with User (Book belongs to one User)
- **Many-to-Many** with Category (Book has many Categories)
- **Many-to-One** with City (Book belongs to one City)

### Category Relationships
- **Many-to-Many** with Book (Category has many Books)

### City Relationships
- **One-to-Many** with User (City has many Users)
- **One-to-Many** with Book (City has many Books)
- **Many-to-One** with State (City belongs to one State)

## Business Logic

### User Management
- User registration with email verification
- Secure password reset flow
- Profile management
- Admin user management

### Book Management
- Book listing creation/editing
- Image upload handling
- Search and filtering
- Status tracking (available/pending/traded)

### Location Services
- City/state/country hierarchy
- Location-based book search
- User location preferences

### Security Features
- CSRF protection
- XSS prevention
- Secure session management
- Rate limiting
- Input validation

## Security Considerations

### Authentication
- Password hashing using bcrypt
- Secure session handling
- Remember me functionality
- Account lockout after failed attempts

### Data Protection
- Input validation and sanitization
- Prepared statements for all database queries
- Secure file upload handling
- CSRF tokens for forms

### Session Security
- Secure and HttpOnly cookies
- Session regeneration on privilege changes
- Session timeout
- Concurrent session control

## Performance Optimizations

### Database Indexing
```sql
-- Users table
CREATE INDEX idx_users_email ON users(email);
CREATE INDEX idx_users_city ON users(city_id);

-- Books table
CREATE INDEX idx_books_user ON books(user_id);
CREATE INDEX idx_books_city ON books(city_id);
CREATE INDEX idx_books_status ON books(status);
CREATE FULLTEXT INDEX idx_books_search ON books(title, author, description);

-- Categories
CREATE INDEX idx_categories_name ON categories(name);

-- Remember tokens
CREATE INDEX idx_remember_tokens_token ON remember_tokens(token);
CREATE INDEX idx_remember_tokens_expiry ON remember_tokens(expires_at);
```

### Caching Strategies
- Query result caching
- Page fragment caching
- OpCode caching with OPcache
- Database query caching

### Lazy Loading
- Related data loaded on demand
- Pagination for large result sets
- Selective field loading

## API Endpoints

### Authentication
- `POST /api/auth/register` - Register new user
- `POST /api/auth/login` - User login
- `POST /api/auth/refresh` - Refresh access token
- `POST /api/auth/logout` - Invalidate session

### Books
- `GET /api/books` - List books (with filters)
- `GET /api/books/{id}` - Get book details
- `POST /api/books` - Create new book (auth required)
- `PUT /api/books/{id}` - Update book (owner/admin)
- `DELETE /api/books/{id}` - Delete book (owner/admin)

### Users
- `GET /api/users/me` - Get current user profile
- `PUT /api/users/me` - Update profile
- `GET /api/users/{id}/books` - Get user's books

### Categories
- `GET /api/categories` - List all categories
- `GET /api/categories/{id}/books` - Get books in category

### Cities
- `GET /api/cities` - List cities
- `GET /api/cities/{id}` - Get city details
- `GET /api/states/{id}/cities` - Get cities by state

## Error Handling

### Standard Error Response
```json
{
  "error": {
    "code": "error_code",
    "message": "Human-readable error message",
    "details": {
      "field_name": "Validation error details"
    }
  }
}
```

### Common Error Codes
- `400`: Bad Request - Invalid input data
- `401`: Unauthorized - Authentication required
- `403`: Forbidden - Insufficient permissions
- `404`: Not Found - Resource not found
- `422`: Unprocessable Entity - Validation failed
- `429`: Too Many Requests - Rate limit exceeded
- `500`: Internal Server Error - Server error

## Testing

### Unit Tests
- Model validation
- Business logic
- Helper functions

### Integration Tests
- API endpoints
- Authentication flows
- Database operations

### Browser Tests
- User registration
- Book listing creation
- Search functionality

## Deployment

### Requirements
- PHP 7.4+
- MySQL 5.7+ / MariaDB 10.3+
- Web server (Apache/Nginx)
- Composer
- Node.js (for assets)

### Environment Variables
```
DB_HOST=localhost
DB_DATABASE=bookswap
DB_USERNAME=root
DB_PASSWORD=

APP_ENV=production
APP_DEBUG=false
APP_KEY=
APP_URL=http://localhost

MAIL_MAILER=smtp
MAIL_HOST=mailhog
MAIL_PORT=1025
MAIL_USERNAME=null
MAIL_PASSWORD=null
MAIL_ENCRYPTION=null
MAIL_FROM_ADDRESS="hello@bookswap.com"
MAIL_FROM_NAME="BookSwap"
```

## Future Improvements

### Planned Features
- Book wishlists
- Messaging system
- Book recommendations
- Advanced search filters
- Social login
- Mobile app API

### Technical Debt
- Implement API versioning
- Add more test coverage
- Implement API documentation (OpenAPI/Swagger)
- Set up monitoring and logging
- Implement queue system for emails

## Conclusion

This document provides a comprehensive reference to the BookSwap project's object model, database schema, and business logic. It serves as a valuable resource for developers working on the project, ensuring consistency and maintainability of the codebase.
