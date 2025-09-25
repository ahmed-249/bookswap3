# BookSwap API Documentation

## Table of Contents
1. [Introduction](#introduction)
2. [Authentication](#authentication)
3. [Base URL](#base-url)
4. [Response Format](#response-format)
5. [Error Handling](#error-handling)
6. [Endpoints](#endpoints)
   - [Get Cities by State](#get-cities-by-state)
   - [Update Book Status](#update-book-status)
   - [Get CSRF Token](#get-csrf-token)
   - [User Authentication](#user-authentication)
   - [Contact Form Submission](#contact-form-submission)
7. [Example Scenarios](#example-scenarios)
8. [Best Practices](#best-practices)
9. [Rate Limiting](#rate-limiting)
10. [Troubleshooting](#troubleshooting)

## Introduction

The BookSwap API provides programmatic access to the application's functionality, allowing for integration with other systems and building custom frontend experiences. This document details the available endpoints, request/response formats, and usage examples.

## Authentication

Most API endpoints require authentication. The API uses session-based authentication. To authenticate:

1. Make a POST request to `/login.php` with `email` and `password`
2. The server will set a session cookie
3. Include this cookie in subsequent requests

## Base URL

All API endpoints are relative to the application's root URL. For development, this is typically:
```
http://localhost/bookswap/
```

## Response Format

All API responses are in JSON format with the following structure:

```json
{
    "success": boolean,
    "message": "Human-readable message",
    "data": {}
}
```

## Error Handling

### HTTP Status Codes
- `200 OK` - Request was successful
- `400 Bad Request` - Invalid request parameters
- `401 Unauthorized` - Authentication required or failed
- `403 Forbidden` - Insufficient permissions
- `404 Not Found` - Resource not found
- `405 Method Not Allowed` - Incorrect HTTP method
- `500 Internal Server Error` - Server-side error

### Error Response Example
```json
{
    "success": false,
    "message": "Error description",
    "error": "Detailed error information"
}
```

## Endpoints

### Get Cities by State

**Endpoint:** `/get_cities.php`  
**Method:** `GET`  
**Authentication:** Not required  
**Parameters:**
- `state_id` (required) - ID of the state

**Example Request:**
```
GET /get_cities.php?state_id=1
```

**Success Response:**
```json
[
    {"id": 1, "name": "Riyadh"},
    {"id": 2, "name": "Jeddah"},
    ...
]
```

**Error Response:**
```json
{
    "error": "State ID is required"
}
```

### Update Book Status

**Endpoint:** `/update_book_status.php`  
**Method:** `POST`  
**Authentication:** Required  
**CSRF Protection:** Required  
**Parameters (form-data):**
- `book_id` (required) - ID of the book to update
- `status` (required) - New status (`available` or `exchanged`)
- `csrf_token` (required) - CSRF token

**Example Request:**
```
POST /update_book_status.php
Content-Type: application/x-www-form-urlencoded

book_id=123&status=exchanged&csrf_token=abc123xyz
```

**Success Response:**
```json
{
    "success": true,
    "message": "تم تحديث حالة الكتاب بنجاح"
}
```

**Error Response:**
```json
{
    "success": false,
    "message": "الكتاب غير موجود أو ليس لديك صلاحية للتعديل"
}
```

### Get CSRF Token

**Endpoint:** `/get_csrf_token.php`  
**Method:** `GET`  
**Authentication:** Required  
**Parameters:** None

**Example Request:**
```
GET /get_csrf_token.php
```

**Success Response:**
```json
{
    "token": "abc123xyz",
    "expires": 1679876543
}
```

### User Authentication

#### Login
**Endpoint:** `/login.php`  
**Method:** `POST`  
**Authentication:** Not required  
**Parameters (form-data):**
- `email` (required) - User's email
- `password` (required) - User's password
- `remember_me` (optional) - Set to "1" to remember the user

**Example Request:**
```
POST /login.php
Content-Type: application/x-www-form-urlencoded

email=user@example.com&password=securepassword&remember_me=1
```

**Success Response:**
```json
{
    "success": true,
    "redirect": "/dashboard.php",
    "user": {
        "id": 1,
        "name": "John Doe",
        "email": "user@example.com"
    }
}
```

#### Logout
**Endpoint:** `/logout.php`  
**Method:** `GET` or `POST`  
**Authentication:** Required

### Contact Form Submission

**Endpoint:** `/process_contact.php`  
**Method:** `POST`  
**Authentication:** Not required  
**Parameters (form-data or JSON):**
- `name` (required) - Sender's name
- `email` (required) - Sender's email
- `subject` (required) - Email subject
- `message` (required) - Message content
- `g-recaptcha-response` (optional) - reCAPTCHA response

**Example Request:**
```
POST /process_contact.php
Content-Type: application/json

{
    "name": "John Doe",
    "email": "john@example.com",
    "subject": "Inquiry",
    "message": "Hello, I have a question about..."
}
```

**Success Response:**
```json
{
    "success": true,
    "message": "Your message has been sent successfully!"
}
```

## Example Scenarios

### 1. Loading Cities for a State (Frontend)
```javascript
// Get CSRF token first
fetch('/get_csrf_token.php')
    .then(response => response.json())
    .then(data => {
        const csrfToken = data.token;
        
        // Now use the token in subsequent requests
        const stateId = 1; // Example state ID
        fetch(`/get_cities.php?state_id=${stateId}`)
            .then(response => response.json())
            .then(cities => {
                // Populate cities dropdown
                const select = document.getElementById('city');
                cities.forEach(city => {
                    const option = document.createElement('option');
                    option.value = city.id;
                    option.textContent = city.name;
                    select.appendChild(option);
                });
            });
    });
```

### 2. Updating Book Status (Frontend)
```javascript
async function updateBookStatus(bookId, newStatus) {
    try {
        // Get CSRF token first
        const tokenResponse = await fetch('/get_csrf_token.php');
        const { token } = await tokenResponse.json();
        
        // Update book status
        const formData = new FormData();
        formData.append('book_id', bookId);
        formData.append('status', newStatus);
        formData.append('csrf_token', token);
        
        const response = await fetch('/update_book_status.php', {
            method: 'POST',
            body: formData
        });
        
        const result = await response.json();
        if (result.success) {
            alert('Book status updated successfully');
        } else {
            alert('Error: ' + result.message);
        }
    } catch (error) {
        console.error('Error:', error);
        alert('An error occurred while updating the book status');
    }
}
```

## Best Practices

1. **Always use HTTPS** - Ensure all API requests are made over HTTPS
2. **Handle errors gracefully** - Implement proper error handling in your client code
3. **Validate input** - Always validate input on both client and server sides
4. **Use CSRF protection** - Include CSRF tokens in all state-changing requests
5. **Implement rate limiting** - Prevent abuse of the API
6. **Cache responses** - Cache static data to reduce server load
7. **Use proper HTTP methods** - Follow RESTful conventions

## Rate Limiting

To prevent abuse, the API implements rate limiting:
- 100 requests per minute per IP address for authenticated users
- 20 requests per minute per IP address for unauthenticated users

If rate limits are exceeded, the API will respond with:
```json
{
    "success": false,
    "message": "Too many requests. Please try again later.",
    "retry_after": 60
}
```

## Troubleshooting

### Common Issues

1. **CSRF Token Mismatch**
   - Ensure you're getting a fresh token for each session
   - Verify the token is included in the correct format

2. **Authentication Failures**
   - Check that the session cookie is being sent with requests
   - Verify user credentials are correct
   - Ensure the user account is active

3. **CORS Issues**
   - Make sure all API requests are made to the same origin
   - If using CORS, ensure proper headers are set on the server

### Debugging Tips

1. **Check Network Tab**
   - Inspect request/response headers and bodies in browser dev tools
   - Look for error messages in the console

2. **Verify Endpoint URLs**
   - Ensure you're using the correct endpoint URL
   - Check for typos in the URL

3. **Check Server Logs**
   - Review PHP error logs for server-side issues
   - Look for any error messages or stack traces

## Conclusion

The BookSwap API provides a robust interface for interacting with the application's core functionality. By following this documentation and best practices, you can build powerful integrations and custom interfaces on top of the BookSwap platform.
