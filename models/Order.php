<?php
/**
 * SmartMart - Order Model
 * Handles order management operations
 */

require_once __DIR__ . '/BaseModel.php';

class Order extends BaseModel {
    protected $table = 'tblOrder';
    protected $primaryKey = 'order_id';
    
    /**
     * Create new order
     */
    public function createOrder($data, $orderItems) {
        $this->beginTransaction();
        
        try {
            // Validate required fields
            $required = ['employee_id', 'subtotal', 'total_amount'];
            $missing = $this->validateRequired($data, $required);
            
            if (!empty($missing)) {
                throw new Exception('Missing required fields: ' . implode(', ', $missing));
            }
            
            if (empty($orderItems)) {
                throw new Exception('Order must have at least one item');
            }
            
            // Generate unique order number
            $data['order_number'] = $this->generateOrderNumber();
            
            // Set default values
            $data['tax_amount'] = $data['tax_amount'] ?? 0.00;
            $data['discount_amount'] = $data['discount_amount'] ?? 0.00;
            $data['payment_status'] = $data['payment_status'] ?? PAYMENT_PENDING;
            $data['order_status'] = $data['order_status'] ?? ORDER_PENDING;
            
            // Sanitize data
            $data = $this->sanitize($data);
            
            // Create order
            $orderId = $this->create($data);
            
            // Create order details and update stock
            $orderDetailModel = new OrderDetail();
            $productModel = new Product();
            
            foreach ($orderItems as $item) {
                $detailData = [
                    'order_id' => $orderId,
                    'product_id' => $item['product_id'],
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'total_price' => $item['quantity'] * $item['unit_price']
                ];
                
                $orderDetailModel->create($detailData);
                
                // Update product stock
                $productModel->updateStock($item['product_id'], $item['quantity'], 'subtract');
            }
            
            $this->commit();
            return $orderId;
            
        } catch (Exception $e) {
            $this->rollback();
            throw $e;
        }
    }
    
    /**
     * Get orders with customer and employee info
     */
    public function getOrdersWithDetails($limit = null, $offset = 0, $search = '', $status = '') {
        $sql = "SELECT o.*, c.full_name as customer_name, c.customer_code,
                       e.full_name as employee_name, e.employee_code,
                       COUNT(od.detail_id) as item_count
                FROM {$this->table} o
                LEFT JOIN tblCustomer c ON o.customer_id = c.customer_id
                LEFT JOIN tblEmployee e ON o.employee_id = e.employee_id
                LEFT JOIN tblOrder_Detail od ON o.order_id = od.order_id";
        
        $params = [];
        $whereConditions = [];
        
        if (!empty($search)) {
            $whereConditions[] = "(o.order_number LIKE :search OR c.full_name LIKE :search OR c.customer_code LIKE :search)";
            $params[':search'] = "%{$search}%";
        }
        
        if (!empty($status)) {
            $whereConditions[] = "o.order_status = :status";
            $params[':status'] = $status;
        }
        
        if (!empty($whereConditions)) {
            $sql .= " WHERE " . implode(' AND ', $whereConditions);
        }
        
        $sql .= " GROUP BY o.order_id ORDER BY o.order_date DESC";
        
        if ($limit) {
            $sql .= " LIMIT {$limit} OFFSET {$offset}";
        }
        
        return $this->query($sql, $params);
    }
    
    /**
     * Get order with full details
     */
    public function getOrderWithDetails($orderId) {
        $sql = "SELECT o.*, c.full_name as customer_name, c.customer_code, c.phone as customer_phone,
                       e.full_name as employee_name, e.employee_code
                FROM {$this->table} o
                LEFT JOIN tblCustomer c ON o.customer_id = c.customer_id
                LEFT JOIN tblEmployee e ON o.employee_id = e.employee_id
                WHERE o.order_id = :order_id";
        
        $result = $this->query($sql, [':order_id' => $orderId]);
        return !empty($result) ? $result[0] : null;
    }
    
