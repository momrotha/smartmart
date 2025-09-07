<?php
/**
 * SmartMart - Search Products API for POS
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../controllers/OrderController.php';

$controller = new OrderController();
$controller->searchProducts();
?>
