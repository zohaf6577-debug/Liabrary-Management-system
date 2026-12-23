<?php
/**
 * System Administrator Dashboard
 * Library Management System - University of Chakwal
 * Requirement: FR-02
 */

$pageTitle = 'Administrator Dashboard';
$activeNav = 'dashboard';

require_once __DIR__ . '/../includes/header.php';
require_role(['admin']);

$pdo = getDBConnection();

// Fetch System KPI counts
$totalUsers = (int)$pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$totalBooks = (int)$pdo->query("SELECT COUNT(*) FROM books")->fetchColumn();
$totalMembers = (int)$pdo->query("SELECT COUNT(*) FROM members WHERE status = 'Active'")->fetchColumn();
$activeIssues = (int)$pdo->query("SELECT COUNT(*) FROM issues WHERE status IN ('Issued', 'Overdue')")->fetchColumn();
$overdueIssues = (int)$pdo->query("SELECT COUNT(*) FROM issues WHERE status = 'Overdue'")->fetchColumn();
$unpaidFines = (float)$pdo->query("SELECT COALESCE(SUM(amount), 0) FROM fines WHERE status = 'Unpaid'")->fetchColumn();

// Quick settings
$loanPeriodDays = get_setting('loan_period_days', '14');
$finePerDay = get_setting('fine_per_day', '10');

// Handle quick settings POST from dashboard
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'quick_settings') {
    require_csrf();
    $newLoan = (int)($_POST['loan_period_days'] ?? 14);
    $newFine = (float)($_POST['fine_per_day'] ?? 10);

    if ($newLoan >= 1 && $newFine >= 0) {
        update_setting('loan_period_days', (string)$newLoan);
        update_setting('fine_per_day', (string)$newFine);
        set_flash('success', 'Circulation rules updated: Loan period = ' . $newLoan . ' days, Fine = ' . format_currency($newFine) . '/day.');
    } else {
        set_flash('danger', 'Invalid setting parameters provided.');
    }
    redirect('admin/dashboard.php');
}

// Recent Users
$recentUsersStmt = $pdo->query("SELECT user_id, username, email, role, status, created_at FROM users ORDER BY user_id DESC LIMIT 5");
$recentUsers = $recentUsersStmt->fetchAll();

// Recent Loans
$recentLoansStmt = $pdo->query("
    SELECT i.*, b.title as book_title, m.full_name as member_name
    FROM issues i
    JOIN books b ON i.book_id = b.book_id
    JOIN members m ON i.member_id = m.member_id
    ORDER BY i.issue_id DESC LIMIT 5
");
$recentLoans = $recentLoansStmt->fetchAll();
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h3 class="mb-1">System Administration Hub</h3>
        <p class="text-muted small mb-0">The University of Chakwal &bull; Department of CS &amp; IT Library Platform</p>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= url('admin/users.php') ?>" class="btn btn-primary">
            <i class="bi bi-people-fill me-1"></i> Manage Users
        </a>
        <a href="<?= url('admin/settings.php') ?>" class="btn btn-teal">
            <i class="bi bi-sliders me-1"></i> System Settings
        </a>
    </div>
</div>

<!-- Stat KPI Cards -->
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div>
                <div class="stat-label">Total Users</div>
                <div class="stat-value text-primary-blue"><?= number_format($totalUsers) ?></div>
                <small class="text-muted">Admins, staff &amp; students</small>
            </div>
            <div class="stat-icon bg-primary-soft text-primary-blue">
                <i class="bi bi-shield-lock-fill"></i>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div>
                <div class="stat-label">Catalog Books</div>
                <div class="stat-value text-teal"><?= number_format($totalBooks) ?></div>
                <small class="text-muted">Biblio catalog titles</small>
            </div>
            <div class="stat-icon bg-teal-soft text-teal">
                <i class="bi bi-book-fill"></i>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div>
                <div class="stat-label">Active Members</div>
                <div class="stat-value text-primary"><?= number_format($totalMembers) ?></div>
                <small class="text-muted">Registered student cards</small>
            </div>
            <div class="stat-icon bg-info-subtle text-primary">
                <i class="bi bi-person-vcard-fill"></i>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div>
                <div class="stat-label">Active Loans</div>
                <div class="stat-value text-dark"><?= number_format($activeIssues) ?></div>
                <small class="text-danger"><?= $overdueIssues ?> overdue loans</small>
            </div>
            <div class="stat-icon bg-warning-subtle text-warning-emphasis">
                <i class="bi bi-journal-arrow-up"></i>
            </div>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <!-- Quick System Settings Card -->
    <div class="col-lg-5">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-light d-flex align-items-center justify-content-between">
                <span class="fw-bold"><i class="bi bi-sliders me-1 text-primary"></i> Circulation Policy Quick Adjust</span>
                <a href="<?= url('admin/settings.php') ?>" class="small text-decoration-none">All Settings &rarr;</a>
            </div>
            <div class="card-body">
                <form method="POST" action="<?= url('admin/dashboard.php') ?>">
                    <?= csrf_input() ?>
                    <input type="hidden" name="action" value="quick_settings">

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Standard Borrowing Period</label>
                        <div class="input-group">
                            <input type="number" name="loan_period_days" class="form-control" min="1" max="90" required value="<?= escape($loanPeriodDays) ?>">
                            <span class="input-group-text bg-light">Days</span>
                        </div>
                        <div class="form-text small text-muted">Applied to all newly issued student loans.</div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Overdue Fine Rate</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light">Rs.</span>
                            <input type="number" name="fine_per_day" class="form-control" min="0" step="1" required value="<?= escape($finePerDay) ?>">
                            <span class="input-group-text bg-light">/ Day</span>
                        </div>
                        <div class="form-text small text-muted">Penalty per day past the due date.</div>
                    </div>

                    <div class="p-3 bg-light rounded border mb-3 small">
                        <div class="d-flex justify-content-between mb-1">
                            <span>Outstanding Unpaid Fines:</span>
                            <strong class="text-danger"><?= format_currency($unpaidFines) ?></strong>
                        </div>
                        <div class="d-flex justify-content-between">
                            <span>Institutional Name:</span>
                            <strong class="text-truncate" style="max-width: 170px;"><?= escape(get_setting('library_name', 'University of Chakwal Library')) ?></strong>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-teal w-100 fw-semibold">
                        <i class="bi bi-check-circle me-1"></i> Update Circulation Policy
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Recent User Registrations -->
    <div class="col-lg-7">
        <div class="card shadow-sm h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span class="fw-bold"><i class="bi bi-person-lines-fill me-1 text-primary"></i> System Users Roster</span>
                <a href="<?= url('admin/users.php') ?>" class="small text-decoration-none">Manage Users &rarr;</a>
            </div>
            <div class="table-responsive">
                <table class="table table-custom align-middle mb-0">
                    <thead>
                        <tr>
                            <th>User</th>
                            <th>Email</th>
                            <th class="text-center">Role</th>
                            <th class="text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentUsers as $usr): ?>
                            <tr>
                                <td>
                                    <div class="fw-semibold text-dark">@<?= escape($usr['username']) ?></div>
                                    <small class="text-muted">ID: #<?= $usr['user_id'] ?></small>
                                </td>
                                <td><small><?= escape($usr['email']) ?></small></td>
                                <td class="text-center">
                                    <span class="badge <?= $usr['role'] === 'admin' ? 'bg-danger' : ($usr['role'] === 'librarian' ? 'bg-teal text-white' : 'bg-primary') ?>">
                                        <?= ucfirst($usr['role']) ?>
                                    </span>
                                </td>
                                <td class="text-center"><?= badge_status($usr['status']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
