<?php
ob_start();
/**
 * Issue Book Module
 * Library Management System - University of Chakwal
 * Requirements: FR-06, FR-07, Use Case UC-01
 */

$pageTitle = 'Issue Book';
$activeNav = 'issue';

require_once __DIR__ . '/../includes/header.php';
require_role(['admin', 'librarian']);

$pdo = getDBConnection();
$loanPeriodDays = (int)get_setting('loan_period_days', '14');
$defaultIssueDate = date('Y-m-d');
$defaultDueDate = date('Y-m-d', strtotime("+$loanPeriodDays days"));

// Form submission handler
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();

    $memberInput = trim($_POST['member_query'] ?? '');
    $bookInput   = trim($_POST['book_query'] ?? '');
    $issueDate   = trim($_POST['issue_date'] ?? $defaultIssueDate);
    $dueDate     = trim($_POST['due_date'] ?? $defaultDueDate);
    $issuedBy    = current_user()['user_id'];

    // 9a. Validate missing fields
    if (empty($memberInput) || empty($bookInput) || empty($issueDate) || empty($dueDate)) {
        set_flash('danger', 'Please complete all required fields on the issue form.');
        redirect('librarian/issue.php');
    }

    if (strtotime($dueDate) <= strtotime($issueDate)) {
        set_flash('danger', 'Due date must be after the issue date.');
        redirect('librarian/issue.php');
    }

    // 5 & 5a. Verify member (search by member_id, student_id, or username)
    $memberStmt = $pdo->prepare("
        SELECT m.member_id, m.full_name, m.student_id, m.status, u.username
        FROM members m
        JOIN users u ON m.user_id = u.user_id
        WHERE m.member_id = ? OR m.student_id = ? OR u.username = ?
        LIMIT 1
    ");
    $memberStmt->execute([$memberInput, $memberInput, $memberInput]);
    $member = $memberStmt->fetch();

    if (!$member) {
        set_flash('danger', 'Error: Invalid Member ID or Student ID "' . escape($memberInput) . '". Member not found in system.');
        redirect('librarian/issue.php');
    }

    if ($member['status'] !== 'Active') {
        set_flash('danger', 'Error: Member account for ' . escape($member['full_name']) . ' (' . escape($member['student_id']) . ') is currently Inactive.');
        redirect('librarian/issue.php');
    }

    // Check if member already has overdue fines or exceeded max loans (best-practice check)
    $unpaidFineStmt = $pdo->prepare("SELECT COUNT(*) FROM fines WHERE member_id = ? AND status = 'Unpaid'");
    $unpaidFineStmt->execute([$member['member_id']]);
    $unpaidCount = (int)$unpaidFineStmt->fetchColumn();
    if ($unpaidCount >= 3) {
        set_flash('warning', 'Notice: Member has ' . $unpaidCount . ' unpaid fines. Clear outstanding dues before issuing further books.');
    }

    // 7 & 7a. Verify book & check availability
    $bookStmt = $pdo->prepare("
        SELECT book_id, title, author, status, copies 
        FROM books 
        WHERE book_id = ? OR isbn = ?
        LIMIT 1
    ");
    $bookStmt->execute([$bookInput, $bookInput]);
    $book = $bookStmt->fetch();

    if (!$book) {
        set_flash('danger', 'Error: Invalid Book ID or ISBN "' . escape($bookInput) . '". Book not found.');
        redirect('librarian/issue.php');
    }

    // Check if member reserved this book and it is waiting for them
    $resCheck = $pdo->prepare("
        SELECT reservation_id, status 
        FROM reservations 
        WHERE book_id = ? AND member_id = ? AND status IN ('Pending', 'Available')
        LIMIT 1
    ");
    $resCheck->execute([$book['book_id'], $member['member_id']]);
    $reservation = $resCheck->fetch();

    // A book can be issued if status is Available, OR if status is Reserved specifically for this member
    if ($book['status'] !== 'Available' && (!$reservation || $reservation['status'] !== 'Available')) {
        set_flash('danger', 'Error: Book "' . escape($book['title']) . '" cannot be issued. Current status is "' . escape($book['status']) . '". Only Available books can be issued.');
        redirect('librarian/issue.php');
    }

    try {
        $pdo->beginTransaction();

        // 10. Record the issue transaction
        $stmtIssue = $pdo->prepare("
            INSERT INTO issues (book_id, member_id, issued_by, issue_date, due_date, status)
            VALUES (?, ?, ?, ?, ?, 'Issued')
        ");
        $stmtIssue->execute([$book['book_id'], $member['member_id'], $issuedBy, $issueDate, $dueDate]);
        $issueId = $pdo->lastInsertId();

        // 11. Update book status to Issued
        $stmtBook = $pdo->prepare("UPDATE books SET status = 'Issued' WHERE book_id = ?");
        $stmtBook->execute([$book['book_id']]);

        // If this member had an active reservation for this book, mark it as Completed
        if ($reservation) {
            $stmtRes = $pdo->prepare("UPDATE reservations SET status = 'Completed' WHERE reservation_id = ?");
            $stmtRes->execute([$reservation['reservation_id']]);
        }

        $pdo->commit();
        // 12. Success message
        set_flash('success', 'Book "' . escape($book['title']) . '" successfully issued to ' . escape($member['full_name']) . ' (' . escape($member['student_id']) . '). Due Date: ' . format_date($dueDate) . ' (Transaction #' . $issueId . ').');
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        set_flash('danger', 'Transaction failed: ' . $e->getMessage());
    }

    redirect('librarian/issue.php');
}

// Fetch active issues for overview table
$activeIssuesStmt = $pdo->query("
    SELECT i.*, b.title AS book_title, b.isbn, m.full_name AS member_name, m.student_id, u.username AS issued_by_name
    FROM issues i
    JOIN books b ON i.book_id = b.book_id
    JOIN members m ON i.member_id = m.member_id
    JOIN users u ON i.issued_by = u.user_id
    WHERE i.status IN ('Issued', 'Overdue')
    ORDER BY i.due_date ASC
");
$activeIssues = $activeIssuesStmt->fetchAll();

// Fetch books available for select / quick reference
$availableBooksStmt = $pdo->query("SELECT book_id, title, author, isbn FROM books WHERE status = 'Available' ORDER BY title ASC LIMIT 50");
$availableBooks = $availableBooksStmt->fetchAll();

// Fetch active members for select / quick reference
$activeMembersStmt = $pdo->query("SELECT member_id, student_id, full_name FROM members WHERE status = 'Active' ORDER BY full_name ASC LIMIT 50");
$activeMembers = $activeMembersStmt->fetchAll();
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h3 class="mb-1">Issue Book (Circulation Desk)</h3>
        <p class="text-muted small mb-0">Record a new book loan transaction for a registered university student</p>
    </div>
    <div>
        <a href="<?= url('librarian/return.php') ?>" class="btn btn-outline-primary">
            <i class="bi bi-journal-arrow-down me-1"></i> Go to Return Desk
        </a>
    </div>
</div>

<div class="row g-4 mb-4">
    <!-- UC-01 Issue Book Form -->
    <div class="col-lg-5">
        <div class="card h-100 shadow-sm">
            <div class="card-header bg-primary-soft text-primary-blue d-flex align-items-center gap-2">
                <i class="bi bi-journal-plus fs-5"></i>
                <span class="fw-bold">UC-01: Issue Book Form</span>
            </div>
            <div class="card-body">
                <form method="POST" action="<?= url('librarian/issue.php') ?>" class="needs-validation" novalidate id="issueBookForm">
                    <?= csrf_input() ?>

                    <!-- Member Selection / Search -->
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Member (Student ID, Member ID, or Name) *</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light"><i class="bi bi-person"></i></span>
                            <input type="text" name="member_query" id="memberQueryInput" class="form-control" placeholder="e.g. UOC-ITEF2025-065 or 1" list="memberListOptions" required autofocus>
                            <div class="invalid-feedback">Member identification is required.</div>
                        </div>
                        <small class="text-muted">Type student ID or pick from registered members list.</small>
                    </div>

                    <!-- Book Selection / Search -->
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Book (Book ID or ISBN) *</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light"><i class="bi bi-book"></i></span>
                            <input type="text" name="book_query" id="bookQueryInput" class="form-control" placeholder="e.g. Book ID (1, 4, 8) or ISBN" list="bookListOptions" required>
                            <div class="invalid-feedback">Book identification is required.</div>
                        </div>
                        <small class="text-muted">Only books in <strong>Available</strong> status can be issued.</small>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Issue Date *</label>
                            <input type="date" name="issue_date" class="form-control" value="<?= $defaultIssueDate ?>" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Due Date *</label>
                            <input type="date" name="due_date" class="form-control" value="<?= $defaultDueDate ?>" required>
                        </div>
                    </div>

                    <div class="p-3 bg-light rounded border mb-3 small">
                        <div class="d-flex justify-content-between mb-1">
                            <span class="text-muted">Standard Loan Period:</span>
                            <strong><?= $loanPeriodDays ?> days</strong>
                        </div>
                        <div class="d-flex justify-content-between">
                            <span class="text-muted">Overdue Fine Rate:</span>
                            <strong><?= format_currency(get_setting('fine_per_day', '10')) ?> / day</strong>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold">
                        <i class="bi bi-check-circle me-1"></i> Confirm &amp; Issue Book
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Active Issues Overview -->
    <div class="col-lg-7">
        <div class="card h-100 shadow-sm">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span class="fw-bold"><i class="bi bi-journal-text me-1 text-primary"></i> Current Active Loans (<?= count($activeIssues) ?>)</span>
                <input type="text" class="form-control form-control-sm w-auto" placeholder="Search active loans..." data-table-search="activeLoansTable">
            </div>
            <div class="table-responsive" style="max-height: 480px; overflow-y: auto;">
                <table class="table table-custom align-middle" id="activeLoansTable">
                    <thead>
                        <tr>
                            <th>Book Details</th>
                            <th>Student</th>
                            <th>Due Date</th>
                            <th class="text-center">Status</th>
                            <th class="text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($activeIssues)): ?>
                            <tr>
                                <td colspan="5" class="text-center py-4 text-muted">
                                    No active book loans at present.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($activeIssues as $issue): ?>
                                <tr>
                                    <td>
                                        <div class="fw-semibold text-dark"><?= escape($issue['book_title']) ?></div>
                                        <small class="text-muted">Book ID #<?= $issue['book_id'] ?> &bull; Trans #<?= $issue['issue_id'] ?></small>
                                    </td>
                                    <td>
                                        <div class="fw-medium"><?= escape($issue['member_name']) ?></div>
                                        <code class="small"><?= escape($issue['student_id']) ?></code>
                                    </td>
                                    <td>
                                        <div><?= format_date($issue['due_date']) ?></div>
                                        <?php 
                                            $today = date('Y-m-d');
                                            if ($issue['due_date'] < $today): 
                                                $daysOver = (strtotime($today) - strtotime($issue['due_date'])) / 86400;
                                        ?>
                                            <span class="badge bg-danger-subtle text-danger border border-danger-subtle small"><?= (int)$daysOver ?> days overdue</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center"><?= badge_status($issue['status']) ?></td>
                                    <td class="text-end">
                                        <a href="<?= url('librarian/return.php?query=' . urlencode($issue['issue_id'])) ?>" class="btn btn-sm btn-outline-teal py-1 px-2" title="Return this book">
                                            <i class="bi bi-arrow-return-left me-1"></i> Return
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Datalist Options for Quick Completion -->
<datalist id="memberListOptions">
    <?php foreach ($activeMembers as $am): ?>
        <option value="<?= escape($am['student_id']) ?>"><?= escape($am['full_name']) ?> (ID: #<?= $am['member_id'] ?>)</option>
    <?php endforeach; ?>
</datalist>

<datalist id="bookListOptions">
    <?php foreach ($availableBooks as $ab): ?>
        <option value="<?= $ab['book_id'] ?>"><?= escape($ab['title']) ?> (ISBN: <?= escape($ab['isbn'] ?? 'N/A') ?>)</option>
    <?php endforeach; ?>
</datalist>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
