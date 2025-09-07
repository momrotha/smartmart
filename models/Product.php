<?php
/**
 * SmartMart - Product Model
 * Handles product management operations
 */

require_once __DIR__ . '/BaseModel.php';

class Product extends BaseModel {
    protected $table = 'tblProduct';
    protected $primaryKey = 'product_id';
    
    /**
     * Create new product
     */
    public function createProduct($data) {
        // Validate required fields
        $required = ['product_code', 'product_name', 'cost_price', 'selling_price'];
        $missing = $this->validateRequired($data, $required);
        
        if (!empty($missing)) {
            throw new Exception('Missing required fields: ' . implode(', ', $missing));
        }
        
        // Check if product code already exists
        if ($this->productCodeExists($data['product_code'])) {
            throw new Exception('Product code already exists');
        }
        
        // Check if barcode already exists (if provided)
        if (!empty($data['barcode']) && $this->barcodeExists($data['barcode'])) {
            throw new Exception('Barcode already exists');
        }
        
        // Set default values
        $data['stock_quantity'] = $data['stock_quantity'] ?? 0;
        $data['min_stock_level'] = $data['min_stock_level'] ?? LOW_STOCK_THRESHOLD;
        $data['unit'] = $data['unit'] ?? 'pcs';
        $data['status'] = $data['status'] ?? PRODUCT_ACTIVE;
        
        // Sanitize data
        $data = $this->sanitize($data);
        
        return $this->create($data);
    }
    
    /**
     * Update product
     */
    public function updateProduct($id, $data) {
        // Remove product_id from data
        unset($data['product_id']);
        
        // Check if product code exists for other products
        if (isset($data['product_code'])) {
            $existing = $this->query(
                "SELECT product_id FROM {$this->table} WHERE product_code = :code AND product_id != :id",
                [':code' => $data['product_code'], ':id' => $id]
            );
            if (!empty($existing)) {
                throw new Exception('Product code already exists');
            }
        }
        
        // Check if barcode exists for other products
        if (isset($data['barcode']) && !empty($data['barcode'])) {
            $existing = $this->query(
                "SELECT product_id FROM {$this->table} WHERE barcode = :barcode AND product_id != :id",
                [':barcode' => $data['barcode'], ':id' => $id]
            );
            if (!empty($existing)) {
                throw new Exception('Barcode already exists');
            }
        }
        
        $data = $this->sanitize($data);
        return $this->update($id, $data);
    }
    
    /**
     * Get products with category and supplier info
     */
    public function getProductsWithDetails($limit = null, $offset = 0, $search = '') {
        $sql = "SELECT p.*, c.category_name, s.supplier_name,
                CASE 
                    WHEN p.stock_quantity <= 0 THEN 'Out of Stock'
                    WHEN p.stock_quantity <= p.min_stock_level THEN 'Low Stock'
                    ELSE 'In Stock'
                END as stock_status
                FROM {$this->table} p
                LEFT JOIN tblCategory c ON p.category_id = c.category_id
                LEFT JOIN tblSupplier s ON p.supplier_id = s.supplier_id";
        
        $params = [];
        
        if (!empty($search)) {
            $sql .= " WHERE (p.product_name LIKE :search OR p.product_code LIKE :search OR p.barcode LIKE :search)";
            $params[':search'] = "%{$search}%";
        }
        
        $sql .= " ORDER BY p.product_name ASC";
        
        if ($limit) {
            $sql .= " LIMIT {$limit} OFFSET {$offset}";
        }
        
        return $this->query($sql, $params);
    }
    
    /**
     * Get low stock products
     */
    public function getLowStockProducts() {
        $sql = "SELECT p.*, c.category_name 
                FROM {$this->table} p
                LEFT JOIN tblCategory c ON p.category_id = c.category_id
                WHERE p.stock_quantity <= p.min_stock_level AND p.status = 'active'
                ORDER BY p.stock_quantity ASC";
        
        return $this->query($sql);
    }
    
    /**
     * Update stock quantity
     */
    public function updateStock($productId, $quantity, $operation = 'add') {
        $product = $this->find($productId);
        if (!$product) {
            throw new Exception('Product not found');
        }
        
        $newQuantity = $operation === 'add' 
            ? $product['stock_quantity'] + $quantity 
            : $product['stock_quantity'] - $quantity;
        
        if ($newQuantity < 0) {
            throw new Exception('Insufficient stock quantity');
        }
        
        // Update stock status based on quantity
        $status = $newQuantity <= 0 ? PRODUCT_OUT_OF_STOCK : PRODUCT_ACTIVE;
        
        return $this->update($productId, [
            'stock_quantity' => $newQuantity,
            'status' => $status
        ]);
    }
    
    /**
     * Search products by barcode or code
     */
    public function searchByCode($code) {
        $sql = "SELECT p.*, c.category_name, s.supplier_name
                FROM {$this->table} p
                LEFT JOIN tblCategory c ON p.category_id = c.category_id
                LEFT JOIN tblSupplier s ON p.supplier_id = s.supplier_id
                WHERE (p.product_code = :code OR p.barcode = :code) AND p.status = 'active'";
        
        $result = $this->query($sql, [':code' => $code]);
        return !empty($result) ? $result[0] : null;
    }
    
    /**
     * Get products by category
     */
    public function getByCategory($categoryId) {
        return $this->findAll(['category_id' => $categoryId, 'status' => PRODUCT_ACTIVE], 'product_name ASC');
    }
    
    /**
     * Check if product code exists
     */
    public function productCodeExists($code) {
        $result = $this->query("SELECT COUNT(*) as count FROM {$this->table} WHERE product_code = :code", [':code' => $code]);
        return $result[0]['count'] > 0;
    }
    
    /**
     * Check if barcode exists
     */
    public function barcodeExists($barcode) {
        $result = $this->query("SELECT COUNT(*) as count FROM {$this->table} WHERE barcode = :barcode", [':barcode' => $barcode]);
        return $result[0]['count'] > 0;
    }
    
    /**
     * Generate unique product code
     */
    public function generateProductCode() {
        do {
            $code = 'PRD' . str_pad(rand(1, 99999), 5, '0', STR_PAD_LEFT);
        } while ($this->productCodeExists($code));
        
        return $code;
    }
    
    /**
     * Get product statistics
     */
    public function getProductStats() {
        $sql = "SELECT 
                    COUNT(*) as total_products,
                    SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active_products,
                    SUM(CASE WHEN stock_quantity <= min_stock_level THEN 1 ELSE 0 END) as low_stock_products,
                    SUM(CASE WHEN stock_quantity <= 0 THEN 1 ELSE 0 END) as out_of_stock_products,
                    SUM(stock_quantity * cost_price) as total_inventory_value
                FROM {$this->table}";
        
        $result = $this->query($sql);
        return $result[0];
    }
}
?>
