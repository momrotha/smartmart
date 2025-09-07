<?php
/**
 * SmartMart - User Model (Owner)
 * Handles owner authentication and management
 */

require_once __DIR__ . '/BaseModel.php';
require_once __DIR__ . '/../config/constants.php';

class User extends BaseModel {
    protected $table = 'tblOwner';
    protected $primaryKey = 'owner_id';
    
    /**
     * Authenticate user login
     */
    public function authenticate($username, $password) {
        $sql = "SELECT * FROM {$this->table} WHERE (username = :username OR email = :username) AND is_active = 1";
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':username', $username);
        $stmt->execute();
        
        $user = $stmt->fetch();
        
        if ($user && password_verify($password, $user['password_hash'])) {
            // Update last login
            $this->updateLastLogin($user['owner_id']);
            return $user;
        }
        
        return false;
    }
    
    /**
     * Create new owner account
     */
    public function createOwner($data) {
        // Validate required fields
        $required = ['username', 'email', 'password', 'full_name'];
        $missing = $this->validateRequired($data, $required);
        
        if (!empty($missing)) {
            throw new Exception('Missing required fields: ' . implode(', ', $missing));
        }
        
        // Check if username or email already exists
        if ($this->usernameExists($data['username'])) {
            throw new Exception('Username already exists');
        }
        
        if ($this->emailExists($data['email'])) {
            throw new Exception('Email already exists');
        }
        
        // Hash password
        $data['password_hash'] = password_hash($data['password'], PASSWORD_DEFAULT);
        unset($data['password']);
        
        // Sanitize data
        $data = $this->sanitize($data);
        
        return $this->create($data);
    }
    
    /**
     * Update owner profile
     */
    public function updateProfile($id, $data) {
        // Remove sensitive fields that shouldn't be updated directly
        unset($data['password_hash'], $data['owner_id']);
        
        // Hash new password if provided
        if (isset($data['password']) && !empty($data['password'])) {
            $data['password_hash'] = password_hash($data['password'], PASSWORD_DEFAULT);
            unset($data['password']);
        }
        
        $data = $this->sanitize($data);
        return $this->update($id, $data);
    }
    
    /**
     * Change password
     */
    public function changePassword($id, $currentPassword, $newPassword) {
        $user = $this->find($id);
        
        if (!$user || !password_verify($currentPassword, $user['password_hash'])) {
            throw new Exception('Current password is incorrect');
        }
        
        if (strlen($newPassword) < PASSWORD_MIN_LENGTH) {
            throw new Exception('Password must be at least ' . PASSWORD_MIN_LENGTH . ' characters long');
        }
        
        $data = ['password_hash' => password_hash($newPassword, PASSWORD_DEFAULT)];
        return $this->update($id, $data);
    }
    
    /**
     * Check if username exists
     */
    public function usernameExists($username) {
        $sql = "SELECT COUNT(*) as count FROM {$this->table} WHERE username = :username";
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':username', $username);
        $stmt->execute();
        $result = $stmt->fetch();
        return $result['count'] > 0;
    }
    
    /**
     * Check if email exists
     */
    public function emailExists($email) {
        $sql = "SELECT COUNT(*) as count FROM {$this->table} WHERE email = :email";
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':email', $email);
        $stmt->execute();
        $result = $stmt->fetch();
        return $result['count'] > 0;
    }
    
    /**
     * Update last login timestamp
     */
    private function updateLastLogin($id) {
        $sql = "UPDATE {$this->table} SET updated_at = CURRENT_TIMESTAMP WHERE owner_id = :id";
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':id', $id);
        return $stmt->execute();
    }
    
    /**
     * Get user by email for password reset
     */
    public function findByEmail($email) {
        $sql = "SELECT * FROM {$this->table} WHERE email = :email AND is_active = 1";
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':email', $email);
        $stmt->execute();
        return $stmt->fetch();
    }
}
?>
