<?php ob_start();
/**
 * Shared Header & Navigation Template
 * Library Management System - University of Chakwal
 */

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/csrf.php';

// Enforce login for any page using the main header
if (!is_logged_in()) {
    set_flash('warning', 'Please log in to continue.');
    redirect('index.php');
}

// Background maintenance: sync overdue loans
sync_overdue_issues();

$user = current_user();
$role = $user['role'] ?? 'member';
$pageTitle = $pageTitle ?? 'Dashboard';
$activeNav = $activeNav ?? 'dashboard';
$flash = get_flash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= escape($pageTitle) ?> | University of Chakwal LMS</title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    
    <!-- Custom Theme CSS -->
    <link rel="stylesheet" href="<?= url('assets/css/style.css') ?>">
</head>
<body>

<div class="sidebar-backdrop" id="sidebarBackdrop"></div>

<div class="app-wrapper">
    <!-- ===================================================================
         SIDEBAR NAVIGATION
         =================================================================== -->
    <aside class="app-sidebar">
        <!-- Brand / University Header -->
        <a href="<?= url(get_role_dashboard_url($role)) ?>" class="sidebar-brand">
            <img src="<?= url('assets/img/uoc-logo.svg') ?>" alt="University of Chakwal Crest" class="sidebar-logo">
            <div class="brand-text">
                <h6>Uni of Chakwal</h6>
                <small>Library System</small>
            </div>
        </a>

        <!-- Role-Specific Navigation Menu -->
        <ul class="sidebar-menu">
            <?php if ($role === 'admin'): ?>
                <!-- ADMIN MENU -->
                <li class="menu-heading">Administration</li>
                <li class="nav-item">
                    <a href="<?= url('admin/dashboard.php') ?>" class="nav-link <?= $activeNav === 'dashboard' ? 'active' : '' ?>">
                        <i class="bi bi-speedometer2"></i>
                        <span>Dashboard</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="<?= url('admin/users.php') ?>" class="nav-link <?= $activeNav === 'users' ? 'active' : '' ?>">
                        <i class="bi bi-people-fill"></i>
                        <span>User Management</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="<?= url('admin/settings.php') ?>" class="nav-link <?= $activeNav === 'settings' ? 'active' : '' ?>">
                        <i class="bi bi-sliders"></i>
                        <span>System Settings</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="<?= url('admin/reports.php') ?>" class="nav-link <?= $activeNav === 'reports' ? 'active' : '' ?>">
                        <i class="bi bi-bar-chart-line-fill"></i>
                        <span>System Reports</span>
                    </a>
                </li>

            <?php elseif ($role === 'librarian'): ?>
                <!-- LIBRARIAN MENU -->
                <li class="menu-heading">Main Menu</li>
                <li class="nav-item">
                    <a href="<?= url('librarian/dashboard.php') ?>" class="nav-link <?= $activeNav === 'dashboard' ? 'active' : '' ?>">
                        <i class="bi bi-speedometer2"></i>
                        <span>Dashboard</span>
                    </a>
                </li>
                
                <li class="menu-heading">Circulation</li>
                <li class="nav-item">
                    <a href="<?= url('librarian/issue.php') ?>" class="nav-link <?= $activeNav === 'issue' ? 'active' : '' ?>">
                        <i class="bi bi-journal-arrow-up"></i>
                        <span>Issue Book</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="<?= url('librarian/return.php') ?>" class="nav-link <?= $activeNav === 'return' ? 'active' : '' ?>">
                        <i class="bi bi-journal-arrow-down"></i>
                        <span>Return Book</span>
                    </a>
                </li>

                <li class="menu-heading">Catalog & Members</li>
                <li class="nav-item">
                    <a href="<?= url('librarian/books.php') ?>" class="nav-link <?= $activeNav === 'books' ? 'active' : '' ?>">
                        <i class="bi bi-book-fill"></i>
                        <span>Book Management</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="<?= url('librarian/members.php') ?>" class="nav-link <?= $activeNav === 'members' ? 'active' : '' ?>">
                        <i class="bi bi-person-lines-fill"></i>
                        <span>Member Management</span>
                    </a>
                </li>

                <li class="menu-heading">Services & Records</li>
                <li class="nav-item">
                    <a href="<?= url('librarian/fines.php') ?>" class="nav-link <?= $activeNav === 'fines' ? 'active' : '' ?>">
                        <i class="bi bi-cash-stack"></i>
                        <span>Fines Management</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="<?= url('librarian/reservations.php') ?>" class="nav-link <?= $activeNav === 'reservations' ? 'active' : '' ?>">
                        <i class="bi bi-bookmark-check-fill"></i>
                        <span>Reservations</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="<?= url('librarian/reports.php') ?>" class="nav-link <?= $activeNav === 'reports' ? 'active' : '' ?>">
                        <i class="bi bi-file-earmark-text-fill"></i>
                        <span>Reports & Stats</span>
                    </a>
                </li>

            <?php elseif ($role === 'member'): ?>
                <!-- MEMBER / STUDENT MENU -->
                <li class="menu-heading">Student Portal</li>
                <li class="nav-item">
                    <a href="<?= url('member/dashboard.php') ?>" class="nav-link <?= $activeNav === 'dashboard' ? 'active' : '' ?>">
                        <i class="bi bi-house-door-fill"></i>
                        <span>My Dashboard</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="<?= url('member/search.php') ?>" class="nav-link <?= $activeNav === 'search' ? 'active' : '' ?>">
                        <i class="bi bi-search"></i>
                        <span>Search Catalog</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="<?= url('member/history.php') ?>" class="nav-link <?= $activeNav === 'history' ? 'active' : '' ?>">
                        <i class="bi bi-clock-history"></i>
                        <span>Borrowing History</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="<?= url('member/reservations.php') ?>" class="nav-link <?= $activeNav === 'reservations' ? 'active' : '' ?>">
                        <i class="bi bi-bookmark-heart-fill"></i>
                        <span>My Reservations</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="<?= url('member/fines.php') ?>" class="nav-link <?= $activeNav === 'fines' ? 'active' : '' ?>">
                        <i class="bi bi-wallet2"></i>
                        <span>My Fines</span>
                    </a>
                </li>
            <?php endif; ?>
        </ul>

        <!-- Sidebar User Footer -->
        <div class="sidebar-footer">
            <div class="d-flex align-items-center justify-content-between">
                <div class="d-flex align-items-center gap-2 overflow-hidden">
                    <div class="rounded-circle bg-white text-dark d-flex align-items-center justify-content-center fw-bold" style="width: 32px; height: 32px; font-size: 0.8rem;">
                        <?= strtoupper(substr($user['username'], 0, 1)) ?>
                    </div>
                    <div class="text-truncate">
                        <div class="small fw-bold text-white text-truncate"><?= escape($user['full_name']) ?></div>
                        <div class="text-white-50" style="font-size: 0.7rem;"><?= ucfirst($role) ?></div>
                    </div>
                </div>
                <a href="<?= url('logout.php') ?>" class="btn btn-sm btn-outline-light border-0" title="Sign Out" data-bs-toggle="tooltip">
                    <i class="bi bi-box-arrow-right"></i>
                </a>
            </div>
        </div>
    </aside>

    <!-- ===================================================================
         MAIN VIEWPORT
         =================================================================== -->
    <div class="app-main">
        <!-- Top Sticky Header -->
        <header class="app-topbar">
            <div class="d-flex align-items-center gap-3">
                <button type="button" class="btn btn-outline-secondary d-lg-none py-1 px-2" id="sidebarToggleBtn" aria-label="Toggle Navigation">
                    <i class="bi bi-list fs-5"></i>
                </button>
                <div class="d-none d-sm-block">
                    <span class="text-muted small">Department of Computer Science &amp; IT &bull;</span>
                    <strong class="text-primary-blue small"><?= escape(get_setting('library_name', 'University of Chakwal Library')) ?></strong>
                </div>
            </div>

            <div class="d-flex align-items-center gap-3">
                <!-- Role Badge -->
                <span class="badge <?= $role === 'admin' ? 'bg-danger' : ($role === 'librarian' ? 'bg-teal text-white' : 'bg-primary') ?> px-2.5 py-1.5 rounded-pill">
                    <i class="bi <?= $role === 'admin' ? 'bi-shield-lock' : ($role === 'librarian' ? 'bi-journal-bookmark' : 'bi-mortarboard') ?> me-1"></i>
                    <?= $role === 'admin' ? 'System Administrator' : ($role === 'librarian' ? 'Library Staff' : 'Student Member') ?>
                </span>

                <div class="dropdown">
                    <button class="btn btn-light dropdown-toggle d-flex align-items-center gap-2 border" type="button" data-bs-toggle="dropdown">
                        <i class="bi bi-person-circle text-primary"></i>
                        <span class="d-none d-md-inline small fw-medium"><?= escape($user['username']) ?></span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                        <li class="dropdown-header">
                            <strong><?= escape($user['full_name']) ?></strong><br>
                            <small class="text-muted"><?= escape($user['email']) ?></small>
                            <?php if (!empty($user['student_id'])): ?>
                                <br><small class="text-muted">ID: <?= escape($user['student_id']) ?></small>
                            <?php endif; ?>
                        </li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <a class="dropdown-item text-danger d-flex align-items-center gap-2" href="<?= url('logout.php') ?>">
                                <i class="bi bi-box-arrow-right"></i>
                                <span>Sign Out</span>
                            </a>
                        </li>
                    </ul>
                </div>
            </div>
        </header>

        <!-- Main Workspace Area -->
        <main class="app-content">
            <!-- Print Header Banner (Only visible in Print view) -->
            <div class="print-header">
                <h2>The University of Chakwal</h2>
                <p class="mb-1">Department of Computer Science &amp; Information Technology &bull; Library Management System</p>
                <h4 class="text-primary mt-2"><?= escape($pageTitle) ?></h4>
                <small class="text-muted">Generated on <?= date('d M Y, h:i A') ?></small>
            </div>

            <!-- Flash Alert Toast Message -->
            <?php if ($flash): ?>
                <div class="alert alert-<?= escape($flash['type']) ?> alert-dismissible fade show shadow-sm mb-4" role="alert">
                    <div class="d-flex align-items-center gap-2">
                        <i class="bi <?= $flash['type'] === 'success' ? 'bi-check-circle-fill' : ($flash['type'] === 'danger' ? 'bi-exclamation-octagon-fill' : 'bi-info-circle-fill') ?> fs-5"></i>
                        <div><?= escape($flash['message']) ?></div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>
