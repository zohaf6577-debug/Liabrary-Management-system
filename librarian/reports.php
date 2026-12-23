<?php
/**
 * Library Circulation & Statistical Reports
 * Library Management System - University of Chakwal
 * Requirement: FR-16
 */

$pageTitle = 'Library Reports & Analytics';
$activeNav = 'reports';

require_once __DIR__ . '/../includes/header.php';
require_role(['admin', 'librarian']);

$pdo = getDBConnection();

$tab = $_GET['tab'] ?? 'transactions';
$startDate = $_GET['start_date'] ?? date('Y-m-01');
$endDate = $_GET['end_date'] ?? date('Y-m-d');

// 1. Transaction Report
$transSql = "
    SELECT i.*, b.title AS book_title, b.isbn, m.full_name AS member_name, m.student_id, u.username AS issued_by_name
    FROM issues i
    JOIN books b ON i.book_id = b.book_id
    JOIN members m ON i.member_id = m.member_id
    JOIN users u ON i.issued_by = u.user_id
    WHERE i.issue_date BETWEEN ? AND ?
    ORDER BY i.issue_date DESC
";
$transStmt = $pdo->prepare($transSql);
$transStmt->execute([$startDate, $endDate]);
$transactions = $transStmt->fetchAll();

// 2. Books Summary Report
$booksSummaryStmt = $pdo->query("
    SELECT 
        category,
        COUNT(*) AS total_titles,
        SUM(copies) AS total_copies,
        SUM(CASE WHEN status = 'Available' THEN 1 ELSE 0 END) AS available_count,
        SUM(CASE WHEN status = 'Issued' THEN 1 ELSE 0 END) AS issued_count,
        SUM(CASE WHEN status = 'Reserved' THEN 1 ELSE 0 END) AS reserved_count
    FROM books
    GROUP BY category
    ORDER BY total_titles DESC
");
$booksSummary = $booksSummaryStmt->fetchAll();

// 3. Fines Summary Report
$finesSql = "
    SELECT f.*, b.title AS book_title, m.full_name AS member_name, m.student_id
    FROM fines f
    JOIN issues i ON f.issue_id = i.issue_id
    JOIN books b ON i.book_id = b.book_id
    JOIN members m ON f.member_id = m.member_id
    ORDER BY f.created_at DESC
";
$finesStmt = $pdo->query($finesSql);
$allFines = $finesStmt->fetchAll();

// Overall KPI Totals
$totalIssuesAll = (int)$pdo->query("SELECT COUNT(*) FROM issues")->fetchColumn();
$totalFinesSum = (float)$pdo->query("SELECT COALESCE(SUM(amount), 0) FROM fines")->fetchColumn();
$totalPaidSum = (float)$pdo->query("SELECT COALESCE(SUM(amount), 0) FROM fines WHERE status = 'Paid'")->fetchColumn();
$totalUnpaidSum = (float)$pdo->query("SELECT COALESCE(SUM(amount), 0) FROM fines WHERE status = 'Unpaid'")->fetchColumn();
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4 no-print">
    <div>
        <h3 class="mb-1">Library Reports &amp; Statements</h3>
        <p class="text-muted small mb-0">Auditing and statistical summaries for books, student circulation, and fine receipts</p>
    </div>
    <div class="d-flex gap-2">
        <button type="button" class="btn btn-outline-secondary" onclick="window.print()">
            <i class="bi bi-printer me-1"></i> Print Report
        </button>
    </div>
</div>

<!-- Report Navigation Tabs -->
<ul class="nav nav-pills mb-4 no-print">
    <li class="nav-item">
        <a class="nav-link <?= $tab === 'transactions' ? 'active' : '' ?>" href="<?= url('librarian/reports.php?tab=transactions') ?>">
            <i class="bi bi-arrow-left-right me-1"></i> Circulation Transactions
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?= $tab === 'books' ? 'active' : '' ?>" href="<?= url('librarian/reports.php?tab=books') ?>">
            <i class="bi bi-book me-1"></i> Book Catalog Breakdown
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?= $tab === 'fines' ? 'active' : '' ?>" href="<?= url('librarian/reports.php?tab=fines') ?>">
            <i class="bi bi-cash-stack me-1"></i> Fines &amp; Penalties Audit
        </a>
    </li>
</ul>

<?php if ($tab === 'transactions'): ?>
    <!-- Date Filter Bar -->
    <div class="card mb-4 no-print">
        <div class="card-body">
            <form method="GET" action="<?= url('librarian/reports.php') ?>" class="row g-2 align-items-center">
                <input type="hidden" name="tab" value="transactions">
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Start Issue Date</label>
                    <input type="date" name="start_date" class="form-control" value="<?= escape($startDate) ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">End Issue Date</label>
                    <input type="date" name="end_date" class="form-control" value="<?= escape($endDate) ?>">
                </div>
                <div class="col-md-4 d-flex align-items-end">
                    <button type="submit" class="btn btn-teal w-100">
                        <i class="bi bi-funnel me-1"></i> Filter Transactions
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Transactions Table -->
    <div class="card shadow-sm">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span class="fw-bold">Circulation Records (<?= count($transactions) ?> loans between <?= format_date($startDate) ?> and <?= format_date($endDate) ?>)</span>
            <input type="text" class="form-control form-control-sm w-auto no-print" placeholder="Search..." data-table-search="reportTransTable">
        </div>
        <div class="table-responsive">
            <table class="table table-custom align-middle" id="reportTransTable">
                <thead>
                    <tr>
                        <th>Trans #</th>
                        <th>Book Title</th>
                        <th>Member Name</th>
                        <th>Student ID</th>
                        <th>Issue Date</th>
                        <th>Due Date</th>
                        <th>Return Date</th>
                        <th class="text-center">Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($transactions)): ?>
                        <tr><td colspan="8" class="text-center py-4 text-muted">No transactions found in this date range.</td></tr>
                    <?php else: ?>
                        <?php foreach ($transactions as $t): ?>
                            <tr>
                                <td class="fw-bold text-muted">#<?= $t['issue_id'] ?></td>
                                <td class="fw-semibold text-dark"><?= escape($t['book_title']) ?></td>
                                <td><?= escape($t['member_name']) ?></td>
                                <td><code><?= escape($t['student_id']) ?></code></td>
                                <td><?= format_date($t['issue_date']) ?></td>
                                <td><?= format_date($t['due_date']) ?></td>
                                <td><?= $t['return_date'] ? format_date($t['return_date']) : '<span class="text-muted">—</span>' ?></td>
                                <td class="text-center"><?= badge_status($t['status']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

<?php elseif ($tab === 'books'): ?>
    <!-- Books Summary Report -->
    <div class="card shadow-sm">
        <div class="card-header">
            <span class="fw-bold">Book Inventory &amp; Category Distribution</span>
        </div>
        <div class="table-responsive">
            <table class="table table-custom align-middle">
                <thead>
                    <tr>
                        <th>Category</th>
                        <th class="text-center">Unique Titles</th>
                        <th class="text-center">Total Volume (Copies)</th>
                        <th class="text-center">Available</th>
                        <th class="text-center">Issued</th>
                        <th class="text-center">Reserved</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($booksSummary as $cat): ?>
                        <tr>
                            <td class="fw-bold text-dark"><?= escape($cat['category']) ?></td>
                            <td class="text-center"><?= $cat['total_titles'] ?></td>
                            <td class="text-center fw-semibold"><?= $cat['total_copies'] ?></td>
                            <td class="text-center"><span class="badge bg-success-subtle text-success border border-success-subtle"><?= $cat['available_count'] ?></span></td>
                            <td class="text-center"><span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle"><?= $cat['issued_count'] ?></span></td>
                            <td class="text-center"><span class="badge bg-info-subtle text-info-emphasis border border-info-subtle"><?= $cat['reserved_count'] ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

<?php elseif ($tab === 'fines'): ?>
    <!-- Fines Revenue Stats -->
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card p-3 bg-light border-0">
                <div class="text-muted small fw-bold text-uppercase">Total Incurred Penalties</div>
                <h4 class="fw-bold text-primary-blue mb-0"><?= format_currency($totalFinesSum) ?></h4>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card p-3 bg-success-subtle border-0">
                <div class="text-success small fw-bold text-uppercase">Total Settled / Paid</div>
                <h4 class="fw-bold text-success mb-0"><?= format_currency($totalPaidSum) ?></h4>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card p-3 bg-danger-subtle border-0">
                <div class="text-danger small fw-bold text-uppercase">Outstanding / Unpaid</div>
                <h4 class="fw-bold text-danger mb-0"><?= format_currency($totalUnpaidSum) ?></h4>
            </div>
        </div>
    </div>

    <!-- Fines Audit Table -->
    <div class="card shadow-sm">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span class="fw-bold">All Fines Ledger (<?= count($allFines) ?> records)</span>
            <input type="text" class="form-control form-control-sm w-auto no-print" placeholder="Search..." data-table-search="allFinesTable">
        </div>
        <div class="table-responsive">
            <table class="table table-custom align-middle" id="allFinesTable">
                <thead>
                    <tr>
                        <th>Fine #</th>
                        <th>Member Name</th>
                        <th>Student ID</th>
                        <th>Book Title</th>
                        <th>Overdue Days</th>
                        <th>Amount</th>
                        <th class="text-center">Status</th>
                        <th>Date Incurred</th>
                        <th>Date Paid</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($allFines)): ?>
                        <tr><td colspan="9" class="text-center py-4 text-muted">No fine records found.</td></tr>
                    <?php else: ?>
                        <?php foreach ($allFines as $f): ?>
                            <tr>
                                <td class="fw-bold text-muted">#<?= $f['fine_id'] ?></td>
                                <td class="fw-semibold text-dark"><?= escape($f['member_name']) ?></td>
                                <td><code><?= escape($f['student_id']) ?></code></td>
                                <td class="small"><?= escape($f['book_title']) ?></td>
                                <td><?= $f['overdue_days'] ?> days</td>
                                <td class="fw-bold <?= $f['status'] === 'Paid' ? 'text-success' : 'text-danger' ?>"><?= format_currency($f['amount']) ?></td>
                                <td class="text-center"><?= badge_status($f['status']) ?></td>
                                <td><small><?= format_date($f['created_at']) ?></small></td>
                                <td><small><?= $f['paid_at'] ? format_date($f['paid_at']) : '—' ?></small></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
