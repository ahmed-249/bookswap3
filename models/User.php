<?php
class User {
    private $conn;
    private $table_name = "users";

    public $id;
    public $username;
    public $password;
    public $phone;
    public $email;
    public $city_id;
    public $profile_image;
    public $is_admin;
    public $is_active;
    public $created_at;
    public $updated_at;
    public $safety_disclaimer_acknowledged_at;
    public $city_name;
    public $state_name;
    public $books_count;

    public function __construct($db) {
        $this->conn = $db;
    }
    
    // Check if email exists
    public function emailExists() {
        $query = "SELECT id, username, password, email, phone, city_id, profile_image, is_admin, safety_disclaimer_acknowledged_at 
                 FROM " . $this->table_name . " 
                 WHERE email = ? 
                 LIMIT 0,1";
        
        $stmt = $this->conn->prepare($query);
        $this->email = htmlspecialchars(strip_tags($this->email));
        $stmt->bindParam(1, $this->email);
        $stmt->execute();
        
        if ($stmt->rowCount() > 0) {
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            $this->id = $row['id'];
            $this->username = $row['username'];
            $this->password = $row['password'];
            $this->phone = $row['phone'];
            $this->email = $row['email'];
            $this->city_id = $row['city_id'];
            $this->profile_image = $row['profile_image'];
            $this->is_admin = $row['is_admin'];
            $this->safety_disclaimer_acknowledged_at = $row['safety_disclaimer_acknowledged_at'];
            return true;
        }
        return false;
    }
    
    // Get user by ID
    public function getById($id) {
        $query = "SELECT u.*, c.name as city_name, s.name as state_name, 
                 (SELECT COUNT(*) FROM books WHERE user_id = u.id) as books_count
                 FROM " . $this->table_name . " u
                 LEFT JOIN cities c ON u.city_id = c.id
                 LEFT JOIN states s ON c.state_id = s.id
                 WHERE u.id = ?
                 LIMIT 0,1";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $id);
        $stmt->execute();
        
        if ($stmt->rowCount() > 0) {
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            $this->id = $row['id'];
            $this->username = $row['username'];
            $this->password = $row['password'];
            $this->email = $row['email'];
            $this->phone = $row['phone'];
            $this->city_id = $row['city_id'];
            $this->profile_image = $row['profile_image'] ?? null;
            $this->is_admin = $row['is_admin'] ?? 0;
            $this->is_active = $row['is_active'] ?? 1; // Default to active if column doesn't exist
            $this->created_at = $row['created_at'] ?? date('Y-m-d H:i:s');
            $this->updated_at = $row['updated_at'] ?? date('Y-m-d H:i:s');
            $this->city_name = $row['city_name'] ?? null;
            $this->state_name = $row['state_name'] ?? null;
            $this->books_count = $row['books_count'] ?? 0;
            return true;
        }
        return false;
    }
    
    // Update user profile
    public function update() {
        $query = "UPDATE " . $this->table_name . " 
                 SET username = :username, 
                     email = :email, 
                     phone = :phone, 
                     city_id = :city_id, 
                     updated_at = CURRENT_TIMESTAMP
                 WHERE id = :id";
        
        $stmt = $this->conn->prepare($query);
        
        // Sanitize
        $this->username = htmlspecialchars(strip_tags($this->username));
        $this->email = htmlspecialchars(strip_tags($this->email));
        $this->phone = htmlspecialchars(strip_tags($this->phone));
        $this->city_id = (int)$this->city_id;
        $this->id = (int)$this->id;
        
        // Bind values
        $stmt->bindParam(':username', $this->username);
        $stmt->bindParam(':email', $this->email);
        $stmt->bindParam(':phone', $this->phone);
        $stmt->bindParam(':city_id', $this->city_id);
        $stmt->bindParam(':id', $this->id);
        
        // Execute query
        if($stmt->execute()) {
            return true;
        }
        return false;
    }
    
    // Update user password
    public function updatePassword($new_password) {
        $query = "UPDATE " . $this->table_name . " 
                 SET password = :password, 
                     updated_at = CURRENT_TIMESTAMP 
                 WHERE id = :id";
        
        $stmt = $this->conn->prepare($query);
        
        // Hash the new password
        $hashed_password = password_hash($new_password, PASSWORD_BCRYPT);
        
        // Bind values
        $stmt->bindParam(':password', $hashed_password);
        $stmt->bindParam(':id', $this->id);
        
        // Execute query
        if($stmt->execute()) {
            return true;
        }
        return false;
    }
    
