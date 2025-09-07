<?php
/**
 * SmartMart - Order Controller
 * Handles order and POS operations
 */


require_once __DIR__ . '/../models/Order.php';
require_once __DIR__ . '/../models/Product.php';
require_once __DIR__ . '/../models/Customer.php';
require_once __DIR__ . '/../include/session.php';
require_once __DIR__ . '/../include/function.php';

class OrderController {
    private $orderModel;
    private $productModel;
    private $customerModel;
    
    public function __construct() {
        $this->orderModel = new Order();
        $this->productModel = new Product();
        $this->customerModel = new Customer();
    }
    
    /**
     * Display orders list
     */
    public function index() {
        requireAuth();
        
        $page = $_GET['page'] ?? 1;
        $search = $_GET['search'] ?? '';
        $status = $_GET['status'] ?? '';
        $limit = RECORDS_PER_PAGE;
        $offset = ($page - 1) * $limit;
        
        $orders = $this->orderModel->getOrdersWithDetails($limit, $offset, $search, $status);
        $totalOrders = $this->orderModel->count();
        $totalPages = ceil($totalOrders / $limit);
        
        include __DIR__ . '/../views/orders/index.php';
    }
    
    /**
     * Show POS interface
     */
    public function pos() {
        requireRole(ROLE_CASHIER);
        
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            return $this->processOrder();
        }
        
        include __DIR__ . '/../views/orders/pos.php';
    }
    
    /**
     * Process new order from POS
     */
    public function processOrder() {
        requireRole(ROLE_CASHIER);
        
        if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
            echo json_encode(['success' => false, 'message' => 'Invalid security token']);
            return;
        }
        
        try {
            $cartItems = json_decode($_POST['cart_items'] ?? '[]', true);
            
            if (empty($cartItems)) {
                throw new Exception('Cart is empty');
            }
            
            $customerId = !empty($_POST['customer_id']) ? $_POST['customer_id'] : null;
            $subtotal = floatval($_POST['subtotal'] ?? 0);
            $taxAmount = floatval($_POST['tax_amount'] ?? 0);
            $discountAmount = floatval($_POST['discount_amount'] ?? 0);
            $totalAmount = floatval($_POST['total_amount'] ?? 0);
            $paymentMethod = $_POST['payment_method'] ?? PAYMENT_CASH;
            
            // Prepare order data
            $orderData = [
                'customer_id' => $customerId,
                'employee_id' => $_SESSION['user_id'],
                'subtotal' => $subtotal,
                'tax_amount' => $taxAmount,
                'discount_amount' => $discountAmount,
                'total_amount' => $totalAmount,
                'payment_status' => PAYMENT_COMPLETED,
                'order_status' => ORDER_COMPLETED
            ];
            
            // Prepare order items
            $orderItems = [];
            foreach ($cartItems as $item) {
                $orderItems[] = [
                    'product_id' => $item['product_id'],
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['price']
                ];
            }
            
            // Create order
            $orderId = $this->orderModel->createOrder($orderData, $orderItems);
            
            // Create payment record
            $paymentModel = new Payment();
            $paymentData = [
                'order_id' => $orderId,
                'payment_method' => $paymentMethod,
                'amount' => $totalAmount,
                'payment_status' => PAYMENT_COMPLETED,
                'processed_by' => $_SESSION['user_id']
            ];
            $paymentModel->create($paymentData);
            
            // Update customer loyalty points and total purchases
            if ($customerId) {
                $loyaltyPoints = floor($totalAmount / 10); // 1 point per $10
                $this->customerModel->updateLoyaltyPoints($customerId, $loyaltyPoints);
                $this->customerModel->updateTotalPurchases($customerId, $totalAmount);
            }
            
            echo json_encode([
                'success' => true, 
                'message' => 'Order processed successfully',
                'order_id' => $orderId,
                'order_number' => $this->orderModel->find($orderId)['order_number']
            ]);
            
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
    }
    
    /**
     * View order details
     */
    public function view() {
        requireAuth();
        
        $id = $_GET['id'] ?? 0;
        $order = $this->orderModel->getOrderWithDetails($id);
        
        if (!$order) {
            setFlashMessage('Order not found', ALERT_ERROR);
            redirect('/orders/');
        }
        
        $orderItems = $this->orderModel->getOrderItems($id);
        
        include __DIR__ . '/../views/orders/view.php';
    }
    
    /**
     * Generate invoice
     */
    public function invoice() {
        requireAuth();
        
        $id = $_GET['id'] ?? 0;
        $order = $this->orderModel->getOrderWithDetails($id);
        
        if (!$order) {
            setFlashMessage('Order not found', ALERT_ERROR);
            redirect('/orders/');
        }
        
        $orderItems = $this->orderModel->getOrderItems($id);
        
        include __DIR__ . '/../views/orders/invoice.php';
    }
    
    /**
     * Generate receipt
     */
    public function receipt() {
        requireAuth();
        
        $id = $_GET['id'] ?? 0;
        $order = $this->orderModel->getOrderWithDetails($id);
        
        if (!$order) {
            setFlashMessage('Order not found', ALERT_ERROR);
            redirect('/orders/');
        }
        
        $orderItems = $this->orderModel->getOrderItems($id);
        
        // include __DIR__ . '/../views/orders/receipt.php';
        include __DIR__ . '/../views/orders/pos.php';
    }
    
    /**
     * Cancel order
     */
    public function cancel() {
        requireRole(ROLE_MANAGER);
        
        $id = $_GET['id'] ?? 0;
        
        if (!verifyCSRFToken($_GET['token'] ?? '')) {
            setFlashMessage('Invalid security token', ALERT_ERROR);
            redirect('/orders/');
        }
        
        try {
            $this->orderModel->cancelOrder($id);
            setFlashMessage('Order cancelled successfully', ALERT_SUCCESS);
            
        } catch (Exception $e) {
            setFlashMessage('Error cancelling order: ' . $e->getMessage(), ALERT_ERROR);
        }
        
        redirect('/orders/view.php?id=' . $id);
    }
    
    /**
     * Search products for POS (AJAX)
     */
    public function searchProducts() {
        requireAuth();
        
        $query = $_GET['q'] ?? '';
        
        if (strlen($query) < 2) {
            echo json_encode([]);
            return;
        }
        
        // Search by product name, code, or barcode
        $products = $this->productModel->getProductsWithDetails(20, 0, $query);
        
        // Filter only active products with stock
        $activeProducts = array_filter($products, function($product) {
            return $product['status'] === 'active' && $product['stock_quantity'] > 0;
        });
        
        echo json_encode(array_values($activeProducts));
    }
    
    /**
     * Get product by barcode (AJAX)
     */
    public function getProductByBarcode() {
        requireAuth();
        
        $barcode = $_GET['barcode'] ?? '';
        
        if (empty($barcode)) {
            echo json_encode(['success' => false, 'message' => 'Barcode is required']);
            return;
        }
        
        $product = $this->productModel->searchByCode($barcode);
        
        if ($product && $product['status'] === 'active' && $product['stock_quantity'] > 0) {
            echo json_encode(['success' => true, 'product' => $product]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Product not found or out of stock']);
        }
    }
}

/**
 * Payment Model
 */
require_once __DIR__ . '/../models/BaseModel.php';

class Payment extends BaseModel {
    protected $table = 'tblPayment';
    protected $primaryKey = 'payment_id';
}
?>
