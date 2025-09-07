<?php
/**
 * SmartMart - Products List Page
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../controllers/ProductController.php';

$controller = new ProductController();
$controller->index();
?>
