
<?php
/**
 * SmartMart - Logout Handler
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../controller/AuthController.php';
$authController = new AuthController();
$authController->logout();
?>
