<?php
/**
 * Book Model
 * 
 * Handles all database operations related to books
 */

class Book {
    // Database connection and table name
    private $conn;
    private $table_name = "books";
    
    // Object properties
    public $id;
    public $user_id;
    public $title;
    public $slug;
    public $author;
    public $isbn;
    public $publisher;
    public $year_published;
    public $language;
    public $edition;
    public $pages;
    public $image_path;
    public $description;
    public $condition;
    public $status;
    public $views;
    public $city_id;
    public $created_at;
    public $updated_at;
    
    // Additional properties for joined data
    public $username;
    public $email;
    public $phone;
    public $user_image;
    public $city_name;
    public $category_ids;
    public $category_names;
    
    /**
     * Constructor with database connection
     * 
     * @param PDO $db Database connection
     */
    public function __construct($db) {
        $this->conn = $db;
    }
    
    /**
     * Read all books
     * 
     * @return PDOStatement
     */
    public function read() {
        $query = "SELECT * FROM " . $this->table_name . " ORDER BY created_at DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt;
    }
    
    /**
     * Read books by user ID with pagination
     * 
     * @param int $user_id User ID
     * @param int $offset Offset for pagination
     * @param int $limit Limit for pagination
     * @return PDOStatement
     */
    public function readByUserPaginated($user_id, $offset = 0, $limit = 10) {
        $query = "SELECT b.*, 
                 (SELECT GROUP_CONCAT(cat.name SEPARATOR ', ') 
                  FROM book_categories bc 
                  JOIN categories cat ON bc.category_id = cat.id 
                  WHERE bc.book_id = b.id) as categories
                 FROM " . $this->table_name . " b 
                 WHERE b.user_id = :user_id 
                 ORDER BY b.created_at DESC
                 LIMIT :limit OFFSET :offset";
        
        $stmt = $this->conn->prepare($query);
        
        // Sanitize and bind parameters
        $user_id = (int)$user_id;
        $offset = (int)$offset;
        $limit = (int)$limit;
        
        $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
        $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
        $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
        
        $stmt->execute();
        return $stmt;
    }
    
    /**
     * Read books by user ID (non-paginated, for backward compatibility)
     * 
     * @param int $user_id User ID
     * @return PDOStatement
     */
    public function readByUser($user_id) {
        return $this->readByUserPaginated($user_id, 0, 1000);
    }
    
    /**
     * Get single book by ID with user and category information
     * 
     * @param int $id Book ID
     * @return bool True if found, false otherwise
     */
    public function getById($id) {
        $query = "SELECT b.*, u.city_id as user_city_id, c.name as city_name, u.username, u.email, u.phone, u.profile_image as user_image,
                 (SELECT GROUP_CONCAT(cat.id) FROM book_categories bc 
                  JOIN categories cat ON bc.category_id = cat.id 
                  WHERE bc.book_id = b.id) as category_ids,
                 (SELECT GROUP_CONCAT(cat.name SEPARATOR ', ') FROM book_categories bc 
                  JOIN categories cat ON bc.category_id = cat.id 
                  WHERE bc.book_id = b.id) as category_names
                 FROM " . $this->table_name . " b 
                 LEFT JOIN users u ON b.user_id = u.id 
                 LEFT JOIN cities c ON u.city_id = c.id 
                 WHERE b.id = :id 
                 LIMIT 1";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($row) {
            $this->setPropertiesFromRow($row);
            return true;
        }
        
