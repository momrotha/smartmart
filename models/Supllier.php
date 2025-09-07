<?php
/**
 * SmartMart - Supplier Model
 * Handles supplier management
 */

require_once __DIR__ . '/BaseModel.php';

class Supplier extends BaseModel {
    protected $table = 'tblSupplier';
    protected $primaryKey = 'supplier_id';
    
    /**
     * Create new supplier
     */
    public function createSupplier($data) {
        // Validate required fields
        $required = ['supplier_name'];
        $missing = $this->validateRequired($data, $required);
        
        if (!empty($missing)) {
            throw new Exception('Missing required fields: ' . implode(', ', $missing));
        }
        
        // Check if supplier name already exists
        if ($this->supplierNameExists($data['supplier_name'])) {
            throw new Exception('Supplier name already exists');
        }
        
        $data['is_active'] = $data['is_active'] ?? 1;
        $data = $this->sanitize($data);
        
        return $this->create($data);
    }
    
    /**
     * Update supplier
     */
    public function updateSupplier($id, $data) {
        unset($data['supplier_id']);
        
        // Check if supplier name exists for other suppliers
        if (isset($data['supplier_name'])) {
            $existing = $this->query(
                "SELECT supplier_id FROM {$this->table} WHERE supplier_name = :name AND supplier_id != :id",
                [':name' => $data['supplier_name'], ':id' => $id]
            );
            if (!empty($existing)) {
                throw new Exception('Supplier name already exists');
            }
        }
        
        $data = $this->sanitize($data);
        return $this->update($id, $data);
    }
    
    /**
     * Get active suppliers
     */
    public function getActiveSuppliers() {
        return $this->findAll(['is_active' => 1], 'supplier_name ASC');
    }
    
    /**
     * Get suppliers with product count
     */
    public function getSuppliersWithProductCount() {
        $sql = "SELECT s.*, COUNT(p.product_id) as product_count
                FROM {$this->table} s
                LEFT JOIN tblProduct p ON s.supplier_id = p.supplier_id AND p.status = 'active'
                GROUP BY s.supplier_id
                ORDER BY s.supplier_name ASC";
        
        return $this->query($sql);
    }
    
    /**
     * Check if supplier name exists
     */
    public function supplierNameExists($name) {
        $result = $this->query("SELECT COUNT(*) as count FROM {$this->table} WHERE supplier_name = :name", [':name' => $name]);
        return $result[0]['count'] > 0;
    }
    
    /**
     * Check if supplier can be deleted
     */
    public function canDelete($id) {
        $result = $this->query("SELECT COUNT(*) as count FROM tblProduct WHERE supplier_id = :id", [':id' => $id]);
        return $result[0]['count'] == 0;
    }
}
?>
