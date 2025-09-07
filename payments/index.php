<?php
/**
 * SmartMart - Payment History Page
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../controllers/PaymentController.php';

$controller = new PaymentController();
$controller->index();
?>
