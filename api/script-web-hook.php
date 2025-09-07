<?php
/**
 * SmartMart - Stripe Webhook Handler
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../controller/PaymentController.php';

$controller = new PaymentController();
$controller->stripeWebhook();
?>
