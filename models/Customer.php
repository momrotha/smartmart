<?php
/**
 * SmartMart - Customer Model
 * Handles customer management
 */

require_once __DIR__ . '/BaseModel.php';

class Customer extends BaseModel {
    protected $table = 'tblCustomer';
    protected $primaryKey = 'customer_id';
    
    /**
     * Create new customer
     */
    public function createCustomer($data) {
        // Validate required fields
        $required = ['full_name'];
        $missing = $this->validateRequired($data, $required);
        
        if (!empty($missing)) {
            throw new Exception('Missing required fields: ' . implode(', ', $missing));
        }
        
        // Generate unique customer code
        $data['customer_code'] = $this->generateCustomerCode();
        
        // Check if email already exists (if provided)
        if (!empty($data['email']) && $this->emailExists($data['email'])) {
            throw new Exception('Email already exists');
        }
        
        $data['loyalty_points'] = $data['loyalty_points'] ?? 0;
        $data['total_purchases'] = $data['total_purchases'] ?? 0.00;
        $data['is_active'] = $data['is_active'] ?? 1;
        
        $data = $this->sanitize($data);
        return $this->create($data);
    }
    
    /**
     * Update customer
     */
    public function updateCustomer($id, $data) {
        unset($data['customer_id'], $data['customer_code']);
        
        // Check if email exists for other customers
        if (isset($data['email']) && !empty($data['email'])) {
            $existing = $this->query(
                "SELECT customer_id FROM {$this->table} WHERE email = :email AND customer_id != :id",
                [':email' => $data['email'], ':id' => $id]
            );
            if (!empty($existing)) {
                throw new Exception('Email already exists');
            }
        }
        
        $data = $this->sanitize($data);
        return $this->update($id, $data);
    }
    
    /**
     * Search customers
     */
    public function searchCustomers($search, $limit = 20) {
        $sql = "SELECT * FROM {$this->table} 
                WHERE (full_name LIKE :search OR customer_code LIKE :search OR email LIKE :search OR phone LIKE :search)
                AND is_active = 1
                ORDER BY full_name ASC
                LIMIT {$limit}";
        
        return $this->query($sql, [':search' => "%{$search}%"]);
    }
    
    /**
     * Get customer purchase history
     */
    public function getPurchaseHistory($customerId, $limit = 10) {
        $sql = "SELECT o.*, COUNT(od.detail_id) as item_count
                FROM tblOrder o
                LEFT JOIN tblOrder_Detail od ON o.order_id = od.order_id
                WHERE o.customer_id = :customer_id
                GROUP BY o.order_id
                ORDER BY o.order_date DESC
                LIMIT {$limit}";
        
        return $this->query($sql, [':customer_id' => $customerId]);
    }
    
    /**
     * Update loyalty points
     */
    public function updateLoyaltyPoints($customerId, $points, $operation = 'add') {
        $customer = $this->find($customerId);
        if (!$customer) {
            throw new Exception('Customer not found');
        }
        
        $newPoints = $operation === 'add' 
            ? $customer['loyalty_points'] + $points 
            : $customer['loyalty_points'] - $points;
        
        if ($newPoints < 0) {
            $newPoints = 0;
        }
        
        return $this->update($customerId, ['loyalty_points' => $newPoints]);
    }
    
    /**
     * Update total purchases
     */
    public function updateTotalPurchases($customerId, $amount) {
        $customer = $this->find($customerId);
        if (!$customer) {
            throw new Exception('Customer not found');
        }
        
        $newTotal = $customer['total_purchases'] + $amount;
        
        return $this->update($customerId, ['total_purchases' => $newTotal]);
    }
    
    /**
     * Check if email exists
     */
    public function emailExists($email) {
        $result = $this->query("SELECT COUNT(*) as count FROM {$this->table} WHERE email = :email", [':email' => $email]);
        return $result[0]['count'] > 0;
    }
    
    /**
     * Generate unique customer code
     */
    public function generateCustomerCode() {
        do {
            $code = 'CUST' . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
        } while ($this->customerCodeExists($code));
        
        return $code;
    }
    
    /**
     * Check if customer code exists
     */
    public function customerCodeExists($code) {
        $result = $this->query("SELECT COUNT(*) as count FROM {$this->table} WHERE customer_code = :code", [':code' => $code]);
        return $result[0]['count'] > 0;
    }
    
    /**
     * Get top customers by purchases
     */
    public function getTopCustomers($limit = 10) {
        $sql = "SELECT * FROM {$this->table} 
                WHERE is_active = 1 AND total_purchases > 0
                ORDER BY total_purchases DESC
                LIMIT {$limit}";
        
        return $this->query($sql);
    }
}
?>
