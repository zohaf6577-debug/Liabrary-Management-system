<?php
/**
 * Student / Member Dashboard
 * Library Management System - University of Chakwal
 * Requirements: FR-02, FR-06, FR-13, FR-14
 */

$pageTitle = 'Student Portal';
$activeNav = 'dashboard';

require_once __DIR__ . '/../includes/header.php';
require_role(['member']);

$pdo = getDBConnection();
$currentUser = current_user();
$memberId = (int)($currentUser['member_id'] ?? 0);

// If member profile is missing (edge case), look it up
if ($memberId <= 0) {
    $stmt = $pdo->prepare("SELECT member_id, student_id FROM members WHERE user_id = ?");
    $stmt->execute([$currentUser['user_id']]);
    $mem = $stmt->fetch();
    if ($mem) {
        $memberId = (int)$mem['member_id'];
        $_SESSION['member_id'] = $memberId;
        $_SESSION['student_id'] = $mem['student_id'];
    }
}

// Student KPI Statistics
$activeLoansCount = (int)$pdo->query("SELECT COUNT(*) FROM issues WHERE member_id = $memberId AND status IN ('Issued', 'Overdue')")->fetchColumn();
$activeReservationsCount = (int)$pdo->query("SELECT COUNT(*) FROM reservations WHERE member_id = $memberId AND status IN ('Pending', 'Available')")->fetchColumn();
$unpaidFinesSum = (float)$pdo->query("SELECT COALESCE(SUM(amount), 0) FROM fines WHERE member_id = $memberId AND status = 'Unpaid'")->fetchColumn();
$totalHistoryCount = (int)$pdo->query("SELECT COUNT(*) FROM issues WHERE member_id = $memberId")->fetchColumn();

