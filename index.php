<?php
/**
 * SmartMart - Main Entry Point
 * Redirects to appropriate page based on authentication status
 */

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/session.php';

if (isLoggedIn()) {
    redirect('/dashboard/');
} else {
    redirect('/auth/login.php');
}
?>
