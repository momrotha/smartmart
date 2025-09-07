<?php
/**
 * SmartMart - Application Constants
 */

// User Roles
define('ROLE_OWNER', 'owner');
define('ROLE_MANAGER', 'manager');
define('ROLE_CASHIER', 'cashier');
define('ROLE_EMPLOYEE', 'employee');

// Order Status
define('ORDER_PENDING', 'pending');
define('ORDER_PROCESSING', 'processing');
define('ORDER_COMPLETED', 'completed');
define('ORDER_CANCELLED', 'cancelled');
define('ORDER_REFUNDED', 'refunded');

// Payment Status
define('PAYMENT_PENDING', 'pending');
define('PAYMENT_COMPLETED', 'completed');
define('PAYMENT_FAILED', 'failed');
define('PAYMENT_REFUNDED', 'refunded');

// Payment Methods
define('PAYMENT_CASH', 'cash');
define('PAYMENT_CARD', 'card');
define('PAYMENT_DIGITAL', 'digital');
define('PAYMENT_BANK_TRANSFER', 'bank_transfer');

// Product Status
define('PRODUCT_ACTIVE', 'active');
define('PRODUCT_INACTIVE', 'inactive');
define('PRODUCT_OUT_OF_STOCK', 'out_of_stock');

// Purchase Order Status
define('PURCHASE_PENDING', 'pending');
define('PURCHASE_ORDERED', 'ordered');
define('PURCHASE_RECEIVED', 'received');
define('PURCHASE_CANCELLED', 'cancelled');

// Alert Types
define('ALERT_SUCCESS', 'success');
define('ALERT_ERROR', 'error');
define('ALERT_WARNING', 'warning');
define('ALERT_INFO', 'info');

// Low Stock Threshold
define('LOW_STOCK_THRESHOLD', 10);

// File Types
define('IMAGE_EXTENSIONS', ['jpg', 'jpeg', 'png', 'gif', 'webp']);
define('DOCUMENT_EXTENSIONS', ['pdf', 'doc', 'docx', 'xls', 'xlsx']);
?>