// Fetch currently borrowed books
$currentLoansStmt = $pdo->prepare("
    SELECT i.*, b.title, b.author, b.category, b.isbn
    FROM issues i
    JOIN books b ON i.book_id = b.book_id
    WHERE i.member_id = ? AND i.status IN ('Issued', 'Overdue')
    ORDER BY i.due_date ASC
");
$currentLoansStmt->execute([$memberId]);
$currentLoans = $currentLoansStmt->fetchAll();

// Fetch active reservations
$myResStmt = $pdo->prepare("
    SELECT r.*, b.title, b.author, b.category
    FROM reservations r
    JOIN books b ON r.book_id = b.book_id
    WHERE r.member_id = ? AND r.status IN ('Pending', 'Available')
    ORDER BY r.reserved_at DESC
");
$myResStmt->execute([$memberId]);
$activeReservations = $myResStmt->fetchAll();
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h3 class="mb-1">Student Library Portal</h3>
        <p class="text-muted small mb-0">Welcome, <strong><?= escape($currentUser['full_name']) ?></strong> (<code><?= escape($_SESSION['student_id'] ?? '') ?></code>)</p>
    </div>
    <div>
        <a href="<?= url('member/search.php') ?>" class="btn btn-teal">
            <i class="bi bi-search me-1"></i> Browse &amp; Reserve Books
        </a>
    </div>
</div>

<!-- KPI Summary Cards -->
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div>
                <div class="stat-label">Currently Borrowed</div>
                <div class="stat-value text-primary"><?= $activeLoansCount ?></div>
                <small class="text-muted">Books in possession</small>
            </div>
            <div class="stat-icon bg-primary-soft text-primary-blue">
                <i class="bi bi-book-half"></i>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div>
                <div class="stat-label">My Reservations</div>
                <div class="stat-value text-teal"><?= $activeReservationsCount ?></div>
                <small class="text-muted">Active waitlist holds</small>
            </div>
            <div class="stat-icon bg-teal-soft text-teal">
                <i class="bi bi-bookmark-star-fill"></i>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div>
                <div class="stat-label">Outstanding Fines</div>
                <div class="stat-value <?= $unpaidFinesSum > 0 ? 'text-danger' : 'text-success' ?>">
                    <?= format_currency($unpaidFinesSum) ?>
                </div>
                <small class="text-muted"><?= $unpaidFinesSum > 0 ? 'Dues to pay at desk' : 'No pending penalties' ?></small>
            </div>
            <div class="stat-icon <?= $unpaidFinesSum > 0 ? 'bg-danger-subtle text-danger' : 'bg-success-subtle text-success' ?>">
                <i class="bi bi-wallet2"></i>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div>
                <div class="stat-label">Total Circulations</div>
                <div class="stat-value text-dark"><?= $totalHistoryCount ?></div>
                <small class="text-muted">Lifetime borrowed books</small>
            </div>
            <div class="stat-icon bg-light text-secondary">
                <i class="bi bi-clock-history"></i>
            </div>
        </div>
    </div>
</div>

<!-- Alert for Unpaid Fines or Ready Reservations -->
<?php if ($unpaidFinesSum > 0): ?>
    <div class="alert alert-warning shadow-sm d-flex align-items-center justify-content-between mb-4">
        <div class="d-flex align-items-center gap-2">
            <i class="bi bi-exclamation-triangle-fill fs-5 text-warning-emphasis"></i>
            <div>
                <strong>Outstanding Fine Notice:</strong> You have an unpaid overdue fine of <strong><?= format_currency($unpaidFinesSum) ?></strong>. Please visit the library circulation desk to settle your dues.
            </div>
        </div>
        <a href="<?= url('member/fines.php') ?>" class="btn btn-sm btn-outline-dark">View Details</a>
    </div>
<?php endif; ?>

<div class="row g-4">
    <!-- Active Loans -->
    <div class="col-lg-7">
        <div class="card shadow-sm h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span class="fw-bold"><i class="bi bi-journal-check text-primary me-1"></i> Books Currently Borrowed</span>
                <a href="<?= url('member/history.php') ?>" class="small text-decoration-none">Past History &rarr;</a>
            </div>
            <div class="table-responsive">
                <table class="table table-custom align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Book Title</th>
                            <th>Category</th>
                            <th>Due Date</th>
                            <th class="text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($currentLoans)): ?>
                            <tr>
                                <td colspan="4" class="text-center py-4 text-muted">
                                    <i class="bi bi-emoji-smile fs-2 d-block mb-2 text-primary"></i>
                                    You do not have any borrowed books at the moment.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($currentLoans as $cl): ?>
                                <?php 
                                    $today = date('Y-m-d');
                                    $isOverdue = ($cl['due_date'] < $today);
                                ?>
                                <tr class="<?= $isOverdue ? 'table-danger' : '' ?>">
                                    <td>
                                        <div class="fw-semibold text-dark"><?= escape($cl['title']) ?></div>
                                        <div class="text-muted small">By <?= escape($cl['author']) ?></div>
                                    </td>
                                    <td><span class="badge bg-light text-dark border"><?= escape($cl['category']) ?></span></td>
                                    <td>
                                        <div class="fw-medium"><?= format_date($cl['due_date']) ?></div>
                                        <?php if ($isOverdue): ?>
                                            <small class="text-danger fw-bold"><i class="bi bi-exclamation-circle me-1"></i>Overdue!</small>
                                        <?php else: ?>
                                            <small class="text-success"><i class="bi bi-clock me-1"></i>On time</small>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center"><?= badge_status($cl['status']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Active Reservations -->
    <div class="col-lg-5">
        <div class="card shadow-sm h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span class="fw-bold"><i class="bi bi-bookmark-star text-teal me-1"></i> My Reservation Queue</span>
                <a href="<?= url('member/reservations.php') ?>" class="small text-decoration-none">Manage &rarr;</a>
            </div>
            <div class="card-body p-0">
                <?php if (empty($activeReservations)): ?>
                    <div class="text-center py-5 text-muted">
                        <i class="bi bi-bookmark-plus fs-2 d-block mb-2 text-muted"></i>
                        No active book reservations.<br>
                        <a href="<?= url('member/search.php') ?>" class="btn btn-sm btn-outline-teal mt-2">Search Catalog</a>
                    </div>
                <?php else: ?>
                    <ul class="list-group list-group-flush">
                        <?php foreach ($activeReservations as $res): ?>
                            <li class="list-group-item p-3">
                                <div class="d-flex justify-content-between align-items-start mb-1">
                                    <strong class="text-dark small text-truncate" style="max-width: 220px;"><?= escape($res['title']) ?></strong>
                                    <?= badge_status($res['status']) ?>
                                </div>
                                <div class="small text-muted mb-2">
                                    By <?= escape($res['author']) ?> &bull; Reserved on <?= format_date($res['reserved_at']) ?>
                                </div>
                                <?php if ($res['status'] === 'Available'): ?>
                                    <div class="p-2 rounded bg-success-subtle text-success small fw-semibold">
                                        <i class="bi bi-bell-fill me-1"></i> Ready for Pickup at the Library Desk!
                                    </div>
                                <?php else: ?>
                                    <div class="text-muted small">
                                        <i class="bi bi-hourglass-split me-1"></i> Waiting for borrower return.
                                    </div>
                                <?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
