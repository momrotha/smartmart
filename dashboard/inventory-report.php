<?php
/**
 * SmartMart - Inventory Report Page
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../controller/DatabaseController.php';

$controller = new DashboardController();
$controller->inventoryReport();
?>
