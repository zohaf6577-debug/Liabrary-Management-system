<?php
ob_start();
/**
 * Return Book Module
 * Library Management System - University of Chakwal
 * Requirements: FR-08, FR-09, Use Case UC-02
 */

$pageTitle = 'Return Book';
$activeNav = 'return';

require_once __DIR__ . '/../includes/header.php';
require_role(['admin', 'librarian']);

$pdo = getDBConnection();
$today = date('Y-m-d');
$finePerDay = (float)get_setting('fine_per_day', '10');

$searchQuery = trim($_GET['query'] ?? $_POST['query'] ?? '');
$activeIssue = null;
$searched = false;

// If query is provided, look up the active issue record
if (!empty($searchQuery)) {
    $searched = true;
    $stmt = $pdo->prepare("
        SELECT i.*, b.book_id, b.title AS book_title, b.author, b.isbn, b.category,
               m.member_id, m.full_name AS member_name, m.student_id, m.contact, m.user_id,
               u.username AS issued_by_name
        FROM issues i
        JOIN books b ON i.book_id = b.book_id
        JOIN members m ON i.member_id = m.member_id
        JOIN users u ON i.issued_by = u.user_id
        WHERE (i.issue_id = ? OR b.book_id = ? OR b.isbn = ?)
          AND i.status IN ('Issued', 'Overdue')
        ORDER BY i.issue_id DESC
        LIMIT 1
    ");
    $stmt->execute([$searchQuery, $searchQuery, $searchQuery]);
    $activeIssue = $stmt->fetch();
}

// Process Return Confirmation POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'confirm_return') {
    require_csrf();

    $issueId    = (int)($_POST['issue_id'] ?? 0);
    $returnDate = trim($_POST['return_date'] ?? $today);

    if ($issueId <= 0) {
        set_flash('danger', 'Error: Invalid transaction ID.');
        redirect('librarian/return.php');
    }

    // Retrieve active issue record with lock
    $stmt = $pdo->prepare("
        SELECT i.*, b.book_id, b.title AS book_title, m.member_id, m.full_name AS member_name, m.student_id
        FROM issues i
        JOIN books b ON i.book_id = b.book_id
        JOIN members m ON i.member_id = m.member_id
        WHERE i.issue_id = ? AND i.status IN ('Issued', 'Overdue')
    ");
    $stmt->execute([$issueId]);
    $issueRecord = $stmt->fetch();

    if (!$issueRecord) {
        set_flash('danger', 'Error: No active loan transaction found for Issue #' . $issueId . '. It may have already been returned.');
        redirect('librarian/return.php');
    }

    try {
        $pdo->beginTransaction();

        // 8 & 9. Check if overdue and calculate fine
        $dueDate = $issueRecord['due_date'];
        $calc = calculate_fine($dueDate, $returnDate);
        $overdueDays = $calc['overdue_days'];
        $fineAmount = $calc['fine_amount'];

        // Update issue record
        $updateIssue = $pdo->prepare("
            UPDATE issues 
            SET return_date = ?, status = 'Returned' 
            WHERE issue_id = ?
        ");
        $updateIssue->execute([$returnDate, $issueId]);

        // 10a. If overdue, insert fine record
        $fineMsg = '';
        if ($overdueDays > 0 && $fineAmount > 0) {
            $insertFine = $pdo->prepare("
                INSERT INTO fines (issue_id, member_id, overdue_days, amount, status, created_at)
                VALUES (?, ?, ?, ?, 'Unpaid', NOW())
            ");
            $insertFine->execute([$issueId, $issueRecord['member_id'], $overdueDays, $fineAmount]);
            $fineMsg = ' An overdue penalty of ' . format_currency($fineAmount) . ' (' . $overdueDays . ' days late) has been recorded.';
        }

        // Business Rule: Check for pending reservations for this book
        // "When a returned book has a Pending reservation, set that reservation to Available and the book to Reserved."
        $resStmt = $pdo->prepare("
            SELECT r.reservation_id, r.member_id, m.full_name, m.student_id
            FROM reservations r
            JOIN members m ON r.member_id = m.member_id
            WHERE r.book_id = ? AND r.status = 'Pending'
            ORDER BY r.reserved_at ASC
            LIMIT 1
        ");
        $resStmt->execute([$issueRecord['book_id']]);
        $pendingReservation = $resStmt->fetch();

        if ($pendingReservation) {
            // Book is reserved for the next waiting student
            $bookStatus = 'Reserved';
            $updateRes = $pdo->prepare("UPDATE reservations SET status = 'Available' WHERE reservation_id = ?");
            $updateRes->execute([$pendingReservation['reservation_id']]);
            $resMsg = ' Book has been placed on HOLD (Reserved) for waiting student: ' . escape($pendingReservation['full_name']) . ' (' . escape($pendingReservation['student_id']) . ').';
        } else {
            // Book is available for general circulation
            $bookStatus = 'Available';
            $resMsg = ' Book availability restored to "Available".';
        }

        // Update book availability status
        $updateBook = $pdo->prepare("UPDATE books SET status = ? WHERE book_id = ?");
        $updateBook->execute([$bookStatus, $issueRecord['book_id']]);

        $pdo->commit();

        set_flash('success', 'Book "' . escape($issueRecord['book_title']) . '" returned successfully by ' . escape($issueRecord['member_name']) . '.' . $fineMsg . $resMsg);
        redirect('librarian/return.php');
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        set_flash('danger', 'Return failed: ' . $e->getMessage());
        redirect('librarian/return.php');
    }
}

// Fetch all currently active loans for quick select table
$recentActiveStmt = $pdo->query("
    SELECT i.*, b.title AS book_title, m.full_name AS member_name, m.student_id
    FROM issues i
    JOIN books b ON i.book_id = b.book_id
    JOIN members m ON i.member_id = m.member_id
    WHERE i.status IN ('Issued', 'Overdue')
    ORDER BY i.due_date ASC
");
$allActiveIssues = $recentActiveStmt->fetchAll();
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h3 class="mb-1">Return Book (Check-In Desk)</h3>
        <p class="text-muted small mb-0">Record returned books, calculate overdue penalties, and manage reservation handovers</p>
    </div>
    <div>
        <a href="<?= url('librarian/issue.php') ?>" class="btn btn-outline-primary">
            <i class="bi bi-journal-arrow-up me-1"></i> Go to Issue Desk
        </a>
    </div>
</div>

<div class="row g-4 mb-4">
    <!-- Lookup & Return Action Card -->
    <div class="col-lg-6">
        <!-- Search Card -->
        <div class="card mb-4 shadow-sm">
            <div class="card-header bg-primary-soft text-primary-blue d-flex align-items-center gap-2">
                <i class="bi bi-search fs-5"></i>
                <span class="fw-bold">UC-02: Step 1 - Lookup Active Loan</span>
            </div>
            <div class="card-body">
                <form method="GET" action="<?= url('librarian/return.php') ?>" class="row g-2">
                    <div class="col-9">
                        <input type="text" name="query" class="form-control" placeholder="Enter Book ID, ISBN, or Transaction ID..." value="<?= escape($searchQuery) ?>" required autofocus>
                    </div>
                    <div class="col-3">
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="bi bi-search me-1"></i> Find
                        </button>
                    </div>
                </form>
                <div class="form-text small text-muted mt-2">
                    Tip: Enter the Book ID (e.g. 2, 3), ISBN, or the Issue Transaction ID.
                </div>
            </div>
        </div>

        <?php if ($searched && !$activeIssue): ?>
            <!-- Error 4a / 5a -->
            <div class="alert alert-danger shadow-sm mb-4">
                <div class="d-flex align-items-start gap-2">
                    <i class="bi bi-exclamation-octagon-fill fs-5 mt-0.5"></i>
                    <div>
                        <h6 class="alert-heading fw-bold mb-1">No Active Issue Record Found</h6>
                        <p class="small mb-0">There is no currently issued loan matching "<strong><?= escape($searchQuery) ?></strong>". The book may already have been returned, or the identifier is invalid.</p>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($activeIssue): ?>
            <!-- Step 2: Confirmation & Fine Preview -->
            <?php 
                $calc = calculate_fine($activeIssue['due_date'], $today);
                $isOverdue = $calc['is_overdue'];
                $overdueDays = $calc['overdue_days'];
                $fineAmt = $calc['fine_amount'];
            ?>
            <div class="card border-primary shadow-sm">
                <div class="card-header bg-primary text-white d-flex align-items-center justify-content-between">
                    <span class="fw-bold"><i class="bi bi-check2-square me-2"></i>Step 2: Confirm Book Return</span>
                    <span class="badge bg-white text-primary">Trans #<?= $activeIssue['issue_id'] ?></span>
                </div>
                <div class="card-body">
                    <!-- Book Details -->
                    <div class="p-3 bg-light rounded border mb-3">
                        <div class="small text-muted text-uppercase fw-bold mb-1">Book Details</div>
                        <h5 class="fw-bold text-primary-blue mb-1"><?= escape($activeIssue['book_title']) ?></h5>
                        <div class="small text-muted mb-1">By <?= escape($activeIssue['author']) ?> &bull; <?= escape($activeIssue['category']) ?></div>
                        <div class="small">Book ID: <strong>#<?= $activeIssue['book_id'] ?></strong> | ISBN: <code><?= escape($activeIssue['isbn'] ?? 'N/A') ?></code></div>
                    </div>

                    <!-- Member Details -->
                    <div class="p-3 bg-light rounded border mb-3">
                        <div class="small text-muted text-uppercase fw-bold mb-1">Borrower Information</div>
                        <h6 class="fw-bold mb-1"><?= escape($activeIssue['member_name']) ?></h6>
                        <div class="small text-muted">Student ID: <strong><?= escape($activeIssue['student_id']) ?></strong></div>
                        <div class="small text-muted">Contact: <?= escape($activeIssue['contact']) ?></div>
                    </div>

                    <!-- Dates & Overdue Calculation -->
                    <div class="p-3 rounded border mb-3 <?= $isOverdue ? 'bg-danger-subtle border-danger-subtle' : 'bg-success-subtle border-success-subtle' ?>">
                        <div class="d-flex justify-content-between mb-1 small">
                            <span>Issue Date:</span>
                            <strong><?= format_date($activeIssue['issue_date']) ?></strong>
                        </div>
                        <div class="d-flex justify-content-between mb-1 small">
                            <span>Due Date:</span>
                            <strong><?= format_date($activeIssue['due_date']) ?></strong>
                        </div>
                        <hr class="my-2">
                        <?php if ($isOverdue): ?>
                            <div class="d-flex justify-content-between text-danger fw-bold">
                                <span><i class="bi bi-exclamation-triangle-fill me-1"></i> Overdue By:</span>
                                <span><?= $overdueDays ?> days</span>
                            </div>
                            <div class="d-flex justify-content-between text-danger fw-bold fs-5 mt-1">
                                <span>Calculated Fine:</span>
                                <span><?= format_currency($fineAmt) ?></span>
                            </div>
                            <small class="text-danger d-block mt-1">Fine rate: <?= format_currency($finePerDay) ?> per day</small>
                        <?php else: ?>
                            <div class="text-success fw-bold d-flex align-items-center gap-1">
                                <i class="bi bi-check-circle-fill"></i> Returned On Time - No overdue fine incurred.
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Return Form -->
                    <form method="POST" action="<?= url('librarian/return.php') ?>">
                        <?= csrf_input() ?>
                        <input type="hidden" name="action" value="confirm_return">
                        <input type="hidden" name="issue_id" value="<?= $activeIssue['issue_id'] ?>">

                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Return Date</label>
                            <input type="date" name="return_date" class="form-control" value="<?= $today ?>" required>
                        </div>

                        <button type="submit" class="btn btn-teal w-100 py-2.5 fw-bold shadow-sm" onclick="return confirm('Confirm check-in and return for this book?');">
                            <i class="bi bi-box-arrow-in-down-left me-1"></i> Complete Book Return
                        </button>
                    </form>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <!-- Active Loans List -->
    <div class="col-lg-6">
        <div class="card h-100 shadow-sm">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span class="fw-bold"><i class="bi bi-list-check me-1 text-primary"></i> Pending Returns (<?= count($allActiveIssues) ?> active)</span>
                <input type="text" class="form-control form-control-sm w-auto" placeholder="Filter loans..." data-table-search="pendingReturnsTable">
            </div>
            <div class="table-responsive" style="max-height: 520px; overflow-y: auto;">
                <table class="table table-custom align-middle" id="pendingReturnsTable">
                    <thead>
                        <tr>
                            <th>Book / ID</th>
                            <th>Student</th>
                            <th>Due Date</th>
                            <th class="text-end">Select</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($allActiveIssues)): ?>
                            <tr>
                                <td colspan="4" class="text-center py-4 text-muted">
                                    All issued books have been returned.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($allActiveIssues as $item): ?>
                                <?php 
                                    $isItemOverdue = ($item['due_date'] < $today);
                                ?>
                                <tr class="<?= $isItemOverdue ? 'table-danger' : '' ?>">
                                    <td>
                                        <div class="fw-semibold text-dark"><?= escape($item['book_title']) ?></div>
                                        <small class="text-muted">Book ID #<?= $item['book_id'] ?> &bull; Trans #<?= $item['issue_id'] ?></small>
                                    </td>
                                    <td>
                                        <div class="small fw-medium"><?= escape($item['member_name']) ?></div>
                                        <code class="small"><?= escape($item['student_id']) ?></code>
                                    </td>
                                    <td>
                                        <div class="small"><?= format_date($item['due_date']) ?></div>
                                        <?php if ($isItemOverdue): ?>
                                            <span class="badge bg-danger">Overdue</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-end">
                                        <a href="<?= url('librarian/return.php?query=' . urlencode($item['issue_id'])) ?>" class="btn btn-sm btn-primary py-1 px-2">
                                            Select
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

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
