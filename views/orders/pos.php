<?php
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../includes/functions.php';
requireRole(ROLE_CASHIER);

$pageTitle = 'Point of Sale';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?> - SmartMart</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        .pos-container {
            height: 100vh;
            overflow: hidden;
        }
        .product-search {
            background: #f8f9fa;
            border-bottom: 1px solid #dee2e6;
        }
        .cart-section {
            background: white;
            border-left: 1px solid #dee2e6;
            height: 100vh;
            overflow-y: auto;
        }
        .product-grid {
            height: calc(100vh - 120px);
            overflow-y: auto;
            padding: 1rem;
        }
        .product-card {
            cursor: pointer;
            transition: all 0.3s;
            border: 2px solid transparent;
        }
        .product-card:hover {
            border-color: #0d6efd;
            transform: translateY(-2px);
        }
        .cart-item {
            border-bottom: 1px solid #eee;
            padding: 0.75rem 0;
        }
        .cart-total {
            background: #f8f9fa;
            border-top: 2px solid #dee2e6;
            position: sticky;
            bottom: 0;
        }
        .barcode-input {
            font-family: monospace;
            font-size: 1.1rem;
        }
        .quantity-controls {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        .quantity-btn {
            width: 30px;
            height: 30px;
            padding: 0;
            display: flex;
            align-items: center;
            justify-content: center;
        }
    </style>
</head>
<body>
    <div class="pos-container">
        <div class="row g-0 h-100">
            <!-- Products Section -->
            <div class="col-8">
                <!-- Search Bar -->
                <div class="product-search p-3">
                    <div class="row g-2">
                        <div class="col-6">
                            <input type="text" id="productSearch" class="form-control" 
                                   placeholder="Search products..." autocomplete="off">
                        </div>
                        <div class="col-6">
                            <input type="text" id="barcodeInput" class="form-control barcode-input" 
                                   placeholder="Scan or enter barcode..." autocomplete="off">
                        </div>
                    </div>
                </div>
                
                <!-- Products Grid -->
                <div class="product-grid">
                    <div id="productsContainer" class="row g-3">
                        <div class="col-12 text-center text-muted py-5">
                            <i class="bi bi-search fs-1"></i>
                            <p class="mt-2">Search for products to add to cart</p>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Cart Section -->
            <div class="col-4 cart-section">
                <div class="p-3 border-bottom">
                    <h5 class="mb-0">
                        <i class="bi bi-cart3 me-2"></i>Shopping Cart
                    </h5>
                </div>
                
                <!-- Customer Selection -->
                <div class="p-3 border-bottom">
                    <label class="form-label small">Customer (Optional)</label>
                    <select id="customerSelect" class="form-select form-select-sm">
                        <option value="">Walk-in Customer</option>
                    </select>
                </div>
                
                <!-- Cart Items -->
                <div id="cartItems" class="flex-grow-1">
                    <div class="text-center text-muted py-5">
                        <i class="bi bi-cart-x fs-1"></i>
                        <p class="mt-2">Cart is empty</p>
                    </div>
                </div>
                
                <!-- Cart Total -->
                <div class="cart-total p-3">
                    <div class="row mb-2">
                        <div class="col">Subtotal:</div>
                        <div class="col-auto" id="subtotalAmount">$0.00</div>
                    </div>
                    <div class="row mb-2">
                        <div class="col">Tax (10%):</div>
                        <div class="col-auto" id="taxAmount">$0.00</div>
                    </div>
                    <div class="row mb-2">
                        <div class="col">Discount:</div>
                        <div class="col-auto">
                            <input type="number" id="discountInput" class="form-control form-control-sm text-end" 
                                   value="0" min="0" step="0.01" style="width: 80px;">
                        </div>
                    </div>
                    <hr>
                    <div class="row mb-3">
                        <div class="col"><strong>Total:</strong></div>
                        <div class="col-auto"><strong id="totalAmount">$0.00</strong></div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label small">Payment Method</label>
                        <select id="paymentMethod" class="form-select form-select-sm">
                            <option value="cash">Cash</option>
                            <option value="card">Card</option>
                            <option value="digital">Digital Payment</option>
                        </select>
                    </div>
                    
                    <button id="processOrderBtn" class="btn btn-success w-100" disabled>
                        <i class="bi bi-credit-card me-2"></i>Process Order
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Order Success Modal -->
    <div class="modal fade" id="orderSuccessModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title">
                        <i class="bi bi-check-circle me-2"></i>Order Processed Successfully
                    </h5>
                </div>
                <div class="modal-body text-center">
                    <p class="mb-3">Order has been processed successfully!</p>
                    <p><strong>Order Number: <span id="orderNumber"></span></strong></p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="newOrder()">New Order</button>
                    <button type="button" class="btn btn-primary" onclick="printReceipt()">Print Receipt</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // POS System JavaScript
        let cart = [];
        let customers = [];
        let currentOrderId = null;
        
        // Initialize POS
        document.addEventListener('DOMContentLoaded', function() {
            loadCustomers();
            setupEventListeners();
        });
        
        function setupEventListeners() {
            // Product search
            document.getElementById('productSearch').addEventListener('input', debounce(searchProducts, 300));
            
            // Barcode input
            document.getElementById('barcodeInput').addEventListener('keypress', function(e) {
                if (e.key === 'Enter') {
                    searchByBarcode(this.value);
                    this.value = '';
                }
            });
            
            // Discount input
            document.getElementById('discountInput').addEventListener('input', updateCartTotal);
            
            // Process order button
            document.getElementById('processOrderBtn').addEventListener('click', processOrder);
        }
        
        function debounce(func, wait) {
            let timeout;
            return function executedFunction(...args) {
                const later = () => {
                    clearTimeout(timeout);
                    func(...args);
                };
                clearTimeout(timeout);
                timeout = setTimeout(later, wait);
            };
        }
        
        function searchProducts() {
            const query = document.getElementById('productSearch').value;
            
            if (query.length < 2) {
                document.getElementById('productsContainer').innerHTML = `
                    <div class="col-12 text-center text-muted py-5">
                        <i class="bi bi-search fs-1"></i>
                        <p class="mt-2">Search for products to add to cart</p>
                    </div>
                `;
                return;
            }
            
            fetch(`/orders/search-products.php?q=${encodeURIComponent(query)}`)
                .then(response => response.json())
                .then(products => {
                    displayProducts(products);
                })
                .catch(error => {
                    console.error('Error searching products:', error);
                });
        }
        
        function searchByBarcode(barcode) {
            if (!barcode) return;
            
            fetch(`/orders/get-product-by-barcode.php?barcode=${encodeURIComponent(barcode)}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        addToCart(data.product);
                    } else {
                        alert(data.message);
                    }
                })
                .catch(error => {
                    console.error('Error searching by barcode:', error);
                });
        }
        
        function displayProducts(products) {
            const container = document.getElementById('productsContainer');
            
            if (products.length === 0) {
                container.innerHTML = `
                    <div class="col-12 text-center text-muted py-5">
                        <i class="bi bi-box-seam fs-1"></i>
                        <p class="mt-2">No products found</p>
                    </div>
                `;
                return;
            }
            
            container.innerHTML = products.map(product => `
                <div class="col-md-6 col-lg-4">
                    <div class="card product-card h-100" onclick="addToCart(${JSON.stringify(product).replace(/"/g, '&quot;')})">
                        <div class="card-body p-3">
                            <h6 class="card-title mb-1">${product.product_name}</h6>
                            <p class="card-text small text-muted mb-2">${product.product_code}</p>
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="fw-bold text-success">$${parseFloat(product.selling_price).toFixed(2)}</span>
                                <small class="text-muted">${product.stock_quantity} ${product.unit}</small>
                            </div>
                        </div>
                    </div>
                </div>
            `).join('');
        }
        
        function addToCart(product) {
            const existingItem = cart.find(item => item.product_id === product.product_id);
            
            if (existingItem) {
                if (existingItem.quantity < product.stock_quantity) {
                    existingItem.quantity++;
                } else {
                    alert('Insufficient stock');
                    return;
                }
            } else {
                cart.push({
                    product_id: product.product_id,
                    product_name: product.product_name,
                    product_code: product.product_code,
                    price: parseFloat(product.selling_price),
                    quantity: 1,
                    stock_quantity: product.stock_quantity,
                    unit: product.unit
                });
            }
            
            updateCartDisplay();
            updateCartTotal();
        }
        
        function updateCartDisplay() {
            const container = document.getElementById('cartItems');
            
            if (cart.length === 0) {
                container.innerHTML = `
                    <div class="text-center text-muted py-5">
                        <i class="bi bi-cart-x fs-1"></i>
                        <p class="mt-2">Cart is empty</p>
                    </div>
                `;
                document.getElementById('processOrderBtn').disabled = true;
                return;
            }
            
            container.innerHTML = cart.map((item, index) => `
                <div class="cart-item">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <div class="flex-grow-1">
                            <h6 class="mb-1">${item.product_name}</h6>
                            <small class="text-muted">${item.product_code}</small>
                        </div>
                        <button class="btn btn-sm btn-outline-danger" onclick="removeFromCart(${index})">
                            <i class="bi bi-trash"></i>
                        </button>
                    </div>
                    <div class="d-flex justify-content-between align-items-center">
                        <div class="quantity-controls">
                            <button class="btn btn-sm btn-outline-secondary quantity-btn" onclick="updateQuantity(${index}, -1)">-</button>
                            <span class="mx-2">${item.quantity}</span>
                            <button class="btn btn-sm btn-outline-secondary quantity-btn" onclick="updateQuantity(${index}, 1)">+</button>
                        </div>
                        <div class="text-end">
                            <div>$${item.price.toFixed(2)} each</div>
                            <strong>$${(item.price * item.quantity).toFixed(2)}</strong>
                        </div>
                    </div>
                </div>
            `).join('');
            
            document.getElementById('processOrderBtn').disabled = false;
        }
        
        function updateQuantity(index, change) {
            const item = cart[index];
            const newQuantity = item.quantity + change;
            
            if (newQuantity <= 0) {
                removeFromCart(index);
                return;
            }
            
            if (newQuantity > item.stock_quantity) {
                alert('Insufficient stock');
                return;
            }
            
            item.quantity = newQuantity;
            updateCartDisplay();
            updateCartTotal();
        }
        
        function removeFromCart(index) {
            cart.splice(index, 1);
            updateCartDisplay();
            updateCartTotal();
        }
        
        function updateCartTotal() {
            const subtotal = cart.reduce((sum, item) => sum + (item.price * item.quantity), 0);
            const discount = parseFloat(document.getElementById('discountInput').value) || 0;
            const tax = (subtotal - discount) * 0.10; // 10% tax
            const total = subtotal - discount + tax;
            
            document.getElementById('subtotalAmount').textContent = `$${subtotal.toFixed(2)}`;
            document.getElementById('taxAmount').textContent = `$${tax.toFixed(2)}`;
            document.getElementById('totalAmount').textContent = `$${total.toFixed(2)}`;
        }
        
        function processOrder() {
            if (cart.length === 0) {
                alert('Cart is empty');
                return;
            }
            
            const subtotal = cart.reduce((sum, item) => sum + (item.price * item.quantity), 0);
            const discount = parseFloat(document.getElementById('discountInput').value) || 0;
            const tax = (subtotal - discount) * 0.10;
            const total = subtotal - discount + tax;
            
            const orderData = {
                cart_items: JSON.stringify(cart),
                customer_id: document.getElementById('customerSelect').value,
                subtotal: subtotal,
                tax_amount: tax,
                discount_amount: discount,
                total_amount: total,
                payment_method: document.getElementById('paymentMethod').value,
                csrf_token: '<?php echo generateCSRFToken(); ?>'
            };
            
            document.getElementById('processOrderBtn').disabled = true;
            document.getElementById('processOrderBtn').innerHTML = '<i class="bi bi-hourglass-split me-2"></i>Processing...';
            
            fetch('/orders/pos.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: new URLSearchParams(orderData)
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    currentOrderId = data.order_id;
                    document.getElementById('orderNumber').textContent = data.order_number;
                    new bootstrap.Modal(document.getElementById('orderSuccessModal')).show();
                } else {
                    alert('Error: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error processing order:', error);
                alert('Error processing order');
            })
            .finally(() => {
                document.getElementById('processOrderBtn').disabled = false;
                document.getElementById('processOrderBtn').innerHTML = '<i class="bi bi-credit-card me-2"></i>Process Order';
            });
        }
        
        function newOrder() {
            cart = [];
            document.getElementById('customerSelect').value = '';
            document.getElementById('discountInput').value = '0';
            document.getElementById('paymentMethod').value = 'cash';
            document.getElementById('productSearch').value = '';
            updateCartDisplay();
            updateCartTotal();
            bootstrap.Modal.getInstance(document.getElementById('orderSuccessModal')).hide();
        }
        
        function printReceipt() {
            if (currentOrderId) {
                window.open(`/orders/receipt.php?id=${currentOrderId}`, '_blank');
            }
        }
        
        function loadCustomers() {
            // This would typically load customers from the server
            // For now, we'll leave it empty as it's optional
        }
    </script>
</body>
</html>
