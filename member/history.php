<?php
/**
 * Student Borrowing History
 * Library Management System - University of Chakwal
 * Requirement: FR-13
 */

$pageTitle = 'My Borrowing History';
$activeNav = 'history';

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

$statusFilter = trim($_GET['status'] ?? '');

$sql = "
    SELECT i.*, b.book_id, b.title AS book_title, b.author, b.category, b.isbn,
           f.fine_id, f.amount AS fine_amount, f.status AS fine_status
    FROM issues i
    JOIN books b ON i.book_id = b.book_id
    LEFT JOIN fines f ON i.issue_id = f.issue_id
    WHERE i.member_id = ?
";
$params = [$memberId];

if ($statusFilter === 'active') {
    $sql .= " AND i.status IN ('Issued', 'Overdue')";
} elseif ($statusFilter === 'returned') {
    $sql .= " AND i.status = 'Returned'";
}

$sql .= " ORDER BY i.issue_date DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$history = $stmt->fetchAll();
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h3 class="mb-1">My Borrowing History</h3>
        <p class="text-muted small mb-0">Complete historical timeline of books issued, returns, and circulation records</p>
    </div>
    <div class="d-flex gap-2">
        <button type="button" class="btn btn-outline-secondary" onclick="window.print()">
            <i class="bi bi-printer me-1"></i> Print Statement
        </button>
    </div>
</div>

<!-- Filter Pills -->
<div class="d-flex gap-2 mb-4 no-print">
    <a href="<?= url('member/history.php') ?>" class="btn btn-sm <?= empty($statusFilter) ? 'btn-primary' : 'btn-outline-secondary' ?>">
        All Loans (<?= count($history) ?>)
    </a>
    <a href="<?= url('member/history.php?status=active') ?>" class="btn btn-sm <?= $statusFilter === 'active' ? 'btn-primary' : 'btn-outline-secondary' ?>">
        Currently Active
    </a>
    <a href="<?= url('member/history.php?status=returned') ?>" class="btn btn-sm <?= $statusFilter === 'returned' ? 'btn-primary' : 'btn-outline-secondary' ?>">
        Returned &amp; Closed
    </a>
</div>

<!-- History Table -->
<div class="card shadow-sm">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span class="fw-bold">Circulation History (<?= count($history) ?> total)</span>
        <input type="text" class="form-control form-control-sm w-auto no-print" placeholder="Search my loans..." data-table-search="historyTable">
    </div>
    <div class="table-responsive">
        <table class="table table-custom align-middle" id="historyTable">
            <thead>
                <tr>
                    <th style="width: 70px;">ID</th>
                    <th>Book Details</th>
                    <th>Category</th>
                    <th>Issue Date</th>
                    <th>Due Date</th>
                    <th>Return Date</th>
                    <th class="text-center">Loan Status</th>
                    <th class="text-end">Fines Incurred</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($history)): ?>
                    <tr>
                        <td colspan="8" class="text-center py-5 text-muted">
                            <i class="bi bi-clock-history fs-2 d-block mb-2 text-muted"></i>
                            No borrowing records found under this filter.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($history as $h): ?>
                        <tr>
                            <td class="fw-bold text-muted">#<?= $h['issue_id'] ?></td>
                            <td>
                                <div class="fw-semibold text-dark"><?= escape($h['book_title']) ?></div>
                                <div class="small text-muted">By <?= escape($h['author']) ?></div>
                            </td>
                            <td><span class="badge bg-light text-dark border"><?= escape($h['category']) ?></span></td>
                            <td><?= format_date($h['issue_date']) ?></td>
                            <td>
                                <?= format_date($h['due_date']) ?>
                                <?php if ($h['status'] === 'Overdue'): ?>
                                    <span class="badge bg-danger ms-1">Overdue</span>
                                <?php endif; ?>
                            </td>
                            <td><?= $h['return_date'] ? format_date($h['return_date']) : '<span class="text-muted">—</span>' ?></td>
                            <td class="text-center"><?= badge_status($h['status']) ?></td>
                            <td class="text-end">
                                <?php if (!empty($h['fine_amount']) && $h['fine_amount'] > 0): ?>
                                    <span class="fw-bold <?= $h['fine_status'] === 'Paid' ? 'text-success' : 'text-danger' ?>">
                                        <?= format_currency($h['fine_amount']) ?>
                                    </span>
                                    <br><small class="badge <?= $h['fine_status'] === 'Paid' ? 'bg-success' : 'bg-danger' ?>"><?= $h['fine_status'] ?></small>
                                <?php else: ?>
                                    <span class="text-muted small">None</span>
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
