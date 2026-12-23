<?php
/**
 * Librarian Operations Dashboard
 * Library Management System - University of Chakwal
 * Requirement: FR-02
 */

$pageTitle = 'Librarian Dashboard';
$activeNav = 'dashboard';

require_once __DIR__ . '/../includes/header.php';
require_role(['admin', 'librarian']);

$pdo = getDBConnection();

// Fetch statistics
$totalBooks = (int)$pdo->query("SELECT COUNT(*) FROM books")->fetchColumn();
$issuedBooks = (int)$pdo->query("SELECT COUNT(*) FROM issues WHERE status = 'Issued'")->fetchColumn();
$overdueBooks = (int)$pdo->query("SELECT COUNT(*) FROM issues WHERE status = 'Overdue'")->fetchColumn();
$unpaidFinesTotal = (float)$pdo->query("SELECT COALESCE(SUM(amount), 0) FROM fines WHERE status = 'Unpaid'")->fetchColumn();
$pendingReservations = (int)$pdo->query("SELECT COUNT(*) FROM reservations WHERE status = 'Pending'")->fetchColumn();
$totalMembers = (int)$pdo->query("SELECT COUNT(*) FROM members WHERE status = 'Active'")->fetchColumn();

// Fetch recent issues/returns
$recentLoansStmt = $pdo->query("
    SELECT i.*, b.title AS book_title, m.full_name AS member_name, m.student_id
    FROM issues i
    JOIN books b ON i.book_id = b.book_id
    JOIN members m ON i.member_id = m.member_id
    ORDER BY i.issue_id DESC
    LIMIT 6
");
$recentLoans = $recentLoansStmt->fetchAll();

// Fetch urgent overdue loans
$urgentOverdueStmt = $pdo->query("
    SELECT i.*, b.title AS book_title, m.full_name AS member_name, m.student_id, m.contact
    FROM issues i
    JOIN books b ON i.book_id = b.book_id
    JOIN members m ON i.member_id = m.member_id
    WHERE i.status = 'Overdue'
    ORDER BY i.due_date ASC
    LIMIT 5
");
$urgentOverdue = $urgentOverdueStmt->fetchAll();
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h3 class="mb-1">Circulation Operations Desk</h3>
        <p class="text-muted small mb-0">Overview of library circulation, active book loans, and student requests</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="<?= url('librarian/issue.php') ?>" class="btn btn-primary">
            <i class="bi bi-journal-arrow-up me-1"></i> Issue Book
        </a>
        <a href="<?= url('librarian/return.php') ?>" class="btn btn-teal">
            <i class="bi bi-journal-arrow-down me-1"></i> Return Book
        </a>
    </div>
</div>

<!-- Stat KPI Cards -->
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div>
                <div class="stat-label">Total Books</div>
                <div class="stat-value"><?= number_format($totalBooks) ?></div>
                <small class="text-muted">In library catalog</small>
            </div>
            <div class="stat-icon bg-primary-soft text-primary-blue">
                <i class="bi bi-book-fill"></i>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div>
                <div class="stat-label">Active Loans</div>
                <div class="stat-value text-primary"><?= number_format($issuedBooks) ?></div>
                <small class="text-muted">Currently checked out</small>
            </div>
            <div class="stat-icon bg-info-subtle text-primary">
                <i class="bi bi-journal-bookmark-fill"></i>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div>
                <div class="stat-label">Overdue Books</div>
                <div class="stat-value text-danger"><?= number_format($overdueBooks) ?></div>
                <small class="text-muted">Past return due date</small>
            </div>
            <div class="stat-icon bg-danger-subtle text-danger">
                <i class="bi bi-exclamation-triangle-fill"></i>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div>
                <div class="stat-label">Unpaid Fines</div>
                <div class="stat-value text-danger"><?= format_currency($unpaidFinesTotal) ?></div>
                <small class="text-muted">Pending student dues</small>
            </div>
            <div class="stat-icon bg-warning-subtle text-warning-emphasis">
                <i class="bi bi-cash-stack"></i>
            </div>
        </div>
    </div>
</div>

<!-- Quick Action Shortcuts -->
<div class="card mb-4 bg-light border-0">
    <div class="card-body p-3">
        <div class="row g-2 align-items-center">
            <div class="col-md-3">
                <span class="fw-bold small text-uppercase text-muted"><i class="bi bi-lightning-charge-fill text-warning me-1"></i> Quick Actions:</span>
            </div>
            <div class="col-md-9 d-flex flex-wrap gap-2 justify-content-md-end">
                <a href="<?= url('librarian/issue.php') ?>" class="btn btn-sm btn-outline-primary bg-white">
                    <i class="bi bi-journal-arrow-up me-1"></i> Issue Book
                </a>
                <a href="<?= url('librarian/return.php') ?>" class="btn btn-sm btn-outline-teal bg-white">
                    <i class="bi bi-journal-arrow-down me-1"></i> Return Book
                </a>
                <a href="<?= url('librarian/books.php') ?>" class="btn btn-sm btn-outline-secondary bg-white">
                    <i class="bi bi-plus-circle me-1"></i> Add / Search Books
                </a>
                <a href="<?= url('librarian/members.php') ?>" class="btn btn-sm btn-outline-secondary bg-white">
                    <i class="bi bi-person-plus me-1"></i> Register Student
                </a>
                <a href="<?= url('librarian/fines.php') ?>" class="btn btn-sm btn-outline-danger bg-white">
                    <i class="bi bi-wallet2 me-1"></i> Collect Fines
                </a>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- Recent Transactions Table -->
    <div class="col-lg-7">
        <div class="card shadow-sm h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span class="fw-bold"><i class="bi bi-activity text-primary me-1"></i> Recent Circulation Activity</span>
                <a href="<?= url('librarian/reports.php') ?>" class="small text-decoration-none">Full History &rarr;</a>
            </div>
            <div class="table-responsive">
                <table class="table table-custom align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Book</th>
                            <th>Student</th>
                            <th>Due / Return</th>
                            <th class="text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($recentLoans)): ?>
                            <tr>
                                <td colspan="4" class="text-center py-4 text-muted">No circulation records found.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($recentLoans as $loan): ?>
                                <tr>
                                    <td>
                                        <div class="fw-semibold text-dark text-truncate" style="max-width: 220px;"><?= escape($loan['book_title']) ?></div>
                                        <small class="text-muted">ID: #<?= $loan['book_id'] ?></small>
                                    </td>
                                    <td>
                                        <div class="small fw-medium"><?= escape($loan['member_name']) ?></div>
                                        <code class="small"><?= escape($loan['student_id']) ?></code>
                                    </td>
                                    <td>
                                        <div class="small"><?= format_date($loan['due_date']) ?></div>
                                    </td>
                                    <td class="text-center"><?= badge_status($loan['status']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Overdue Action List -->
    <div class="col-lg-5">
        <div class="card shadow-sm h-100 border-danger-subtle">
            <div class="card-header bg-danger-subtle d-flex justify-content-between align-items-center">
                <span class="fw-bold text-danger"><i class="bi bi-bell-fill me-1"></i> Overdue Loans Requiring Attention</span>
                <span class="badge bg-danger"><?= count($urgentOverdue) ?></span>
            </div>
            <div class="card-body p-0">
                <?php if (empty($urgentOverdue)): ?>
                    <div class="text-center py-5 text-muted">
                        <i class="bi bi-check-circle text-success fs-2 d-block mb-2"></i>
                        No overdue books! All loans are on schedule.
                    </div>
                <?php else: ?>
                    <ul class="list-group list-group-flush">
                        <?php foreach ($urgentOverdue as $item): ?>
                            <?php 
                                $daysLate = (int)((strtotime(date('Y-m-d')) - strtotime($item['due_date'])) / 86400);
                            ?>
                            <li class="list-group-item p-3">
                                <div class="d-flex justify-content-between align-items-start mb-1">
                                    <strong class="text-dark small text-truncate" style="max-width: 200px;"><?= escape($item['book_title']) ?></strong>
                                    <span class="badge bg-danger"><?= $daysLate ?>d Late</span>
                                </div>
                                <div class="small text-muted mb-2">
                                    Borrower: <strong><?= escape($item['member_name']) ?></strong> (<code><?= escape($item['student_id']) ?></code>)<br>
                                    Phone: <?= escape($item['contact']) ?>
                                </div>
                                <div class="d-flex gap-2">
                                    <a href="<?= url('librarian/return.php?query=' . urlencode($item['issue_id'])) ?>" class="btn btn-sm btn-outline-danger py-0 px-2 small">
                                        <i class="bi bi-arrow-return-left"></i> Process Return
                                    </a>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
