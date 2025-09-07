<?php
/**
 * SmartMart - View Order Page
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../controllers/OrderController.php';

$controller = new OrderController();
$controller->view();
?>
