<?php
class City {
    // Database connection and table name
    private $conn;
    private $table_name = "cities";

    // Object properties
    public $id;
    public $state_id;
    public $name;

    // Constructor with database connection
    public function __construct($db) {
        $this->conn = $db;
    }

    // Read all cities
    public function read() {
        $query = "SELECT id, state_id, name 
                  FROM " . $this->table_name . " 
                  ORDER BY name ASC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        
        return $stmt;
    }

    // Get single city by ID
    public function readOne() {
        $query = "SELECT id, state_id, name 
                  FROM " . $this->table_name . " 
                  WHERE id = ? 
                  LIMIT 0,1";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $this->id);
        $stmt->execute();
        
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if($row) {
            $this->state_id = $row['state_id'];
            $this->name = $row['name'];
            return true;
        }
        
        return false;
    }

    // Create new city
    public function create() {
        $query = "INSERT INTO " . $this->table_name . " 
                  SET state_id = :state_id, 
                      name = :name";
        
        $stmt = $this->conn->prepare($query);
        
        // Sanitize input
        $this->state_id = htmlspecialchars(strip_tags($this->state_id));
        $this->name = htmlspecialchars(strip_tags($this->name));
        
        // Bind values
        $stmt->bindParam(":state_id", $this->state_id);
        $stmt->bindParam(":name", $this->name);
        
        if($stmt->execute()) {
            return true;
        }
        
        return false;
    }

    // Update a city
    public function update() {
        $query = "UPDATE " . $this->table_name . " 
                  SET state_id = :state_id, 
                      name = :name 
                  WHERE id = :id";
        
        $stmt = $this->conn->prepare($query);
        
        // Sanitize input
        $this->state_id = htmlspecialchars(strip_tags($this->state_id));
        $this->name = htmlspecialchars(strip_tags($this->name));
        $this->id = htmlspecialchars(strip_tags($this->id));
        
        // Bind values
        $stmt->bindParam(":state_id", $this->state_id);
        $stmt->bindParam(":name", $this->name);
        $stmt->bindParam(":id", $this->id);
        
        if($stmt->execute()) {
            return true;
        }
        
        return false;
    }

    // Delete a city
    public function delete() {
        $query = "DELETE FROM " . $this->table_name . " WHERE id = ?";
        
        $stmt = $this->conn->prepare($query);
        $this->id = htmlspecialchars(strip_tags($this->id));
        $stmt->bindParam(1, $this->id);
        
        if($stmt->execute()) {
            return true;
        }
        
        return false;
    }

    // Read all cities by state_id
    public function readByState($state_id) {
        $query = "SELECT id, state_id, name FROM " . $this->table_name . " WHERE state_id = :state_id ORDER BY name ASC";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':state_id', $state_id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt;
    }
}
?>