        return false;
    }
    
    /**
     * Create new book
     * 
     * @return int|false Book ID on success, false on failure
     */
    public function create() {
        $query = "INSERT INTO " . $this->table_name . " 
                 (user_id, title, author, description, `condition`, language, pages, image_path, created_at, updated_at) 
                 VALUES 
                 (:user_id, :title, :author, :description, :condition, :language, :pages, :image_path, NOW(), NOW())";
        
        $stmt = $this->conn->prepare($query);
        
        // Sanitize and bind values
        $this->sanitizeAndBindCreate($stmt);
        
        if ($stmt->execute()) {
            return $this->conn->lastInsertId();
        }
        
        return false;
    }
    
    /**
     * Update a book
     * 
     * @return bool True on success, false on failure
     */
    public function update() {
        $query = "UPDATE " . $this->table_name . " 
                 SET title = :title, author = :author, language = :language, pages = :pages, 
                     description = :description, `condition` = :condition, status = :status, 
                     image_path = :image_path, updated_at = NOW() 
                 WHERE id = :id";
        
        $stmt = $this->conn->prepare($query);
        
        // Sanitize and bind values
        $this->sanitizeAndBindUpdate($stmt);
        
        return $stmt->execute();
    }
    
    /**
     * Delete a book
     * 
     * @return bool True on success, false on failure
     */
    public function delete() {
        // Get book data before deletion for file cleanup
        $book_data = null;
        if ($this->id) {
            $query = "SELECT image_path FROM " . $this->table_name . " WHERE id = :id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':id', $this->id, PDO::PARAM_INT);
            $stmt->execute();
            $book_data = $stmt->fetch(PDO::FETCH_ASSOC);
        }
        
        // Delete book categories first
        if ($this->id) {
            $this->deleteAllCategories($this->id);
        }
        
        // Delete the book
        $query = "DELETE FROM " . $this->table_name . " WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $this->id, PDO::PARAM_INT);
        
        if ($stmt->execute()) {
            // Clean up associated files
            if ($book_data) {
                $this->cleanupBookFiles($book_data);
            }
            return true;
        }
        
        return false;
    }
    
    /**
     * Add categories to a book
     * 
     * @param int $book_id Book ID
     * @param array $category_ids Array of category IDs
     * @return bool True on success, false on failure
     */
    public function addCategories($book_id, $category_ids) {
        if (empty($category_ids) || !is_array($category_ids)) {
            return false;
        }
        
        // Delete existing categories first
        $this->deleteAllCategories($book_id);
        
        // Insert new categories
        $query = "INSERT INTO book_categories (book_id, category_id) VALUES (:book_id, :category_id)";
        $stmt = $this->conn->prepare($query);
        
        foreach ($category_ids as $category_id) {
            $stmt->bindParam(':book_id', $book_id, PDO::PARAM_INT);
            $stmt->bindParam(':category_id', $category_id, PDO::PARAM_INT);
            
            if (!$stmt->execute()) {
                return false;
            }
        }
        
        return true;
    }
    
    /**
     * Delete all categories for a book
     * 
     * @param int|null $book_id Book ID (uses $this->id if null)
     * @return bool True on success, false on failure
     */
    public function deleteAllCategories($book_id = null) {
        $id = $book_id ?: $this->id;
        
        if (!$id) {
            return false;
        }
        
        $query = "DELETE FROM book_categories WHERE book_id = :book_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':book_id', $id, PDO::PARAM_INT);
        
        return $stmt->execute();
    }
    
    /**
     * Count books by user
     * 
     * @param int $user_id User ID
     * @return int Number of books
     */
    public function countByUser($user_id) {
        $query = "SELECT COUNT(*) FROM " . $this->table_name . " WHERE user_id = :user_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
        $stmt->execute();
        
        return (int)$stmt->fetchColumn();
    }
    
    /**
     * Increment book views
     * 
     * @param int $book_id Book ID
     * @return bool True on success, false on failure
     */
    public function incrementViews($book_id) {
        $query = "UPDATE " . $this->table_name . " SET views = views + 1 WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $book_id, PDO::PARAM_INT);
        
        return $stmt->execute();
    }
    
    /**
     * Update book status
     * 
     * @param int $book_id Book ID
     * @param string $status New status
     * @return bool True on success, false on failure
     */
    public function updateStatus($book_id, $status) {
        $valid_statuses = ['available', 'exchanged', 'reserved'];
        
        if (!in_array($status, $valid_statuses)) {
            return false;
        }
        
        $query = "UPDATE " . $this->table_name . " SET status = :status, updated_at = NOW() WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':status', $status);
        $stmt->bindParam(':id', $book_id, PDO::PARAM_INT);
        
        return $stmt->execute();
    }
    
    /**
     * Set object properties from database row
     * 
     * @param array $row Database row
     */
    private function setPropertiesFromRow($row) {
        $this->id = $row['id'];
        $this->title = $row['title'];
        $this->author = $row['author'];
        $this->description = $row['description'] ?? '';
        $this->condition = $row['condition'] ?? 'good';
        $this->pages = $row['pages'] ?? 0;
        $this->image_path = $row['image_path'] ?? '';
        $this->user_id = $row['user_id'];
        $this->city_id = $row['user_city_id'] ?? null;
        $this->city_name = $row['city_name'] ?? '';
        $this->created_at = $row['created_at'];
        $this->updated_at = $row['updated_at'];
        $this->username = $row['username'] ?? '';
        $this->email = $row['email'] ?? '';
        $this->phone = $row['phone'] ?? '';
        $this->user_image = $row['user_image'] ?? '';
        $this->category_ids = $row['category_ids'] ?? '';
        $this->category_names = $row['category_names'] ?? '';
    }
    
    /**
     * Sanitize and bind values for create operation
     * 
     * @param PDOStatement $stmt Prepared statement
     */
    private function sanitizeAndBindCreate($stmt) {
        $this->user_id = (int)$this->user_id;
        $this->title = htmlspecialchars(strip_tags($this->title));
        $this->author = htmlspecialchars(strip_tags($this->author));
        $this->description = htmlspecialchars(strip_tags($this->description));
        $this->condition = !empty($this->condition) ? htmlspecialchars(strip_tags($this->condition)) : 'good';
        $this->language = !empty($this->language) ? htmlspecialchars(strip_tags($this->language)) : 'العربية';
        $this->pages = !empty($this->pages) ? (int)$this->pages : 0;
        $this->image_path = !empty($this->image_path) ? htmlspecialchars(strip_tags($this->image_path)) : null;
        
        $stmt->bindParam(":user_id", $this->user_id, PDO::PARAM_INT);
        $stmt->bindParam(":title", $this->title);
        $stmt->bindParam(":author", $this->author);
        $stmt->bindParam(":description", $this->description);
        $stmt->bindParam(":condition", $this->condition);
        $stmt->bindParam(":language", $this->language);
        $stmt->bindParam(":pages", $this->pages, PDO::PARAM_INT);
        $stmt->bindParam(":image_path", $this->image_path);
    }
    
    /**
     * Sanitize and bind values for update operation
     * 
     * @param PDOStatement $stmt Prepared statement
     */
    private function sanitizeAndBindUpdate($stmt) {
        $this->title = htmlspecialchars(strip_tags($this->title));
        $this->author = htmlspecialchars(strip_tags($this->author));
        $this->description = htmlspecialchars(strip_tags($this->description));
        $this->condition = htmlspecialchars(strip_tags($this->condition));
        $this->language = htmlspecialchars(strip_tags($this->language));
        $this->pages = (int)$this->pages;
        $this->status = htmlspecialchars(strip_tags($this->status));
        $this->image_path = htmlspecialchars(strip_tags($this->image_path));
        $this->id = (int)$this->id;
        
        $stmt->bindParam(":title", $this->title);
        $stmt->bindParam(":author", $this->author);
        $stmt->bindParam(":description", $this->description);
        $stmt->bindParam(":condition", $this->condition);
        $stmt->bindParam(":language", $this->language);
        $stmt->bindParam(":pages", $this->pages, PDO::PARAM_INT);
        $stmt->bindParam(":status", $this->status);
        $stmt->bindParam(":image_path", $this->image_path);
        $stmt->bindParam(":id", $this->id, PDO::PARAM_INT);
    }
    
    /**
     * Clean up book files when book is deleted
     * 
     * @param array $book_data Book data containing file paths
     */
    protected function cleanupBookFiles($book_data) {
        if (!empty($book_data['image_path'])) {
            $file_path = $_SERVER['DOCUMENT_ROOT'] . '/' . ltrim($book_data['image_path'], '/');
            if (file_exists($file_path) && is_file($file_path)) {
                unlink($file_path);
            }
        }
    }
}
?>
