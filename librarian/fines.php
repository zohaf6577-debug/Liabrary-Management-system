<?php
/**
 * Fines Management Module
 * Library Management System - University of Chakwal
 * Requirement: FR-10
 */

$pageTitle = 'Fines Management';
$activeNav = 'fines';

require_once __DIR__ . '/../includes/header.php';
require_role(['admin', 'librarian']);

$pdo = getDBConnection();

// Handle Mark Fine as Paid / Update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'pay_fine') {
        $fineId = (int)($_POST['fine_id'] ?? 0);

        if ($fineId > 0) {
            $stmt = $pdo->prepare("
                UPDATE fines 
                SET status = 'Paid', paid_at = NOW() 
                WHERE fine_id = ? AND status = 'Unpaid'
            ");
            $stmt->execute([$fineId]);
            set_flash('success', 'Fine #' . $fineId . ' has been successfully marked as PAID.');
        }
        redirect('librarian/fines.php');
    }
}

// Search and filter parameters
$search = trim($_GET['search'] ?? '');
$statusFilter = trim($_GET['status'] ?? '');

$sql = "
    SELECT f.*, i.issue_date, i.due_date, i.return_date,
           b.book_id, b.title AS book_title,
           m.member_id, m.full_name AS member_name, m.student_id, m.contact
    FROM fines f
    JOIN issues i ON f.issue_id = i.issue_id
    JOIN books b ON i.book_id = b.book_id
    JOIN members m ON f.member_id = m.member_id
    WHERE 1=1
";
$params = [];

if (!empty($search)) {
    $sql .= " AND (m.full_name LIKE ? OR m.student_id LIKE ? OR b.title LIKE ? OR f.fine_id = ?)";
    $like = "%$search%";
    $num = is_numeric($search) ? (int)$search : 0;
    $params = array_merge($params, [$like, $like, $like, $num]);
}

if (!empty($statusFilter)) {
    $sql .= " AND f.status = ?";
    $params[] = $statusFilter;
}

$sql .= " ORDER BY f.status ASC, f.created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$fines = $stmt->fetchAll();

