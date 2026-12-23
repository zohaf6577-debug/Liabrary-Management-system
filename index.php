<?php
/**
 * User Authentication Portal (Login)
 * Library Management System - University of Chakwal
 * Requirement: FR-01, FR-02
 */

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/functions.php';

// If already authenticated, redirect straight to role dashboard
if (is_logged_in()) {
    $user = current_user();
    redirect(get_role_dashboard_url($user['role']));
}

$error = '';
$flash = get_flash();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();

    $identity = trim($_POST['identity'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($identity) || empty($password)) {
        $error = 'Please enter both your Username/Email and Password.';
    } else {
        $pdo = getDBConnection();
        // Allow login by either username OR email address
        $stmt = $pdo->prepare("
            SELECT user_id, username, email, password_hash, role, status 
            FROM users 
            WHERE username = ? OR email = ?
            LIMIT 1
        ");
        $stmt->execute([$identity, $identity]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {
            if ($user['status'] !== 'Active') {
                $error = 'Your account has been deactivated. Please contact the Library Administrator.';
            } else {
                login_user($user);
                set_flash('success', 'Welcome back, ' . htmlspecialchars($user['username']) . '!');
                redirect(get_role_dashboard_url($user['role']));
            }
        } else {
            $error = 'Invalid credentials. Please verify your username/email and password.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | University of Chakwal LMS</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <!-- Custom Theme CSS -->
    <link rel="stylesheet" href="<?= url('assets/css/style.css') ?>">
</head>
<body class="login-body">

<div class="login-card">
    <!-- Card Header Banner -->
    <div class="login-header">
        <img src="<?= url('assets/img/uoc-logo.svg') ?>" alt="University of Chakwal Logo" class="login-logo">
        <h4 class="text-white mb-1 fw-bold">The University of Chakwal</h4>
        <p class="text-white-50 mb-0 small">Department of CS &amp; IT &bull; Library Management System</p>
    </div>

    <!-- Login Form Body -->
    <div class="p-4 p-md-5">
        <div class="text-center mb-4">
            <h5 class="fw-bold mb-1 text-primary-blue">Welcome to UOC Library</h5>
            <p class="text-muted small">Sign in with your academic credentials to proceed</p>
        </div>

        <?php if ($flash): ?>
            <div class="alert alert-<?= escape($flash['type']) ?> py-2 small mb-3">
                <i class="bi bi-info-circle me-1"></i> <?= escape($flash['message']) ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger py-2 small mb-3">
                <i class="bi bi-exclamation-octagon-fill me-1"></i> <?= escape($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="<?= url('index.php') ?>" class="needs-validation" novalidate>
            <?= csrf_input() ?>

            <div class="mb-3">
                <label for="loginUsername" class="form-label small fw-semibold">Username or Institutional Email</label>
                <div class="input-group">
                    <span class="input-group-text bg-light text-muted"><i class="bi bi-person"></i></span>
                    <input type="text" name="identity" id="loginUsername" class="form-control" placeholder="e.g. admin or student@uoc.edu.pk" required autofocus value="<?= isset($_POST['identity']) ? escape($_POST['identity']) : '' ?>">
                    <div class="invalid-feedback">Please enter your username or email.</div>
                </div>
            </div>

            <div class="mb-4">
                <div class="d-flex justify-content-between align-items-center">
                    <label for="loginPassword" class="form-label small fw-semibold mb-1">Password</label>
                </div>
                <div class="input-group">
                    <span class="input-group-text bg-light text-muted"><i class="bi bi-lock"></i></span>
                    <input type="password" name="password" id="loginPassword" class="form-control" placeholder="Enter your password" required>
                    <div class="invalid-feedback">Please enter your password.</div>
                </div>
            </div>

            <button type="submit" class="btn btn-primary w-100 py-2.5 fw-semibold shadow-sm">
                <i class="bi bi-box-arrow-in-right me-1"></i> Secure Sign In
            </button>
        </form>

        <!-- Quick Demo Credentials Box -->
        <div class="mt-4 pt-3 border-top">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <span class="text-muted small fw-semibold text-uppercase" style="font-size: 0.7rem;">Quick Login Demo:</span>
                <span class="badge bg-light text-dark border">Click to auto-fill</span>
            </div>
            <div class="d-grid gap-1">
                <button type="button" class="btn btn-sm btn-outline-secondary text-start d-flex justify-content-between align-items-center" onclick="fillLogin('admin', 'admin123')">
                    <span><i class="bi bi-shield-lock text-danger me-1"></i> <strong>Admin</strong> (admin)</span>
                    <code class="small text-muted">admin123</code>
                </button>
                <button type="button" class="btn btn-sm btn-outline-secondary text-start d-flex justify-content-between align-items-center" onclick="fillLogin('librarian1', 'lib123')">
                    <span><i class="bi bi-journal-bookmark text-teal me-1"></i> <strong>Librarian</strong> (librarian1)</span>
                    <code class="small text-muted">lib123</code>
                </button>
                <button type="button" class="btn btn-sm btn-outline-secondary text-start d-flex justify-content-between align-items-center" onclick="fillLogin('malaika', 'student123')">
                    <span><i class="bi bi-mortarboard text-primary me-1"></i> <strong>Member</strong> (malaika)</span>
                    <code class="small text-muted">student123</code>
                </button>
            </div>
        </div>

    </div>
</div>

<!-- Bootstrap 5 Bundle JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= url('assets/js/main.js') ?>"></script>
</body>
</html>
