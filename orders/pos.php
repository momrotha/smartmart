<?php
/**
 * SmartMart - POS Interface
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../controllers/OrderController.php';

$controller = new OrderController();
$controller->pos();
?>
