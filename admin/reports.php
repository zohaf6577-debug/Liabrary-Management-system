<?php
/**
 * Administrator Executive Reports & Audits
 * Library Management System - University of Chakwal
 * Requirement: FR-16
 */

$pageTitle = 'Executive Reports & Audits';
$activeNav = 'reports';

require_once __DIR__ . '/../includes/header.php';
require_role(['admin']);

$pdo = getDBConnection();

$tab = $_GET['tab'] ?? 'overview';

// System Aggregate KPIs
$totalUsers = (int)$pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$totalMembers = (int)$pdo->query("SELECT COUNT(*) FROM members")->fetchColumn();
$totalBooks = (int)$pdo->query("SELECT COUNT(*) FROM books")->fetchColumn();
$totalCopies = (int)$pdo->query("SELECT COALESCE(SUM(copies), 0) FROM books")->fetchColumn();
$totalActiveIssues = (int)$pdo->query("SELECT COUNT(*) FROM issues WHERE status IN ('Issued', 'Overdue')")->fetchColumn();
$totalOverdue = (int)$pdo->query("SELECT COUNT(*) FROM issues WHERE status = 'Overdue'")->fetchColumn();
$totalReturned = (int)$pdo->query("SELECT COUNT(*) FROM issues WHERE status = 'Returned'")->fetchColumn();
$totalFinesSum = (float)$pdo->query("SELECT COALESCE(SUM(amount), 0) FROM fines")->fetchColumn();
$totalFinesPaid = (float)$pdo->query("SELECT COALESCE(SUM(amount), 0) FROM fines WHERE status = 'Paid'")->fetchColumn();
$totalFinesUnpaid = (float)$pdo->query("SELECT COALESCE(SUM(amount), 0) FROM fines WHERE status = 'Unpaid'")->fetchColumn();

