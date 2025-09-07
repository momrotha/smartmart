<?php
/**
 * SmartMart - Employee Model
 * Handles employee authentication and management
 */

require_once __DIR__ . '/BaseModel.php';
require_once __DIR__ . '/../config/constants.php';

class Employee extends BaseModel {
    protected $table = 'tblEmployee';
    protected $primaryKey = 'employee_id';
    
    /**
     * Authenticate employee login
     */
    public function authenticate($username, $password) {
        $sql = "SELECT * FROM {$this->table} WHERE (username = :username OR email = :username) AND is_active = 1";
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':username', $username);
        $stmt->execute();
        
        $employee = $stmt->fetch();
        
        if ($employee && password_verify($password, $employee['password_hash'])) {
            // Update last login
            $this->updateLastLogin($employee['employee_id']);
            return $employee;
        }
        
        return false;
    }
    
    /**
     * Create new employee
     */
    public function createEmployee($data) {
        // Validate required fields
        $required = ['username', 'email', 'password', 'full_name', 'employee_code'];
        $missing = $this->validateRequired($data, $required);
        
        if (!empty($missing)) {
            throw new Exception('Missing required fields: ' . implode(', ', $missing));
        }
        
        // Check if username, email, or employee code already exists
        if ($this->usernameExists($data['username'])) {
            throw new Exception('Username already exists');
        }
        
        if ($this->emailExists($data['email'])) {
            throw new Exception('Email already exists');
        }
        
        if ($this->employeeCodeExists($data['employee_code'])) {
            throw new Exception('Employee code already exists');
        }
        
        // Hash password
        $data['password_hash'] = password_hash($data['password'], PASSWORD_DEFAULT);
        unset($data['password']);
        
        // Set default role if not provided
        if (!isset($data['role'])) {
            $data['role'] = ROLE_EMPLOYEE;
        }
        
        // Sanitize data
        $data = $this->sanitize($data);
        
        return $this->create($data);
    }
    
    /**
     * Update employee profile
     */
    public function updateProfile($id, $data) {
        // Remove sensitive fields
        unset($data['password_hash'], $data['employee_id'], $data['employee_code']);
        
        // Hash new password if provided
        if (isset($data['password']) && !empty($data['password'])) {
            $data['password_hash'] = password_hash($data['password'], PASSWORD_DEFAULT);
            unset($data['password']);
        }
        
        $data = $this->sanitize($data);
        return $this->update($id, $data);
    }
    
    /**
     * Get employees by role
     */
    public function getByRole($role) {
        return $this->findAll(['role' => $role, 'is_active' => 1], 'full_name ASC');
    }
    
    /**
     * Get active employees
     */
    public function getActiveEmployees() {
        return $this->findAll(['is_active' => 1], 'full_name ASC');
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
     * Check if employee code exists
     */
    public function employeeCodeExists($code) {
        $sql = "SELECT COUNT(*) as count FROM {$this->table} WHERE employee_code = :code";
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':code', $code);
        $stmt->execute();
        $result = $stmt->fetch();
        return $result['count'] > 0;
    }
    
    /**
     * Generate unique employee code
     */
    public function generateEmployeeCode() {
        do {
            $code = 'EMP' . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
        } while ($this->employeeCodeExists($code));
        
        return $code;
    }
    
    /**
     * Update last login timestamp
     */
    private function updateLastLogin($id) {
        $sql = "UPDATE {$this->table} SET updated_at = CURRENT_TIMESTAMP WHERE employee_id = :id";
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':id', $id);
        return $stmt->execute();
    }
}
?>
