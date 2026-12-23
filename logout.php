<?php
/**
 * User Logout Script
 * Library Management System - University of Chakwal
 * Requirement: FR-15
 */

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

logout_user();

// Re-start clean session for the flash notification
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
set_flash('info', 'You have been successfully logged out.');

redirect('index.php');
