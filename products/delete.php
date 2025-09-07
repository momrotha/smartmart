<?php
/**
 * SmartMart - Delete Product Handler
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../controllers/ProductController.php';

$controller = new ProductController();
$controller->delete();
?>