    // Update profile image
    public function updateProfileImage($image_path) {
        $query = "UPDATE " . $this->table_name . " 
                 SET profile_image = :profile_image, 
                     updated_at = CURRENT_TIMESTAMP 
                 WHERE id = :id";
        
        $stmt = $this->conn->prepare($query);
        
        // Sanitize
        $image_path = htmlspecialchars(strip_tags($image_path));
        
        // Bind values
        $stmt->bindParam(':profile_image', $image_path);
        $stmt->bindParam(':id', $this->id);
        
        // Execute query
        if($stmt->execute()) {
            $this->profile_image = $image_path;
            return true;
        }
        return false;
    }
    
    // Check if a remember token exists and is valid
    public function validateRememberToken($token) {
        $query = "SELECT user_id FROM remember_tokens 
                 WHERE token = :token 
                 AND expires_at > NOW() 
                 LIMIT 1";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':token', $token);
        $stmt->execute();
        
        if ($stmt->rowCount() > 0) {
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return $row['user_id'];
        }
        return false;
    }
    
    // Create a new remember token
    public function createRememberToken($user_id, $token, $expiry_days = 30, $user_agent = null, $ip_address = null) {
        $expires_at = date('Y-m-d H:i:s', strtotime("+{$expiry_days} days"));
        
        $query = "INSERT INTO remember_tokens 
                 (user_id, token, expires_at, user_agent, ip_address) 
                 VALUES (:user_id, :token, :expires_at, :user_agent, :ip_address)";
        
        $stmt = $this->conn->prepare($query);
        
        // Bind values
        $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
        $stmt->bindParam(':token', $token);
        $stmt->bindParam(':expires_at', $expires_at);
        $stmt->bindParam(':user_agent', $user_agent);
        $stmt->bindParam(':ip_address', $ip_address);
        
        return $stmt->execute();
    }
    
    // Delete a remember token
    public function deleteRememberToken($token) {
        $query = "DELETE FROM remember_tokens WHERE token = :token";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':token', $token);
        return $stmt->execute();
    }
    
    // Delete all remember tokens for a user
    public function deleteAllRememberTokens($user_id) {
        $query = "DELETE FROM remember_tokens WHERE user_id = :user_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
        return $stmt->execute();
    }
    
    // Create a password reset token
    public function createPasswordResetToken($email, $token) {
        $query = "INSERT INTO password_resets (email, token) 
                 VALUES (:email, :token) 
                 ON DUPLICATE KEY UPDATE token = :token, created_at = CURRENT_TIMESTAMP";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':email', $email);
        $stmt->bindParam(':token', $token);
        return $stmt->execute();
    }
    
    // Validate password reset token
    public function validatePasswordResetToken($token) {
        $query = "SELECT email FROM password_resets 
                 WHERE token = :token 
                 AND created_at >= DATE_SUB(NOW(), INTERVAL 1 HOUR)
                 LIMIT 1";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':token', $token);
        $stmt->execute();
        
        if ($stmt->rowCount() > 0) {
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return $row['email'];
        }
        return false;
    }
    
    // Delete password reset token
    public function deletePasswordResetToken($token) {
        $query = "DELETE FROM password_resets WHERE token = :token";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':token', $token);
        return $stmt->execute();
    }

    public function create() {
        $query = "INSERT INTO " . $this->table_name . " 
                  (username, password, phone, email, city_id, profile_image, is_admin) 
                  VALUES 
                  (:username, :password, :phone, :email, :city_id, :profile_image, :is_admin)";
        
        $stmt = $this->conn->prepare($query);
        
        // Sanitize input
        $this->username = htmlspecialchars(strip_tags($this->username));
        $this->phone = htmlspecialchars(strip_tags($this->phone));
        $this->email = htmlspecialchars(strip_tags($this->email));
        $this->city_id = htmlspecialchars(strip_tags($this->city_id));
        $this->is_admin = $this->is_admin ? 1 : 0;
        
        // Hash the password
        $hashed_password = password_hash($this->password, PASSWORD_BCRYPT);
        
        // Bind values
        $stmt->bindParam(":username", $this->username);
        $stmt->bindParam(":password", $hashed_password);
        $stmt->bindParam(":phone", $this->phone);
        $stmt->bindParam(":email", $this->email);
        $stmt->bindParam(":city_id", $this->city_id);
        $stmt->bindParam(":profile_image", $this->profile_image);
        $stmt->bindParam(":is_admin", $this->is_admin);
        
        if($stmt->execute()) {
            $this->id = $this->conn->lastInsertId();
            return true;
        }
        
        return false;
    }
    
    // Update safety disclaimer acknowledgment timestamp
    public function updateSafetyDisclaimerAcknowledgedAt($datetime) {
        $query = "UPDATE " . $this->table_name . " SET safety_disclaimer_acknowledged_at = :datetime WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':datetime', $datetime);
        $stmt->bindParam(':id', $this->id);
        $result = $stmt->execute();
        if (!$result) {
            $errorInfo = $stmt->errorInfo();
            error_log('DB Update Error: ' . print_r($errorInfo, true));
        }
        return $result;
    }
}
?>
