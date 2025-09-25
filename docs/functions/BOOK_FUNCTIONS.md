# Book Management in BookSwap

## Table of Contents

1. [Introduction](#introduction)
2. [Book Model Properties](#book-model-properties)
3. [Core Book Functions](#core-book-functions)
4. [Category Management](#category-management)
5. [Search and Filtering](#search-and-filtering)
6. [Example Scenarios](#example-scenarios)
7. [Best Practices](#best-practices)
8. [Security Considerations](#security-considerations)
9. [Troubleshooting](#troubleshooting)

## Introduction

The `Book` class in BookSwap handles all book-related operations including creation, retrieval, updating, and deletion of books. This document provides a comprehensive guide to the Book model's functionality.

## Book Model Properties

| Property          | Type     | Description                                   |
| ----------------- | -------- | --------------------------------------------- |
| `$id`             | int      | Unique book identifier                        |
| `$user_id`        | int      | ID of the user who owns the book              |
| `$title`          | string   | Title of the book                             |
| `$author`         | string   | Author of the book                            |
| `$description`    | string   | Book description                              |
| `$condition`      | string   | Physical condition of the book                |
| `$language`       | string   | Language of the book                          |
| `$pages`          | int      | Number of pages                               |
| `$image_path`     | string   | Path to the book's cover image                |
| `$status`         | string   | Current status (available/exchanged/reserved) |
| `$views`          | int      | Number of views                               |
| `$created_at`     | datetime | When the book was added                       |
| `$updated_at`     | datetime | Last update timestamp                         |
| `$username`       | string   | Owner's username                              |
| `$email`          | string   | Owner's email                                 |
| `$phone`          | string   | Owner's phone                                 |
| `$city_name`      | string   | Owner's city                                  |
| `$category_ids`   | string   | Comma-separated category IDs                  |
| `$category_names` | string   | Comma-separated category names                |

## Core Book Functions

### 1. Book Creation

```php
/**
 * Create a new book
 * @return int|false Book ID on success, false on failure
 */
public function create()
```

### 2. Book Retrieval

```php
/**
 * Get book by ID with owner and category information
 * @param int $id Book ID
 * @return bool True if found, false otherwise
 */
public function getById($id)

/**
 * Get all books by a specific user
 * @param int $user_id User ID
 * @return PDOStatement
 */
public function readByUser($user_id)

/**
 * Get paginated books by user
 * @param int $user_id User ID
 * @param int $offset Pagination offset
 * @param int $limit Number of books per page
 * @return PDOStatement
 */
public function readByUserPaginated($user_id, $offset = 0, $limit = 10)
```

### 3. Book Update

```php
/**
 * Update book information
 * @return bool True on success, false on failure
 */
public function update()

/**
 * Update book status
 * @param int $book_id Book ID
 * @param string $status New status
 * @return bool True on success, false on failure
 */
public function updateStatus($book_id, $status)
```

### 4. Book Deletion

```php
/**
 * Delete a book and its associated data
 * @return bool True on success, false on failure
 */
public function delete()
```

## Category Management

### 1. Adding Categories

```php
/**
 * Add categories to a book
 * @param int $book_id Book ID
 * @param array $category_ids Array of category IDs
 * @return bool True on success, false on failure
 */
public function addCategories($book_id, $category_ids)
```

### 2. Removing Categories

```php
/**
 * Remove all categories from a book
 * @param int|null $book_id Book ID (uses object ID if null)
 * @return bool True on success, false on failure
 */
public function deleteAllCategories($book_id = null)
```

## Search and Filtering

### 1. Basic Search

```php
/**
 * Search books by title or author
 * @param string $query Search query
 * @param int $limit Maximum number of results
 * @return PDOStatement
 */
public function search($query, $limit = 10)
```

### 2. Advanced Filtering

```php
/**
 * Filter books by multiple criteria
 * @param array $filters Associative array of filters
 * @param int $limit Maximum number of results
 * @param int $offset Pagination offset
 * @return PDOStatement
 */
public function filter($filters, $limit = 10, $offset = 0)
```

## Example Scenarios

### 1. Adding a New Book

```php
// Create new book
$book = new Book($db);
$book->user_id = $_SESSION['user_id'];
$book->title = 'Book Title';
$book->author = 'Author Name';
$book->description = 'Book description...';
$book->condition = 'good';
$book->language = 'العربية';
$book->pages = 200;
$book->image_path = 'uploads/books/cover.jpg';

// Save book
$book_id = $book->create();

// Add categories
if ($book_id) {
    $category_ids = [1, 3, 5]; // Example category IDs
    $book->addCategories($book_id, $category_ids);

    // Redirect to book page
    header('Location: book.php?id=' . $book_id);
    exit();
}
```

### 2. Updating a Book

```php
// Get existing book
$book = new Book($db);
if ($book->getById($_POST['book_id'])) {
    // Verify ownership
    if ($book->user_id != $_SESSION['user_id']) {
        die('Unauthorized');
    }

    // Update properties
    $book->title = $_POST['title'];
    $book->author = $_POST['author'];
    $book->description = $_POST['description'];
    $book->condition = $_POST['condition'];

    // Handle image upload
    if (!empty($_FILES['image']['name'])) {
        $upload_dir = 'uploads/books/';
        $file_name = uniqid() . '_' . basename($_FILES['image']['name']);
        $target_file = $upload_dir . $file_name;

        if (move_uploaded_file($_FILES['image']['tmp_name'], $target_file)) {
            // Delete old image if exists
            if (!empty($book->image_path) && file_exists($book->image_path)) {
                unlink($book->image_path);
            }
            $book->image_path = $target_file;
        }
    }

    // Update book
    if ($book->update()) {
        // Update categories
        if (isset($_POST['categories'])) {
            $book->addCategories($book->id, $_POST['categories']);
        }

        set_flash_message('success', 'تم تحديث الكتاب بنجاح');
    } else {
        set_flash_message('error', 'حدث خطأ أثناء تحديث الكتاب');
    }

    header('Location: edit_book.php?id=' . $book->id);
    exit();
}
```

### 3. Deleting a Book

```php
$book = new Book($db);
if ($book->getById($_POST['book_id'])) {
    // Verify ownership
    if ($book->user_id != $_SESSION['user_id']) {
        die('Unauthorized');
    }

    if ($book->delete()) {
        set_flash_message('success', 'تم حذف الكتاب بنجاح');
    } else {
        set_flash_message('error', 'حدث خطأ أثناء حذف الكتاب');
    }
}

header('Location: my_books.php');
exit();
```

## Best Practices

### 1. File Uploads

- Validate file types and sizes
- Use unique filenames
- Store files outside web root if possible
- Clean up old files when updating/deleting

### 2. Database Operations

- Use transactions for multiple related operations
- Always use prepared statements
- Validate and sanitize all inputs
- Implement proper error handling

### 3. Performance

- Paginate large result sets
- Use indexes for frequently queried columns
- Cache frequently accessed data
- Optimize image sizes

## Security Considerations

### 1. Input Validation

- Validate all user inputs
- Sanitize data before database operations
- Use prepared statements to prevent SQL injection

### 2. Access Control

- Verify ownership before updates/deletions
- Implement proper user authentication
- Use CSRF protection for all forms

### 3. File Upload Security

- Restrict allowed file types
- Scan uploads for malware
- Store files with proper permissions
- Never trust uploaded file metadata

## Troubleshooting

### Common Issues

1. **Book Not Found**

   - Verify book ID exists
   - Check database connection
   - Ensure proper error handling

2. **Image Upload Fails**

   - Check file permissions
   - Verify upload directory exists
   - Check PHP upload limits

3. **Category Issues**
   - Verify category IDs exist
   - Check for duplicate categories
   - Ensure proper error handling

### Debugging Tips

```php
// Check book data
var_dump($book);

// Check database errors
var_dump($db->errorInfo());

// Check file upload errors
var_dump($_FILES);

// Check session data
var_dump($_SESSION);
```

## Integration with Other Components

### 1. User Integration

- Books are linked to users via `user_id`
- User information is included in book queries
- Ownership verification is required for updates/deletions

### 2. Category System

- Books can have multiple categories
- Categories are stored in a separate table
- Many-to-many relationship with books

### 3. Search Functionality

- Full-text search on title and author
- Filtering by categories, condition, etc.
- Pagination for large result sets

## Performance Optimization

### 1. Database Indexes

- Add indexes on frequently queried columns
- Composite indexes for common query patterns
- Regular database maintenance

### 2. Caching

- Cache book listings
- Cache expensive queries
- Use Redis or Memcached for better performance

### 3. Image Optimization

- Resize images on upload
- Use modern formats (WebP)
- Implement lazy loading

## Conclusion

The Book model provides a comprehensive set of features for managing books in the BookSwap application. By following the patterns and best practices outlined in this document, you can ensure a secure, performant, and user-friendly book management system.
