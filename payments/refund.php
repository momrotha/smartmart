<?php
/**
 * SmartMart - Process Refund Page
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../controllers/PaymentController.php';

$controller = new PaymentController();
$controller->refund();
?>
