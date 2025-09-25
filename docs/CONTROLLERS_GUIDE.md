# BookSwap Controllers Documentation

## Table of Contents
1. [Introduction](#introduction)
2. [Core Controllers](#core-controllers)
   - [Book Controller](#book-controller)
   - [User Controller](#user-controller)
   - [Auth Controller](#auth-controller)
   - [Dashboard Controller](#dashboard-controller)
3. [Example Scenario: Book Lifecycle](#example-scenario-book-lifecycle)
4. [Helper Functions](#helper-functions)
5. [Security Considerations](#security-considerations)

## Introduction

This document provides a detailed explanation of the PHP controllers in the BookSwap application. Controllers act as intermediaries between models and views, handling user requests, processing data, and returning appropriate responses.

## Core Controllers

### Book Controller
**File:** `book.php`, `books.php`, `add_book.php`, `edit_book.php`

#### Key Functions

1. **List Books** (`books.php`)
   - Retrieves and displays a paginated list of available books
   - Handles search queries and filters
   - Renders the books view with appropriate data

2. **View Book** (`book.php`)
   - Displays detailed information about a specific book
   - Handles book view counting
   - Manages book exchange requests

3. **Add Book** (`add_book.php`)
   - Renders the book creation form
   - Processes form submission
   - Handles file uploads for book covers
   - Validates input data

4. **Edit Book** (`edit_book.php`)
   - Loads existing book data into the edit form
   - Processes updates to book information
   - Manages book image updates

5. **Delete Book** (in `book.php`)
   - Handles book deletion requests
   - Verifies user ownership
   - Removes associated data (images, categories)

### User Controller
**File:** `profile.php`, `view_user_profile.php`

#### Key Functions

1. **View Profile** (`profile.php`)
   - Displays the current user's profile
   - Shows user's books and activity
   - Handles profile updates

2. **View Other User's Profile** (`view_user_profile.php`)
   - Displays public profile of other users
   - Shows their available books
   - Provides contact information if available

### Auth Controller
**File:** `login.php`, `register.php`, `logout.php`, `forgot_password.php`, `reset_password.php`

#### Key Functions

1. **Login** (`login.php`)
   - Authenticates users
   - Manages user sessions
   - Handles remember me functionality

2. **Registration** (`register.php`)
   - Validates user input
   - Creates new user accounts
   - Sends verification emails

3. **Logout** (`logout.php`)
   - Terminates user session
   - Cleans up session data
   - Redirects to home page

4. **Password Management** (`forgot_password.php`, `reset_password.php`)
   - Handles password reset requests
   - Generates and validates reset tokens
   - Updates user passwords securely

### Dashboard Controller
**File:** `dashboard.php`, `my_books.php`

#### Key Functions

1. **User Dashboard** (`dashboard.php`)
   - Displays user's recent activity
   - Shows pending exchange requests
   - Provides quick access to user's books

2. **My Books** (`my_books.php`)
   - Lists all books owned by the current user
   - Provides management options for each book
   - Shows book status (available, requested, exchanged)

## Example Scenario: Book Lifecycle

### 1. Adding a New Book

```php
// File: add_book.php

// Check if user is logged in
require_login();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 1. Validate input
    $title = sanitize_input($_POST['title']);
    $author = sanitize_input($_POST['author']);
    $description = sanitize_input($_POST['description']);
    $condition = (int)$_POST['condition'];
    $categories = $_POST['categories'] ?? [];
    
    // 2. Handle file upload
    $image_path = handle_file_upload('book_image', 'uploads/books/');
    
    // 3. Create book record
    $book = new Book($db);
    $book->user_id = $_SESSION['user_id'];
    $book->title = $title;
    $book->author = $author;
    $book->description = $description;
    $book->condition = $condition;
    $book->image_path = $image_path;
    
    if ($book_id = $book->create()) {
        // 4. Add categories
        if (!empty($categories)) {
            $book->addCategories($book_id, $categories);
        }
        
        // 5. Redirect to book page
        set_flash_message('success', 'Book added successfully!');
        redirect("book.php?id=" . $book_id);
    } else {
        set_flash_message('error', 'Failed to add book. Please try again.');
    }
}

// Display the add book form
$categories = (new Category($db))->getAll();
include 'templates/header.php';
include 'templates/books/add_book_form.php';
include 'templates/footer.php';
```

### 2. Processing a Book Exchange Request

```php
// File: book.php (partial)

// Handle exchange request
if (isset($_POST['request_exchange'])) {
    $book_id = (int)$_POST['book_id'];
    $requested_book_id = (int)$_POST['requested_book_id'];
    $message = sanitize_input($_POST['message']);
    
    // 1. Verify ownership and availability
    $book = new Book($db);
    $requested_book = new Book($db);
    
    if (!$book->getById($book_id) || !$requested_book->getById($requested_book_id)) {
        set_flash_message('error', 'Invalid book selection.');
        redirect('books.php');
    }
    
    // 2. Check if books belong to different users
    if ($book->user_id == $requested_book->user_id) {
        set_flash_message('error', 'You cannot exchange books with yourself.');
        redirect("book.php?id=" . $book_id);
    }
    
    // 3. Create exchange request
    $exchange = new Exchange($db);
    $exchange->requester_id = $_SESSION['user_id'];
    $exchange->owner_id = $book->user_id;
    $exchange->requested_book_id = $book_id;
    $exchange->offered_book_id = $requested_book_id;
    $exchange->status = 'pending';
    $exchange->message = $message;
    
    if ($exchange->create()) {
        // 4. Send notification to book owner
        $notification = new Notification($db);
        $notification->create(
            $book->user_id,
            "New exchange request for: " . $book->title,
            "exchange_request.php?id=" . $exchange->id
        );
        
        set_flash_message('success', 'Exchange request sent successfully!');
    } else {
        set_flash_message('error', 'Failed to send exchange request.');
    }
    
    redirect("book.php?id=" . $book_id);
}
```

## Helper Functions

### Input Sanitization
```php
function sanitize_input($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}
```

### File Upload Handling
```php
function handle_file_upload($field_name, $upload_dir) {
    if (!isset($_FILES[$field_name]) || $_FILES[$field_name]['error'] !== UPLOAD_ERR_OK) {
        return null;
    }
    
    $file = $_FILES[$field_name];
    $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
    $max_size = 5 * 1024 * 1024; // 5MB
    
    // Validate file type and size
    if (!in_array($file['type'], $allowed_types) || $file['size'] > $max_size) {
        return null;
    }
    
    // Generate unique filename
    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = uniqid() . '.' . $extension;
    $destination = $upload_dir . $filename;
    
    // Ensure upload directory exists
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }
    
    // Move uploaded file
    if (move_uploaded_file($file['tmp_name'], $destination)) {
        return $destination;
    }
    
    return null;
}
```

## Security Considerations

1. **Input Validation**
   - Always validate and sanitize user input
   - Use prepared statements for database queries
   - Implement CSRF protection

2. **Authentication**
   - Enforce strong password policies
   - Implement rate limiting for login attempts
   - Use secure session management

3. **File Uploads**
   - Validate file types and sizes
   - Store files outside web root if possible
   - Use random filenames

4. **Error Handling**
   - Log errors securely
   - Don't expose sensitive information in error messages
   - Implement custom error pages

5. **Data Protection**
   - Use HTTPS for all communications
   - Hash passwords with bcrypt
   - Implement proper access controls