// Books Category Breakdown
$catBreakdown = $pdo->query("
    SELECT category, COUNT(*) as titles, SUM(copies) as copies,
           SUM(CASE WHEN status = 'Available' THEN 1 ELSE 0 END) as avail,
           SUM(CASE WHEN status = 'Issued' THEN 1 ELSE 0 END) as issued,
           SUM(CASE WHEN status = 'Reserved' THEN 1 ELSE 0 END) as reserved
    FROM books
    GROUP BY category
    ORDER BY titles DESC
")->fetchAll();

// Recent 20 Transactions
$transactions = $pdo->query("
    SELECT i.*, b.title as book_title, m.full_name as member_name, m.student_id, u.username as issued_by_name
    FROM issues i
    JOIN books b ON i.book_id = b.book_id
    JOIN members m ON i.member_id = m.member_id
    JOIN users u ON i.issued_by = u.user_id
    ORDER BY i.issue_id DESC
    LIMIT 25
")->fetchAll();

// Top Borrowers
$topBorrowers = $pdo->query("
    SELECT m.full_name, m.student_id, COUNT(i.issue_id) as loan_count,
           SUM(CASE WHEN i.status = 'Overdue' THEN 1 ELSE 0 END) as overdue_count
    FROM members m
    JOIN issues i ON m.member_id = i.member_id
    GROUP BY m.member_id, m.full_name, m.student_id
    ORDER BY loan_count DESC
    LIMIT 10
")->fetchAll();
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4 no-print">
    <div>
        <h3 class="mb-1">Executive Reports &amp; Institutional Audits</h3>
        <p class="text-muted small mb-0">University of Chakwal Library &bull; System-wide operational analytics</p>
    </div>
    <div class="d-flex gap-2">
        <button type="button" class="btn btn-outline-secondary" onclick="window.print()">
            <i class="bi bi-printer me-1"></i> Print Audit Report
        </button>
    </div>
</div>

<!-- Tabs -->
<ul class="nav nav-pills mb-4 no-print">
    <li class="nav-item">
        <a class="nav-link <?= $tab === 'overview' ? 'active' : '' ?>" href="<?= url('admin/reports.php?tab=overview') ?>">
            <i class="bi bi-pie-chart me-1"></i> System KPI Overview
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?= $tab === 'transactions' ? 'active' : '' ?>" href="<?= url('admin/reports.php?tab=transactions') ?>">
            <i class="bi bi-journal-text me-1"></i> Circulation Audit
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?= $tab === 'borrowers' ? 'active' : '' ?>" href="<?= url('admin/reports.php?tab=borrowers') ?>">
            <i class="bi bi-award me-1"></i> Top Borrowers
        </a>
    </li>
</ul>

<?php if ($tab === 'overview'): ?>
    <!-- KPI Grid -->
    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-3">
            <div class="stat-card">
                <div>
                    <div class="stat-label">Catalog Titles / Volume</div>
                    <div class="stat-value text-primary-blue"><?= $totalBooks ?> <span class="fs-6 text-muted font-normal">(<?= $totalCopies ?> copies)</span></div>
                    <small class="text-muted">Total bibliographic items</small>
                </div>
                <div class="stat-icon bg-primary-soft text-primary-blue"><i class="bi bi-book-fill"></i></div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="stat-card">
                <div>
                    <div class="stat-label">Registered Members</div>
                    <div class="stat-value text-teal"><?= $totalMembers ?></div>
                    <small class="text-muted">Students with library cards</small>
                </div>
                <div class="stat-icon bg-teal-soft text-teal"><i class="bi bi-person-vcard-fill"></i></div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="stat-card">
                <div>
                    <div class="stat-label">Active Circulations</div>
                    <div class="stat-value text-primary"><?= $totalActiveIssues ?></div>
                    <small class="text-muted"><?= $totalOverdue ?> currently overdue</small>
                </div>
                <div class="stat-icon bg-info-subtle text-primary"><i class="bi bi-journal-arrow-up"></i></div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="stat-card">
                <div>
                    <div class="stat-label">Penalties Collected</div>
                    <div class="stat-value text-success"><?= format_currency($totalFinesPaid) ?></div>
                    <small class="text-danger"><?= format_currency($totalFinesUnpaid) ?> outstanding</small>
                </div>
                <div class="stat-icon bg-success-subtle text-success"><i class="bi bi-cash-stack"></i></div>
            </div>
        </div>
    </div>

    <!-- Category Breakdown Table -->
    <div class="card shadow-sm mb-4">
        <div class="card-header">
            <span class="fw-bold"><i class="bi bi-table me-1"></i> Departmental Inventory Distribution</span>
        </div>
        <div class="table-responsive">
            <table class="table table-custom align-middle">
                <thead>
                    <tr>
                        <th>Departmental Discipline / Category</th>
                        <th class="text-center">Unique Titles</th>
                        <th class="text-center">Physical Copies</th>
                        <th class="text-center">Available</th>
                        <th class="text-center">Issued</th>
                        <th class="text-center">Reserved</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($catBreakdown as $row): ?>
                        <tr>
                            <td class="fw-bold"><?= escape($row['category']) ?></td>
                            <td class="text-center"><?= $row['titles'] ?></td>
                            <td class="text-center"><?= $row['copies'] ?></td>
                            <td class="text-center"><span class="badge bg-success-subtle text-success border"><?= $row['avail'] ?></span></td>
                            <td class="text-center"><span class="badge bg-warning-subtle text-warning-emphasis border"><?= $row['issued'] ?></span></td>
                            <td class="text-center"><span class="badge bg-info-subtle text-info-emphasis border"><?= $row['reserved'] ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

<?php elseif ($tab === 'transactions'): ?>
    <!-- Transactions Audit -->
    <div class="card shadow-sm">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span class="fw-bold"><i class="bi bi-clock-history me-1"></i> Complete Circulation Ledger</span>
            <input type="text" class="form-control form-control-sm w-auto no-print" placeholder="Search audit..." data-table-search="adminTransAudit">
        </div>
        <div class="table-responsive">
            <table class="table table-custom align-middle" id="adminTransAudit">
                <thead>
                    <tr>
                        <th>Trans #</th>
                        <th>Book Title</th>
                        <th>Borrower</th>
                        <th>Staff Operator</th>
                        <th>Issue Date</th>
                        <th>Due Date</th>
                        <th>Return Date</th>
                        <th class="text-center">Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($transactions as $t): ?>
                        <tr>
                            <td class="fw-bold text-muted">#<?= $t['issue_id'] ?></td>
                            <td class="fw-semibold text-dark"><?= escape($t['book_title']) ?></td>
                            <td><?= escape($t['member_name']) ?> <code class="small"><?= escape($t['student_id']) ?></code></td>
                            <td><span class="badge bg-light text-dark border">@<?= escape($t['issued_by_name']) ?></span></td>
                            <td><?= format_date($t['issue_date']) ?></td>
                            <td><?= format_date($t['due_date']) ?></td>
                            <td><?= $t['return_date'] ? format_date($t['return_date']) : '<span class="text-muted">—</span>' ?></td>
                            <td class="text-center"><?= badge_status($t['status']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

<?php elseif ($tab === 'borrowers'): ?>
    <!-- Top Borrowers -->
    <div class="card shadow-sm">
        <div class="card-header">
            <span class="fw-bold"><i class="bi bi-award-fill text-warning me-1"></i> Most Active Student Readers</span>
        </div>
        <div class="table-responsive">
            <table class="table table-custom align-middle">
                <thead>
                    <tr>
                        <th>Student Name</th>
                        <th>University ID</th>
                        <th class="text-center">Total Books Borrowed</th>
                        <th class="text-center">Overdue Incidents</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($topBorrowers as $tb): ?>
                        <tr>
                            <td class="fw-bold text-dark"><?= escape($tb['full_name']) ?></td>
                            <td><code><?= escape($tb['student_id']) ?></code></td>
                            <td class="text-center"><span class="badge bg-primary px-3 py-1.5"><?= $tb['loan_count'] ?> loans</span></td>
                            <td class="text-center">
                                <?php if ($tb['overdue_count'] > 0): ?>
                                    <span class="badge bg-danger"><?= $tb['overdue_count'] ?></span>
                                <?php else: ?>
                                    <span class="text-success small"><i class="bi bi-check2"></i> 0 Overdue</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
