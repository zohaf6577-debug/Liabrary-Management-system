<?php
/**
 * CSRF Protection Utilities
 * Library Management System - University of Chakwal
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Generate or get existing CSRF token
 * @return string
 */
function csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Return hidden CSRF input field HTML
 * @return string
 */
function csrf_input() {
    $token = htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8');
    return '<input type="hidden" name="csrf_token" value="' . $token . '">';
}

/**
 * Verify submitted CSRF token
 * @param string|null $token
 * @return bool
 */
function csrf_verify($token = null) {
    if ($token === null) {
        $token = $_POST['csrf_token'] ?? $_GET['csrf_token'] ?? '';
    }
    if (empty($_SESSION['csrf_token']) || empty($token)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Require valid CSRF token on POST requests or terminate with 403
 */
function require_csrf() {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!csrf_verify()) {
            http_response_code(403);
            die("
            <div style='font-family: Arial, sans-serif; max-width: 500px; margin: 50px auto; padding: 20px; border: 1px solid #ef4444; border-radius: 8px; background: #fff5f5; color: #991b1b;'>
                <h3>Security Validation Failed (CSRF)</h3>
                <p>The form session expired or the security token was invalid. Please go back, refresh the page, and try again.</p>
                <a href='javascript:history.back()' style='display:inline-block; padding: 8px 16px; background:#1e3a8a; color:white; text-decoration:none; border-radius:4px;'>Go Back</a>
            </div>
            ");
        }
    }
}
