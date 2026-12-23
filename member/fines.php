<?php
/**
 * Student Fines Ledger & Payment History
 * Library Management System - University of Chakwal
 * Requirement: FR-14
 */

$pageTitle = 'My Fines & Penalties';
$activeNav = 'fines';

require_once __DIR__ . '/../includes/header.php';
require_role(['member']);

$pdo = getDBConnection();
$currentUser = current_user();
$memberId = (int)($currentUser['member_id'] ?? 0);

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

// Fetch member fines
$stmt = $pdo->prepare("
    SELECT f.*, i.issue_date, i.due_date, i.return_date,
           b.book_id, b.title AS book_title, b.author
    FROM fines f
    JOIN issues i ON f.issue_id = i.issue_id
    JOIN books b ON i.book_id = b.book_id
    WHERE f.member_id = ?
    ORDER BY f.status ASC, f.created_at DESC
");
$stmt->execute([$memberId]);
$fines = $stmt->fetchAll();

// KPI Calculations
$unpaidTotal = 0.0;
$paidTotal = 0.0;

foreach ($fines as $f) {
    if ($f['status'] === 'Unpaid') {
        $unpaidTotal += (float)$f['amount'];
    } else {
        $paidTotal += (float)$f['amount'];
    }
}
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h3 class="mb-1">My Fines &amp; Late Penalties</h3>
        <p class="text-muted small mb-0">Review overdue book penalty notices and confirmed settlement receipts</p>
    </div>
    <div class="d-flex gap-2">
        <button type="button" class="btn btn-outline-secondary" onclick="window.print()">
            <i class="bi bi-printer me-1"></i> Print Statement
        </button>
    </div>
</div>

<!-- KPI Cards -->
<div class="row g-3 mb-4">
    <div class="col-md-6">
        <div class="stat-card">
            <div>
                <div class="stat-label">Outstanding Unpaid Dues</div>
                <div class="stat-value text-danger"><?= format_currency($unpaidTotal) ?></div>
                <small class="text-muted">Payable at Library Circulation Counter</small>
            </div>
            <div class="stat-icon bg-danger-subtle text-danger">
                <i class="bi bi-exclamation-circle-fill"></i>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="stat-card">
            <div>
                <div class="stat-label">Total Settled / Paid Fines</div>
                <div class="stat-value text-success"><?= format_currency($paidTotal) ?></div>
                <small class="text-muted">Cleared fine receipts</small>
            </div>
            <div class="stat-icon bg-success-subtle text-success">
                <i class="bi bi-check2-circle"></i>
            </div>
        </div>
    </div>
</div>

<?php if ($unpaidTotal > 0): ?>
    <div class="alert alert-warning shadow-sm mb-4">
        <div class="d-flex align-items-start gap-2">
            <i class="bi bi-info-circle-fill fs-5 mt-0.5"></i>
            <div>
                <h6 class="alert-heading fw-bold mb-1">Fine Settlement Policy</h6>
                <p class="small mb-0">Under University of Chakwal Library regulations, overdue fines are payable at the librarian circulation counter. Please bring your Student Card (<code><?= escape($_SESSION['student_id'] ?? '') ?></code>) to clear your outstanding dues.</p>
            </div>
        </div>
    </div>
<?php endif; ?>

<!-- Fines Table -->
<div class="card shadow-sm">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span class="fw-bold">Fine Statement Ledger (<?= count($fines) ?> records)</span>
        <input type="text" class="form-control form-control-sm w-auto no-print" placeholder="Filter..." data-table-search="studentFinesTable">
    </div>
    <div class="table-responsive">
        <table class="table table-custom align-middle" id="studentFinesTable">
            <thead>
                <tr>
                    <th style="width: 70px;">ID</th>
                    <th>Book Details</th>
                    <th>Due Date</th>
                    <th>Return Date</th>
                    <th>Overdue Days</th>
                    <th>Fine Amount</th>
                    <th class="text-center">Status</th>
                    <th>Payment Date</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($fines)): ?>
                    <tr>
                        <td colspan="8" class="text-center py-5 text-muted">
                            <i class="bi bi-shield-check fs-2 d-block mb-2 text-success"></i>
                            <strong>No fines recorded on your account!</strong><br>
                            <span class="small">You have maintained an exemplary borrowing record with no overdue penalties.</span>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($fines as $fine): ?>
                        <tr>
                            <td class="fw-bold text-muted">#<?= $fine['fine_id'] ?></td>
                            <td>
                                <div class="fw-semibold text-dark"><?= escape($fine['book_title']) ?></div>
                                <div class="small text-muted">By <?= escape($fine['author']) ?></div>
                            </td>
                            <td><?= format_date($fine['due_date']) ?></td>
                            <td><?= $fine['return_date'] ? format_date($fine['return_date']) : '<span class="text-danger fw-medium">Not Returned Yet</span>' ?></td>
                            <td>
                                <span class="badge bg-light text-danger border border-danger-subtle">
                                    <?= (int)$fine['overdue_days'] ?> days
                                </span>
                            </td>
                            <td>
                                <strong class="fs-6 <?= $fine['status'] === 'Unpaid' ? 'text-danger' : 'text-success' ?>">
                                    <?= format_currency($fine['amount']) ?>
                                </strong>
                            </td>
                            <td class="text-center"><?= badge_status($fine['status']) ?></td>
                            <td>
                                <?php if (!empty($fine['paid_at'])): ?>
                                    <small class="text-success"><i class="bi bi-check2"></i> <?= format_date($fine['paid_at'], true) ?></small>
                                <?php else: ?>
                                    <small class="text-danger">Unpaid Dues</small>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
