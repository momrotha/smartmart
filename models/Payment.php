<?php
/**
 * SmartMart - Payment Model
 * Handles payment processing and management
 */

require_once __DIR__ . '/BaseModel.php';

class Payment extends BaseModel {
    protected $table = 'tblPayment';
    protected $primaryKey = 'payment_id';
    
    /**
     * Create new payment
     */
    public function createPayment($data) {
        // Validate required fields
        $required = ['order_id', 'payment_method', 'amount'];
        $missing = $this->validateRequired($data, $required);
        
        if (!empty($missing)) {
            throw new Exception('Missing required fields: ' . implode(', ', $missing));
        }
        
        // Set default values
        $data['payment_status'] = $data['payment_status'] ?? PAYMENT_PENDING;
        $data['processed_by'] = $data['processed_by'] ?? $_SESSION['user_id'] ?? null;
        
        // Sanitize data
        $data = $this->sanitize($data);
        
        return $this->create($data);
    }
    
    /**
     * Process cash payment
     */
    public function processCashPayment($orderId, $amount, $receivedAmount = null) {
        $receivedAmount = $receivedAmount ?? $amount;
        
        if ($receivedAmount < $amount) {
            throw new Exception('Insufficient payment amount');
        }
        
        $paymentData = [
            'order_id' => $orderId,
            'payment_method' => PAYMENT_CASH,
            'amount' => $amount,
            'payment_status' => PAYMENT_COMPLETED,
            'notes' => $receivedAmount > $amount ? 'Change: ' . formatCurrency($receivedAmount - $amount) : null,
            'processed_by' => $_SESSION['user_id']
        ];
        
        return $this->createPayment($paymentData);
    }
    
    /**
     * Process card payment
     */
    public function processCardPayment($orderId, $amount, $transactionId = null) {
        $paymentData = [
            'order_id' => $orderId,
            'payment_method' => PAYMENT_CARD,
            'amount' => $amount,
            'transaction_id' => $transactionId,
            'payment_status' => PAYMENT_COMPLETED,
            'processed_by' => $_SESSION['user_id']
        ];
        
        return $this->createPayment($paymentData);
    }
    
    /**
     * Process Stripe payment
     */
    public function processStripePayment($orderId, $amount, $stripeToken) {
        try {
            // Initialize Stripe
            \Stripe\Stripe::setApiKey(STRIPE_SECRET_KEY);
            
            // Create charge
            $charge = \Stripe\Charge::create([
                'amount' => $amount * 100, // Convert to cents
                'currency' => 'usd',
                'source' => $stripeToken,
                'description' => 'SmartMart Order Payment'
            ]);
            
            $paymentData = [
                'order_id' => $orderId,
                'payment_method' => PAYMENT_DIGITAL,
                'amount' => $amount,
                'transaction_id' => $charge->id,
                'payment_status' => $charge->status === 'succeeded' ? PAYMENT_COMPLETED : PAYMENT_FAILED,
                'notes' => 'Stripe Payment',
                'processed_by' => $_SESSION['user_id']
            ];
            
            return $this->createPayment($paymentData);
            
        } catch (Exception $e) {
            throw new Exception('Stripe payment failed: ' . $e->getMessage());
        }
    }
    
    /**
     * Process PayPal payment
     */
    public function processPayPalPayment($orderId, $amount, $paypalTransactionId) {
        $paymentData = [
            'order_id' => $orderId,
            'payment_method' => PAYMENT_DIGITAL,
            'amount' => $amount,
            'transaction_id' => $paypalTransactionId,
            'payment_status' => PAYMENT_COMPLETED,
            'notes' => 'PayPal Payment',
            'processed_by' => $_SESSION['user_id']
        ];
        
        return $this->createPayment($paymentData);
    }
    
    /**
     * Process refund
     */
    public function processRefund($paymentId, $refundAmount, $reason = '') {
        $this->beginTransaction();
        
        try {
            $payment = $this->find($paymentId);
            if (!$payment) {
                throw new Exception('Payment not found');
            }
            
            if ($payment['payment_status'] !== PAYMENT_COMPLETED) {
                throw new Exception('Cannot refund incomplete payment');
            }
            
            if ($refundAmount > $payment['amount']) {
                throw new Exception('Refund amount cannot exceed payment amount');
            }
            
            // Create refund record
            $refundData = [
                'order_id' => $payment['order_id'],
                'payment_method' => $payment['payment_method'],
                'amount' => -$refundAmount, // Negative amount for refund
                'transaction_id' => 'REFUND-' . $payment['transaction_id'],
                'payment_status' => PAYMENT_REFUNDED,
                'notes' => 'Refund: ' . $reason,
                'processed_by' => $_SESSION['user_id']
            ];
            
            $refundId = $this->createPayment($refundData);
            
            // Update original payment status if full refund
            if ($refundAmount == $payment['amount']) {
                $this->update($paymentId, ['payment_status' => PAYMENT_REFUNDED]);
            }
            
            $this->commit();
            return $refundId;
            
        } catch (Exception $e) {
            $this->rollback();
            throw $e;
        }
    }
    
