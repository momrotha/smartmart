<?php
/**
 * SmartMart - Payment Controller
 * Handles payment processing and management
 */

require_once __DIR__ . '/../models/Payment.php';
require_once __DIR__ . '/../models/Order.php';
require_once __DIR__ . '/../include/session.php';
require_once __DIR__ . '/../include/function.php';

class PaymentController {
    private $paymentModel;
    private $orderModel;
    
    public function __construct() {
        $this->paymentModel = new Payment();
        $this->orderModel = new Order();
    }
    
    /**
     * Display payment history
     */
    public function index() {
        requireAuth();
        
        $page = $_GET['page'] ?? 1;
        $paymentMethod = $_GET['payment_method'] ?? '';
        $paymentStatus = $_GET['payment_status'] ?? '';
        $dateFrom = $_GET['date_from'] ?? '';
        $dateTo = $_GET['date_to'] ?? '';
        
        $limit = RECORDS_PER_PAGE;
        $offset = ($page - 1) * $limit;
        
        $filters = array_filter([
            'payment_method' => $paymentMethod,
            'payment_status' => $paymentStatus,
            'date_from' => $dateFrom,
            'date_to' => $dateTo
        ]);
        
        $payments = $this->paymentModel->getPaymentHistory($limit, $offset, $filters);
        $totalPayments = $this->paymentModel->count();
        $totalPages = ceil($totalPayments / $limit);
        
        // Get payment statistics
        $stats = $this->paymentModel->getPaymentStats($dateFrom, $dateTo);
        
        include __DIR__ . '/./payments/index.php';
    }
    
    /**
     * Process payment form
     */
    public function process() {
        requireRole(ROLE_CASHIER);
        
        $orderId = $_GET['order_id'] ?? 0;
        $order = $this->orderModel->getOrderWithDetails($orderId);
        
        if (!$order) {
            setFlashMessage('Order not found', ALERT_ERROR);
            redirect('/orders/');
        }
        
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            return $this->processPayment($orderId);
        }
        include __DIR__ . '/./payments/process.php';
    }
    
    /**
     * Process payment submission
     */
    public function processPayment($orderId) {
        requireRole(ROLE_CASHIER);
        
        if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
            setFlashMessage('Invalid security token', ALERT_ERROR);
            return $this->process();
        }
        
        try {
            $paymentMethod = $_POST['payment_method'] ?? '';
            $amount = floatval($_POST['amount'] ?? 0);
            
            if ($amount <= 0) {
                throw new Exception('Invalid payment amount');
            }
            
            $paymentId = null;
            
            switch ($paymentMethod) {
                case PAYMENT_CASH:
                    $receivedAmount = floatval($_POST['received_amount'] ?? $amount);
                    $paymentId = $this->paymentModel->processCashPayment($orderId, $amount, $receivedAmount);
                    break;
                    
                case PAYMENT_CARD:
                    $transactionId = $_POST['transaction_id'] ?? '';
                    $paymentId = $this->paymentModel->processCardPayment($orderId, $amount, $transactionId);
                    break;
                    
                case PAYMENT_DIGITAL:
                    if (!empty($_POST['stripe_token'])) {
                        $paymentId = $this->paymentModel->processStripePayment($orderId, $amount, $_POST['stripe_token']);
                    } elseif (!empty($_POST['paypal_transaction_id'])) {
                        $paymentId = $this->paymentModel->processPayPalPayment($orderId, $amount, $_POST['paypal_transaction_id']);
                    } else {
                        throw new Exception('Missing payment gateway information');
                    }
                    break;
                    
                default:
                    throw new Exception('Invalid payment method');
            }
            
            // Update order payment status
            $this->orderModel->updatePaymentStatus($orderId, PAYMENT_COMPLETED);
            
            setFlashMessage('Payment processed successfully', ALERT_SUCCESS);
            redirect('/orders/view.php?id=' . $orderId);
            
        } catch (Exception $e) {
            setFlashMessage('Payment failed: ' . $e->getMessage(), ALERT_ERROR);
            return $this->process();
        }
    }
    
    /**
     * Process refund
     */
    public function refund() {
        requireRole(ROLE_MANAGER);
        
        $paymentId = $_GET['payment_id'] ?? 0;
        $payment = $this->paymentModel->find($paymentId);
        
        if (!$payment) {
            setFlashMessage('Payment not found', ALERT_ERROR);
            redirect('/payments/');
        }
        
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            return $this->processRefund($paymentId);
        }
        
        $order = $this->orderModel->getOrderWithDetails($payment['order_id']);
        
        include __DIR__ . '/./payments/refund.php';
    }
    
    /**
     * Process refund submission
     */
    public function processRefund($paymentId) {
        requireRole(ROLE_MANAGER);
        
        if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
            setFlashMessage('Invalid security token', ALERT_ERROR);
            return $this->refund();
        }
        
        try {
            $refundAmount = floatval($_POST['refund_amount'] ?? 0);
            $reason = $_POST['reason'] ?? '';
            
            if ($refundAmount <= 0) {
                throw new Exception('Invalid refund amount');
            }
            
            $refundId = $this->paymentModel->processRefund($paymentId, $refundAmount, $reason);
            
            setFlashMessage('Refund processed successfully', ALERT_SUCCESS);
            redirect('/payments/');
            
        } catch (Exception $e) {
            setFlashMessage('Refund failed: ' . $e->getMessage(), ALERT_ERROR);
            return $this->refund();
        }
    }
    
    /**
     * Payment analytics dashboard
     */
    public function analytics() {
        requireRole(ROLE_MANAGER);
        
        $dateFrom = $_GET['date_from'] ?? date('Y-m-01');
        $dateTo = $_GET['date_to'] ?? date('Y-m-d');
        
        $stats = $this->paymentModel->getPaymentStats($dateFrom, $dateTo);
        $dailySummary = $this->paymentModel->getDailyPaymentSummary(30);
        
        include __DIR__ . '/../views/payments/analytics.php';
    }
    
    /**
     * Stripe webhook handler
     */
    public function stripeWebhook() {
        $payload = @file_get_contents('php://input');
        $sig_header = $_SERVER['HTTP_STRIPE_SIGNATURE'] ?? '';
        
        try {
            // Verify webhook signature (in production)
            // $event = \Stripe\Webhook::constructEvent($payload, $sig_header, $webhook_secret);
            
            $event = json_decode($payload, true);
            
            switch ($event['type']) {
                case 'charge.succeeded':
                    // Handle successful charge
                    $this->handleStripeChargeSucceeded($event['data']['object']);
                    break;
                    
                case 'charge.failed':
                    // Handle failed charge
                    $this->handleStripeChargeFailed($event['data']['object']);
                    break;
                    
                default:
                    // Unhandled event type
                    break;
            }
            
            http_response_code(200);
            echo json_encode(['status' => 'success']);
            
        } catch (Exception $e) {
            http_response_code(400);
            echo json_encode(['error' => $e->getMessage()]);
        }
    }
    
    /**
     * Handle successful Stripe charge
     */
    private function handleStripeChargeSucceeded($charge) {
        // Update payment status in database
        $sql = "UPDATE tblPayment SET payment_status = 'completed' WHERE transaction_id = :transaction_id";
        $this->paymentModel->query($sql, [':transaction_id' => $charge['id']]);
    }
    
    /**
     * Handle failed Stripe charge
     */
    private function handleStripeChargeFailed($charge) {
        // Update payment status in database
        $sql = "UPDATE tblPayment SET payment_status = 'failed' WHERE transaction_id = :transaction_id";
        $this->paymentModel->query($sql, [':transaction_id' => $charge['id']]);
    }
}
?>
