<?php
/**
 * SmartMart - Process Payment Page
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../controllers/PaymentController.php';

$controller = new PaymentController();
$controller->process();
?>