// KPI Stats
$statsStmt = $pdo->query("
    SELECT 
        COALESCE(SUM(amount), 0) AS total_all,
        COALESCE(SUM(CASE WHEN status = 'Paid' THEN amount ELSE 0 END), 0) AS total_paid,
        COALESCE(SUM(CASE WHEN status = 'Unpaid' THEN amount ELSE 0 END), 0) AS total_unpaid,
        COUNT(CASE WHEN status = 'Unpaid' THEN 1 END) AS count_unpaid
    FROM fines
");
$stats = $statsStmt->fetch();
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h3 class="mb-1">Fines Management</h3>
        <p class="text-muted small mb-0">Track overdue penalty statements, monitor dues, and record student fee payments</p>
    </div>
</div>

<!-- KPI Summary Cards -->
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="stat-card">
            <div>
                <div class="stat-label">Pending / Unpaid Fines</div>
                <div class="stat-value text-danger"><?= format_currency($stats['total_unpaid']) ?></div>
                <small class="text-muted"><?= $stats['count_unpaid'] ?> pending fine invoice(s)</small>
            </div>
            <div class="stat-icon bg-danger-subtle text-danger">
                <i class="bi bi-clock-history"></i>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="stat-card">
            <div>
                <div class="stat-label">Total Collected Fines</div>
                <div class="stat-value text-success"><?= format_currency($stats['total_paid']) ?></div>
                <small class="text-muted">Cleared &amp; paid revenue</small>
            </div>
            <div class="stat-icon bg-success-subtle text-success">
                <i class="bi bi-cash-stack"></i>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="stat-card">
            <div>
                <div class="stat-label">Total Fines Incurred</div>
                <div class="stat-value text-primary-blue"><?= format_currency($stats['total_all']) ?></div>
                <small class="text-muted">Cumulative library penalties</small>
            </div>
            <div class="stat-icon bg-primary-soft text-primary-blue">
                <i class="bi bi-receipt"></i>
            </div>
        </div>
    </div>
</div>

<!-- Search & Filter Card -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" action="<?= url('librarian/fines.php') ?>" class="row g-2 align-items-center">
            <div class="col-md-7">
                <div class="input-group">
                    <span class="input-group-text bg-light"><i class="bi bi-search"></i></span>
                    <input type="text" name="search" class="form-control" placeholder="Search by Student Name, ID, Book Title, or Fine ID..." value="<?= escape($search) ?>">
                </div>
            </div>
            <div class="col-md-3">
                <select name="status" class="form-select">
                    <option value="">All Payment Statuses</option>
                    <option value="Unpaid" <?= $statusFilter === 'Unpaid' ? 'selected' : '' ?>>Unpaid (Pending)</option>
                    <option value="Paid" <?= $statusFilter === 'Paid' ? 'selected' : '' ?>>Paid (Cleared)</option>
                </select>
            </div>
            <div class="col-md-2 d-flex gap-1">
                <button type="submit" class="btn btn-teal w-100">
                    <i class="bi bi-funnel me-1"></i> Filter
                </button>
                <?php if (!empty($search) || !empty($statusFilter)): ?>
                    <a href="<?= url('librarian/fines.php') ?>" class="btn btn-outline-secondary" title="Reset Filters">
                        <i class="bi bi-arrow-counterclockwise"></i>
                    </a>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>

<!-- Fines Ledger Table -->
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span>Fines Ledger Records (<?= count($fines) ?> total)</span>
        <input type="text" class="form-control form-control-sm w-auto" placeholder="Filter rows..." data-table-search="finesTable">
    </div>
    <div class="table-responsive">
        <table class="table table-custom align-middle" id="finesTable">
            <thead>
                <tr>
                    <th style="width: 70px;">ID</th>
                    <th>Student Borrower</th>
                    <th>Book Details</th>
                    <th>Overdue Days</th>
                    <th>Fine Amount</th>
                    <th class="text-center">Status</th>
                    <th>Incurred Date</th>
                    <th>Paid Date</th>
                    <th class="text-end" style="width: 130px;">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($fines)): ?>
                    <tr>
                        <td colspan="9" class="text-center py-4 text-muted">
                            <i class="bi bi-cash fs-2 d-block mb-2"></i>
                            No fine records found.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($fines as $fine): ?>
                        <tr>
                            <td class="fw-bold text-muted">#<?= $fine['fine_id'] ?></td>
                            <td>
                                <div class="fw-semibold text-dark"><?= escape($fine['member_name']) ?></div>
                                <code class="small"><?= escape($fine['student_id']) ?></code>
                            </td>
                            <td>
                                <div class="small fw-medium text-dark"><?= escape($fine['book_title']) ?></div>
                                <small class="text-muted">Issue Trans #<?= $fine['issue_id'] ?></small>
                            </td>
                            <td>
                                <span class="badge bg-light text-danger border border-danger-subtle fw-semibold">
                                    <?= (int)$fine['overdue_days'] ?> days
                                </span>
                            </td>
                            <td>
                                <strong class="fs-6 <?= $fine['status'] === 'Unpaid' ? 'text-danger' : 'text-success' ?>">
                                    <?= format_currency($fine['amount']) ?>
                                </strong>
                            </td>
                            <td class="text-center"><?= badge_status($fine['status']) ?></td>
                            <td><small><?= format_date($fine['created_at']) ?></small></td>
                            <td>
                                <?php if (!empty($fine['paid_at'])): ?>
                                    <small class="text-success"><i class="bi bi-check2"></i> <?= format_date($fine['paid_at']) ?></small>
                                <?php else: ?>
                                    <small class="text-muted">—</small>
                                <?php endif; ?>
                            </td>
                            <td class="text-end">
                                <?php if ($fine['status'] === 'Unpaid'): ?>
                                    <form method="POST" action="<?= url('librarian/fines.php') ?>" class="d-inline">
                                        <?= csrf_input() ?>
                                        <input type="hidden" name="action" value="pay_fine">
                                        <input type="hidden" name="fine_id" value="<?= $fine['fine_id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-success py-1 px-2" onclick="return confirm('Mark fine of <?= format_currency($fine['amount']) ?> for <?= escape($fine['member_name']) ?> as PAID?');">
                                            <i class="bi bi-cash-coin me-1"></i> Pay Fine
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <button type="button" class="btn btn-sm btn-outline-secondary py-1 px-2" disabled>
                                        <i class="bi bi-check-all"></i> Settled
                                    </button>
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
