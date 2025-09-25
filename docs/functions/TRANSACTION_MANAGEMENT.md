# Transaction Management in BookSwap

## Table of Contents
1. [Introduction to Database Transactions](#introduction-to-database-transactions)
2. [Transaction Functions](#transaction-functions)
3. [Transaction Lifecycle](#transaction-lifecycle)
4. [Example Scenario: Book Exchange](#example-scenario-book-exchange)
5. [Error Handling and Rollbacks](#error-handling-and-rollbacks)
6. [Best Practices](#best-practices)
7. [Common Pitfalls](#common-pitfalls)
8. [Troubleshooting](#troubleshooting)

## Introduction to Database Transactions

A database transaction is a sequence of operations performed as a single logical unit of work. Transactions ensure data integrity by following the ACID properties:

- **Atomicity**: All operations complete successfully or none do
- **Consistency**: Data remains in a consistent state
- **Isolation**: Concurrent transactions don't interfere
- **Durability**: Completed transactions persist after system failures

## Transaction Functions

### 1. `beginTransaction()`
Starts a new transaction.

```php
/**
 * Begin a database transaction
 * @return bool True on success, false on failure
 */
function beginTransaction() {
    try {
        $pdo = DB::getInstance();
        return $pdo->beginTransaction();
    } catch (PDOException $e) {
        error_log('Error beginning transaction: ' . $e->getMessage());
        return false;
    }
}
```

### 2. `commit()`
Commits the current transaction.

```php
/**
 * Commit a database transaction
 * @return bool True on success, false on failure
 */
function commit() {
    try {
        $pdo = DB::getInstance();
        return $pdo->commit();
    } catch (PDOException $e) {
        error_log('Error committing transaction: ' . $e->getMessage());
        return false;
    }
}
```

### 3. `rollback()`
Rolls back the current transaction.

```php
/**
 * Rollback a database transaction
 * @return bool True on success, false on failure
 */
function rollback() {
    try {
        $pdo = DB::getInstance();
        return $pdo->rollBack();
    } catch (PDOException $e) {
        error_log('Error rolling back transaction: ' . $e->getMessage());
        return false;
    }
}
```

## Transaction Lifecycle

1. **Begin Transaction**
   - Start with `beginTransaction()`
   - All subsequent operations become part of this transaction

2. **Execute Operations**
   - Perform database operations (INSERT, UPDATE, DELETE)
   - Operations can be rolled back if needed

3. **Commit or Rollback**
   - `commit()` makes changes permanent
   - `rollback()` undoes all changes
   - Must be called explicitly

## Example Scenario: Book Exchange

Let's walk through a book exchange between two users:

### 1. Initial Setup
```php
// Include necessary files
require_once 'includes/db.php';
require_once 'models/Book.php';
require_once 'models/Exchange.php';

// Start transaction
$transaction_started = beginTransaction();
if (!$transaction_started) {
    die("Failed to start transaction");
}

try {
    // 1. Get book details
    $book = new Book($db);
    $book->id = $_POST['book_id'];
    $book->getDetails();
    
    // 2. Check if book is available
    if ($book->status !== 'available') {
        throw new Exception('الكتاب غير متاح حالياً');
    }
    
    // 3. Create exchange record
    $exchange = new Exchange($db);
    $exchange->book_id = $book->id;
    $exchange->requester_id = $_SESSION['user_id'];
    $exchange->owner_id = $book->user_id;
    $exchange->status = 'pending';
    
    if (!$exchange->create()) {
        throw new Exception('فشل في إنشاء طلب التبادل');
    }
    
    // 4. Update book status
    $book->status = 'reserved';
    if (!$book->updateStatus()) {
        throw new Exception('فشل في تحديث حالة الكتاب');
    }
    
    // 5. Send notification to book owner
    $notification = new Notification($db);
    $notification->user_id = $book->user_id;
    $notification->message = 'لديك طلب تبادل جديد لكتابك: ' . $book->title;
    $notification->type = 'exchange_request';
    $notification->related_id = $exchange->id;
    
    if (!$notification->create()) {
        throw new Exception('فشل في إرسال الإشعار');
    }
    
    // If we got here, commit the transaction
    if (commit()) {
        $_SESSION['success'] = 'تم إرسال طلب التبادل بنجاح';
        header('Location: my_exchanges.php');
        exit();
    } else {
        throw new Exception('فشل في تأكيد العملية');
    }
    
} catch (Exception $e) {
    // Something went wrong, rollback
    rollback();
    $_SESSION['error'] = $e->getMessage();
    header('Location: ' . $_SERVER['HTTP_REFERER']);
    exit();
}
```

## Error Handling and Rollbacks

### 1. Automatic Rollback on Exception
When an exception is thrown within a try-catch block, the transaction is automatically rolled back:

```php
try {
    beginTransaction();
    // Database operations...
    commit();
} catch (Exception $e) {
    // Automatic rollback happens here
    error_log("Transaction failed: " . $e->getMessage());
}
```

### 2. Manual Rollback
You can manually rollback if needed:

```php
beginTransaction();

// Some operation fails
if (!$some_operation) {
    rollback();
    return false;
}

// Continue with other operations
commit();
```

## Best Practices

1. **Keep Transactions Short**
   - Start transactions as late as possible
   - Commit or rollback as soon as possible

2. **Handle Errors Gracefully**
   - Always use try-catch blocks
   - Log detailed error messages
   - Show user-friendly error messages

3. **Nested Transactions**
   - PDO supports savepoints for nested transactions
   - Use `$pdo->beginTransaction()` directly for nested transactions

4. **Isolation Levels**
   - Set appropriate isolation level if needed:
   ```php
   $pdo->exec('SET TRANSACTION ISOLATION LEVEL READ COMMITTED');
   ```

## Common Pitfalls

1. **Forgetting to Commit**
   - Always ensure every beginTransaction() has a corresponding commit() or rollback()

2. **Long-Running Transactions**
   - Can cause locks and performance issues
   - Break large transactions into smaller ones when possible

3. **Not Handling Deadlocks**
   - Implement retry logic for deadlocks:
   ```php
   $max_retries = 3;
   $retry_count = 0;
   
   while ($retry_count < $max_retries) {
       try {
           beginTransaction();
           // ... operations ...
           commit();
           break;
       } catch (PDOException $e) {
           if (strpos($e->getMessage(), 'Deadlock') !== false && $retry_count < $max_retries - 1) {
               $retry_count++;
               usleep(100000 * $retry_count); // Wait before retry
               continue;
           }
           rollback();
           throw $e;
       }
   }
   ```

## Troubleshooting

### 1. Transaction Not Starting
```php
if (!beginTransaction()) {
    $error = error_get_last();
    error_log("Failed to start transaction: " . $error['message']);
    // Handle error
}
```

### 2. Checking Transaction Status
```php
$pdo = DB::getInstance();
$in_transaction = $pdo->inTransaction(); // Returns true if in transaction
```

### 3. Debugging Lock Issues
```sql
-- Check for locks in MySQL
SHOW OPEN TABLES WHERE In_use > 0;

-- Check running transactions
SHOW PROCESSLIST;
```

### 4. Transaction Timeout
```php
// Set timeout (in seconds)
$pdo->exec('SET SESSION innodb_lock_wait_timeout = 50');
```

## Conclusion

Proper transaction management is crucial for maintaining data integrity in BookSwap. By following the patterns and best practices outlined in this document, you can ensure that your database operations are reliable and consistent, even in the face of errors or system failures.