    /**
     * Get order items
     */
    public function getOrderItems($orderId) {
        $sql = "SELECT od.*, p.product_name, p.product_code, p.unit
                FROM tblOrder_Detail od
                JOIN tblProduct p ON od.product_id = p.product_id
                WHERE od.order_id = :order_id
                ORDER BY p.product_name";
        
        return $this->query($sql, [':order_id' => $orderId]);
    }
    
    /**
     * Update order status
     */
    public function updateOrderStatus($orderId, $status) {
        return $this->update($orderId, ['order_status' => $status]);
    }
    
    /**
     * Update payment status
     */
    public function updatePaymentStatus($orderId, $status) {
        return $this->update($orderId, ['payment_status' => $status]);
    }
    
    /**
     * Cancel order
     */
    public function cancelOrder($orderId) {
        $this->beginTransaction();
        
        try {
            $order = $this->find($orderId);
            if (!$order) {
                throw new Exception('Order not found');
            }
            
            if ($order['order_status'] === ORDER_CANCELLED) {
                throw new Exception('Order is already cancelled');
            }
            
            // Restore stock quantities
            $orderItems = $this->getOrderItems($orderId);
            $productModel = new Product();
            
            foreach ($orderItems as $item) {
                $productModel->updateStock($item['product_id'], $item['quantity'], 'add');
            }
            
            // Update order status
            $this->update($orderId, [
                'order_status' => ORDER_CANCELLED,
                'payment_status' => PAYMENT_FAILED
            ]);
            
            $this->commit();
            return true;
            
        } catch (Exception $e) {
            $this->rollback();
            throw $e;
        }
    }
    
    /**
     * Generate unique order number
     */
    public function generateOrderNumber() {
        $prefix = 'ORD' . date('Ymd');
        $sequence = 1;
        
        do {
            $orderNumber = $prefix . str_pad($sequence, 4, '0', STR_PAD_LEFT);
            $sequence++;
        } while ($this->orderNumberExists($orderNumber));
        
        return $orderNumber;
    }
    
    /**
     * Check if order number exists
     */
    public function orderNumberExists($orderNumber) {
        $result = $this->query("SELECT COUNT(*) as count FROM {$this->table} WHERE order_number = :number", [':number' => $orderNumber]);
        return $result[0]['count'] > 0;
    }
    
    /**
     * Get daily sales summary
     */
    public function getDailySales($date = null) {
        $date = $date ?? date('Y-m-d');
        
        $sql = "SELECT 
                    COUNT(*) as total_orders,
                    SUM(total_amount) as total_sales,
                    SUM(CASE WHEN payment_status = 'completed' THEN total_amount ELSE 0 END) as completed_sales,
                    AVG(total_amount) as average_order_value
                FROM {$this->table}
                WHERE DATE(order_date) = :date";
        
        $result = $this->query($sql, [':date' => $date]);
        return $result[0];
    }
    
    /**
     * Get top selling products
     */
    public function getTopSellingProducts($limit = 10, $days = 30) {
        $sql = "SELECT p.product_name, p.product_code, 
                       SUM(od.quantity) as total_sold,
                       SUM(od.total_price) as total_revenue
                FROM tblOrder_Detail od
                JOIN tblProduct p ON od.product_id = p.product_id
                JOIN {$this->table} o ON od.order_id = o.order_id
                WHERE o.order_date >= DATE_SUB(NOW(), INTERVAL :days DAY)
                AND o.order_status = 'completed'
                GROUP BY od.product_id
                ORDER BY total_sold DESC
                LIMIT {$limit}";
        
        return $this->query($sql, [':days' => $days]);
    }
}

/**
 * Order Detail Model
 */
class OrderDetail extends BaseModel {
    protected $table = 'tblOrder_Detail';
    protected $primaryKey = 'detail_id';
}
?>
