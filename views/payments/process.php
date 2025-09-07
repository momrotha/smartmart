<?php
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/functions.php';
requireRole(ROLE_CASHIER);

$pageTitle = 'Process Payment';
include __DIR__ . '/../layouts/header.php';
?>

<div class="container-fluid">
    <div class="row">
        <?php include __DIR__ . '/../layouts/sidebar.php'; ?>
        
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">Process Payment</h1>
                <div class="btn-toolbar mb-2 mb-md-0">
                    <a href="/orders/view.php?id=<?php echo $order['order_id']; ?>" class="btn btn-outline-secondary">
                        <i class="bi bi-arrow-left me-1"></i>Back to Order
                    </a>
                </div>
            </div>
            
            <?php displayFlashMessage(); ?>
            
            <div class="row">
                <div class="col-md-8">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">Payment Details</h5>
                        </div>
                        <div class="card-body">
                            <form method="POST" id="paymentForm">
                                <?php echo csrfTokenField(); ?>
                                
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label">Order Number</label>
                                        <input type="text" class="form-control" value="<?php echo htmlspecialchars($order['order_number']); ?>" readonly>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Total Amount</label>
                                        <input type="text" class="form-control" value="<?php echo formatCurrency($order['total_amount']); ?>" readonly>
                                        <input type="hidden" name="amount" value="<?php echo $order['total_amount']; ?>">
                                    </div>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">Payment Method</label>
                                    <select name="payment_method" id="paymentMethod" class="form-select" required>
                                        <option value="">Select Payment Method</option>
                                        <option value="cash">Cash</option>
                                        <option value="card">Card (Terminal)</option>
                                        <option value="digital">Digital Payment</option>
                                    </select>
                                </div>
                                
                                <!-- Cash Payment Fields -->
                                <div id="cashFields" class="payment-fields" style="display: none;">
                                    <div class="mb-3">
                                        <label class="form-label">Amount Received</label>
                                        <input type="number" name="received_amount" class="form-control" step="0.01" min="<?php echo $order['total_amount']; ?>">
                                        <div class="form-text">Enter the amount received from customer</div>
                                    </div>
                                    <div id="changeAmount" class="alert alert-info" style="display: none;">
                                        <strong>Change to give: <span id="changeValue">$0.00</span></strong>
                                    </div>
                                </div>
                                
                                <!-- Card Payment Fields -->
                                <div id="cardFields" class="payment-fields" style="display: none;">
                                    <div class="mb-3">
                                        <label class="form-label">Transaction ID (Optional)</label>
                                        <input type="text" name="transaction_id" class="form-control" placeholder="Enter transaction ID from card terminal">
                                    </div>
                                </div>
                                
                                <!-- Digital Payment Fields -->
                                <div id="digitalFields" class="payment-fields" style="display: none;">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="card">
                                                <div class="card-header">
                                                    <h6 class="mb-0">Stripe Payment</h6>
                                                </div>
                                                <div class="card-body">
                                                    <div id="stripe-card-element" class="form-control mb-3" style="height: 40px; padding: 10px;">
                                                        <!-- Stripe Elements will create form elements here -->
                                                    </div>
                                                    <button type="button" id="stripePayBtn" class="btn btn-primary w-100">
                                                        Pay with Stripe
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="card">
                                                <div class="card-header">
                                                    <h6 class="mb-0">PayPal Payment</h6>
                                                </div>
                                                <div class="card-body">
                                                    <div id="paypal-button-container"></div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                                    <button type="submit" class="btn btn-success" id="processPaymentBtn" disabled>
                                        <i class="bi bi-credit-card me-2"></i>Process Payment
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-4">
                    <div class="card">
                        <div class="card-header">
                            <h6 class="mb-0">Order Summary</h6>
                        </div>
                        <div class="card-body">
                            <div class="d-flex justify-content-between mb-2">
                                <span>Subtotal:</span>
                                <span><?php echo formatCurrency($order['subtotal']); ?></span>
                            </div>
                            <div class="d-flex justify-content-between mb-2">
                                <span>Tax:</span>
                                <span><?php echo formatCurrency($order['tax_amount']); ?></span>
                            </div>
                            <div class="d-flex justify-content-between mb-2">
                                <span>Discount:</span>
                                <span>-<?php echo formatCurrency($order['discount_amount']); ?></span>
                            </div>
                            <hr>
                            <div class="d-flex justify-content-between">
                                <strong>Total:</strong>
                                <strong><?php echo formatCurrency($order['total_amount']); ?></strong>
                            </div>
                        </div>
                    </div>
                    
                    <?php if ($order['customer_name']): ?>
                    <div class="card mt-3">
                        <div class="card-header">
                            <h6 class="mb-0">Customer Information</h6>
                        </div>
                        <div class="card-body">
                            <p class="mb-1"><strong><?php echo htmlspecialchars($order['customer_name']); ?></strong></p>
                            <p class="mb-1 text-muted"><?php echo htmlspecialchars($order['customer_code']); ?></p>
                            <?php if ($order['customer_phone']): ?>
                                <p class="mb-0 text-muted"><?php echo htmlspecialchars($order['customer_phone']); ?></p>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>