    /**
     * Get payments for order
     */
    public function getOrderPayments($orderId) {
        $sql = "SELECT p.*, e.full_name as processed_by_name
                FROM {$this->table} p
                LEFT JOIN tblEmployee e ON p.processed_by = e.employee_id
                WHERE p.order_id = :order_id
                ORDER BY p.payment_date DESC";
        
        return $this->query($sql, [':order_id' => $orderId]);
    }
    
    /**
     * Get payment history with filters
     */
    public function getPaymentHistory($limit = null, $offset = 0, $filters = []) {
        $sql = "SELECT p.*, o.order_number, c.full_name as customer_name, e.full_name as processed_by_name
                FROM {$this->table} p
                LEFT JOIN tblOrder o ON p.order_id = o.order_id
                LEFT JOIN tblCustomer c ON o.customer_id = c.customer_id
                LEFT JOIN tblEmployee e ON p.processed_by = e.employee_id";
        
        $params = [];
        $whereConditions = [];
        
        if (!empty($filters['payment_method'])) {
            $whereConditions[] = "p.payment_method = :payment_method";
            $params[':payment_method'] = $filters['payment_method'];
        }
        
        if (!empty($filters['payment_status'])) {
            $whereConditions[] = "p.payment_status = :payment_status";
            $params[':payment_status'] = $filters['payment_status'];
        }
        
        if (!empty($filters['date_from'])) {
            $whereConditions[] = "DATE(p.payment_date) >= :date_from";
            $params[':date_from'] = $filters['date_from'];
        }
        
        if (!empty($filters['date_to'])) {
            $whereConditions[] = "DATE(p.payment_date) <= :date_to";
            $params[':date_to'] = $filters['date_to'];
        }
        
        if (!empty($whereConditions)) {
            $sql .= " WHERE " . implode(' AND ', $whereConditions);
        }
        
        $sql .= " ORDER BY p.payment_date DESC";
        
        if ($limit) {
            $sql .= " LIMIT {$limit} OFFSET {$offset}";
        }
        
        return $this->query($sql, $params);
    }
    
    /**
     * Get payment statistics
     */
    public function getPaymentStats($dateFrom = null, $dateTo = null) {
        $dateFrom = $dateFrom ?? date('Y-m-01'); // First day of current month
        $dateTo = $dateTo ?? date('Y-m-d'); // Today
        
        $sql = "SELECT 
                    COUNT(*) as total_payments,
                    SUM(CASE WHEN amount > 0 THEN amount ELSE 0 END) as total_received,
                    SUM(CASE WHEN amount < 0 THEN ABS(amount) ELSE 0 END) as total_refunded,
                    SUM(amount) as net_amount,
                    COUNT(CASE WHEN payment_method = 'cash' THEN 1 END) as cash_payments,
                    COUNT(CASE WHEN payment_method = 'card' THEN 1 END) as card_payments,
                    COUNT(CASE WHEN payment_method = 'digital' THEN 1 END) as digital_payments,
                    SUM(CASE WHEN payment_method = 'cash' AND amount > 0 THEN amount ELSE 0 END) as cash_total,
                    SUM(CASE WHEN payment_method = 'card' AND amount > 0 THEN amount ELSE 0 END) as card_total,
                    SUM(CASE WHEN payment_method = 'digital' AND amount > 0 THEN amount ELSE 0 END) as digital_total
                FROM {$this->table}
                WHERE DATE(payment_date) BETWEEN :date_from AND :date_to
                AND payment_status = 'completed'";
        
        $result = $this->query($sql, [':date_from' => $dateFrom, ':date_to' => $dateTo]);
        return $result[0];
    }
    
    /**
     * Get daily payment summary
     */
    public function getDailyPaymentSummary($days = 30) {
        $sql = "SELECT 
                    DATE(payment_date) as payment_date,
                    COUNT(*) as payment_count,
                    SUM(CASE WHEN amount > 0 THEN amount ELSE 0 END) as total_amount
                FROM {$this->table}
                WHERE payment_date >= DATE_SUB(NOW(), INTERVAL :days DAY)
                AND payment_status = 'completed'
                GROUP BY DATE(payment_date)
                ORDER BY payment_date DESC";
        
        return $this->query($sql, [':days' => $days]);
    }
}
?>
