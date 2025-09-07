
<?php
/**
 * SmartMart - Login Page Entry Point
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../controller/AuthController.php';

$authController = new AuthController();
$authController->login();
?>