</div>

<!-- Stripe JS -->
<script src="https://js.stripe.com/v3/"></script>

<!-- PayPal JS -->
<script src="https://www.paypal.com/sdk/js?client-id=<?php echo PAYPAL_CLIENT_ID; ?>&currency=USD"></script>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const paymentMethodSelect = document.getElementById('paymentMethod');
    const processPaymentBtn = document.getElementById('processPaymentBtn');
    const receivedAmountInput = document.querySelector('input[name="received_amount"]');
    
    // Initialize Stripe
    const stripe = Stripe('<?php echo STRIPE_PUBLIC_KEY; ?>');
    const elements = stripe.elements();
    const cardElement = elements.create('card');
    cardElement.mount('#stripe-card-element');
    
    // Payment method change handler
    paymentMethodSelect.addEventListener('change', function() {
        // Hide all payment fields
        document.querySelectorAll('.payment-fields').forEach(field => {
            field.style.display = 'none';
        });
        
        // Show relevant fields
        const method = this.value;
        if (method) {
            document.getElementById(method + 'Fields').style.display = 'block';
            processPaymentBtn.disabled = false;
        } else {
            processPaymentBtn.disabled = true;
        }
    });
    
    // Cash payment change calculation
    if (receivedAmountInput) {
        receivedAmountInput.addEventListener('input', function() {
            const received = parseFloat(this.value) || 0;
            const total = <?php echo $order['total_amount']; ?>;
            const change = received - total;
            
            const changeDiv = document.getElementById('changeAmount');
            const changeValue = document.getElementById('changeValue');
            
            if (change > 0) {
                changeValue.textContent = '$' + change.toFixed(2);
                changeDiv.style.display = 'block';
            } else {
                changeDiv.style.display = 'none';
            }
        });
    }
    
    // Stripe payment handler
    document.getElementById('stripePayBtn').addEventListener('click', async function() {
        const {token, error} = await stripe.createToken(cardElement);
        
        if (error) {
            alert('Error: ' + error.message);
        } else {
            // Add token to form and submit
            const form = document.getElementById('paymentForm');
            const tokenInput = document.createElement('input');
            tokenInput.type = 'hidden';
            tokenInput.name = 'stripe_token';
            tokenInput.value = token.id;
            form.appendChild(tokenInput);
            form.submit();
        }
    });
    
    // PayPal payment handler
    paypal.Buttons({
        createOrder: function(data, actions) {
            return actions.order.create({
                purchase_units: [{
                    amount: {
                        value: '<?php echo $order['total_amount']; ?>'
                    }
                }]
            });
        },
        onApprove: function(data, actions) {
            return actions.order.capture().then(function(details) {
                // Add PayPal transaction ID to form and submit
                const form = document.getElementById('paymentForm');
                const transactionInput = document.createElement('input');
                transactionInput.type = 'hidden';
                transactionInput.name = 'paypal_transaction_id';
                transactionInput.value = details.id;
                form.appendChild(transactionInput);
                
                // Set payment method to digital
                document.getElementById('paymentMethod').value = 'digital';
                form.submit();
            });
        }
    }).render('#paypal-button-container');
});
</script>

<?php include __DIR__ . '/../layouts/footer.php'; ?>
