<?php
/**
 * Authentication and Role-Based Access Control (RBAC)
 * Library Management System - University of Chakwal
 */

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', '1');
    ini_set('session.use_only_cookies', '1');
    session_start();
}

require_once __DIR__ . '/functions.php';

/**
 * Check if a user is actively authenticated
 * @return bool
 */
function is_logged_in() {
    return !empty($_SESSION['user_id']) && !empty($_SESSION['role']);
}

/**
 * Return current logged-in user profile from session
 * @return array|null
 */
function current_user() {
    if (!is_logged_in()) {
        return null;
    }
    return [
        'user_id'    => $_SESSION['user_id'],
        'username'   => $_SESSION['username'],
        'email'      => $_SESSION['email'],
        'role'       => $_SESSION['role'],
        'full_name'  => $_SESSION['full_name'] ?? $_SESSION['username'],
        'member_id'  => $_SESSION['member_id'] ?? null,
        'student_id' => $_SESSION['student_id'] ?? null
    ];
}

/**
 * Check if the user holds one of the specified roles
 * @param string|array $roles Single role string or array of role strings
 * @return bool
 */
function has_role($roles) {
    if (!is_logged_in()) {
        return false;
    }
    if (is_string($roles)) {
        $roles = [$roles];
    }
    return in_array($_SESSION['role'], $roles, true);
}

/**
 * Enforce authentication and role permissions
 * Redirects to login if unauthenticated, or shows 403 / redirects if forbidden
 * @param string|array $allowedRoles
 */
function require_role($allowedRoles) {
    if (is_string($allowedRoles)) {
        $allowedRoles = [$allowedRoles];
    }

    if (!is_logged_in()) {
        set_flash('warning', 'Please sign in to access the system.');
        redirect('index.php');
    }

    if (!in_array($_SESSION['role'], $allowedRoles, true)) {
        // Logged in, but unauthorized for this section
        set_flash('danger', 'Access denied. You do not have permission to access that area.');
        $target = get_role_dashboard_url($_SESSION['role']);
        redirect($target);
    }
}

/**
 * Resolve the home dashboard URL for a given role
 * @param string $role
 * @return string
 */
function get_role_dashboard_url($role) {
    switch ($role) {
        case 'admin':
            return 'admin/dashboard.php';
        case 'librarian':
            return 'librarian/dashboard.php';
        case 'member':
            return 'member/dashboard.php';
        default:
            return 'index.php';
    }
}

/**
 * Populate session for an authenticated user
 * @param array $user
 */
function login_user($user) {
    // Regenerate session ID to prevent session fixation
    session_regenerate_id(true);

    $_SESSION['user_id']  = $user['user_id'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['email']    = $user['email'];
    $_SESSION['role']     = $user['role'];

    // If role is member, fetch and cache member_id & student_id
    if ($user['role'] === 'member') {
        $pdo = getDBConnection();
        $stmt = $pdo->prepare("SELECT member_id, student_id, full_name FROM members WHERE user_id = ?");
        $stmt->execute([$user['user_id']]);
        $member = $stmt->fetch();
        if ($member) {
            $_SESSION['member_id']  = $member['member_id'];
            $_SESSION['student_id'] = $member['student_id'];
            $_SESSION['full_name']  = $member['full_name'];
        } else {
            $_SESSION['full_name']  = $user['username'];
        }
    } else {
        $_SESSION['full_name'] = ucfirst($user['username']);
    }
}

/**
 * Terminate user session completely
 */
function logout_user() {
    $_SESSION = [];

    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params["path"],
            $params["domain"],
            $params["secure"],
            $params["httponly"]
        );
    }

    session_destroy();
}
