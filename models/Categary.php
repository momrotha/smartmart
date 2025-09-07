<?php
/**
 * SmartMart - Category Model
 * Handles product category management
 */

require_once __DIR__ . '/BaseModel.php';

class Category extends BaseModel {
    protected $table = 'tblCategory';
    protected $primaryKey = 'category_id';
    
    /**
     * Create new category
     */
    public function createCategory($data) {
        // Validate required fields
        $required = ['category_name'];
        $missing = $this->validateRequired($data, $required);
        
        if (!empty($missing)) {
            throw new Exception('Missing required fields: ' . implode(', ', $missing));
        }
        
        // Check if category name already exists
        if ($this->categoryNameExists($data['category_name'])) {
            throw new Exception('Category name already exists');
        }
        
        $data['is_active'] = $data['is_active'] ?? 1;
        $data = $this->sanitize($data);
        
        return $this->create($data);
    }
    
    /**
     * Update category
     */
    public function updateCategory($id, $data) {
        unset($data['category_id']);
        
        // Check if category name exists for other categories
        if (isset($data['category_name'])) {
            $existing = $this->query(
                "SELECT category_id FROM {$this->table} WHERE category_name = :name AND category_id != :id",
                [':name' => $data['category_name'], ':id' => $id]
            );
            if (!empty($existing)) {
                throw new Exception('Category name already exists');
            }
        }
        
        $data = $this->sanitize($data);
        return $this->update($id, $data);
    }
    
    /**
     * Get active categories
     */
    public function getActiveCategories() {
        return $this->findAll(['is_active' => 1], 'category_name ASC');
    }
    
    /**
     * Get categories with product count
     */
    public function getCategoriesWithProductCount() {
        $sql = "SELECT c.*, COUNT(p.product_id) as product_count
                FROM {$this->table} c
                LEFT JOIN tblProduct p ON c.category_id = p.category_id AND p.status = 'active'
                GROUP BY c.category_id
                ORDER BY c.category_name ASC";
        
        return $this->query($sql);
    }
    
    /**
     * Check if category name exists
     */
    public function categoryNameExists($name) {
        $result = $this->query("SELECT COUNT(*) as count FROM {$this->table} WHERE category_name = :name", [':name' => $name]);
        return $result[0]['count'] > 0;
    }
    
    /**
     * Check if category can be deleted
     */
    public function canDelete($id) {
        $result = $this->query("SELECT COUNT(*) as count FROM tblProduct WHERE category_id = :id", [':id' => $id]);
        return $result[0]['count'] == 0;
    }
}
?>
