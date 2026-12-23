<?php
/**
 * Reservation Management Module
 * Library Management System - University of Chakwal
 * Requirement: FR-12
 */

$pageTitle = 'Reservation Management';
$activeNav = 'reservations';

require_once __DIR__ . '/../includes/header.php';
require_role(['admin', 'librarian']);

$pdo = getDBConnection();

// Handle status updates
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'update_status') {
        $reservationId = (int)($_POST['reservation_id'] ?? 0);
        $newStatus     = trim($_POST['status'] ?? '');

        if ($reservationId > 0 && in_array($newStatus, ['Pending', 'Available', 'Cancelled', 'Completed'])) {
            try {
                $pdo->beginTransaction();

                // Fetch reservation details
                $resStmt = $pdo->prepare("SELECT book_id, status FROM reservations WHERE reservation_id = ?");
                $resStmt->execute([$reservationId]);
                $res = $resStmt->fetch();

                if ($res) {
                    $stmt = $pdo->prepare("UPDATE reservations SET status = ? WHERE reservation_id = ?");
                    $stmt->execute([$newStatus, $reservationId]);

                    // If changed to Available, ensure book status is Reserved
                    if ($newStatus === 'Available') {
                        $updateBook = $pdo->prepare("UPDATE books SET status = 'Reserved' WHERE book_id = ?");
                        $updateBook->execute([$res['book_id']]);
                    } elseif ($newStatus === 'Cancelled') {
                        // Check if other reservations exist for this book
                        $otherRes = $pdo->prepare("SELECT reservation_id FROM reservations WHERE book_id = ? AND status = 'Available' AND reservation_id != ?");
                        $otherRes->execute([$res['book_id'], $reservationId]);
                        if (!$otherRes->fetch()) {
                            // If book is not issued, set back to Available
                            $bookIssue = $pdo->prepare("SELECT issue_id FROM issues WHERE book_id = ? AND status IN ('Issued', 'Overdue')");
                            $bookIssue->execute([$res['book_id']]);
                            if (!$bookIssue->fetch()) {
                                $updateBook = $pdo->prepare("UPDATE books SET status = 'Available' WHERE book_id = ?");
                                $updateBook->execute([$res['book_id']]);
                            }
                        }
                    }
                }

                $pdo->commit();
                set_flash('success', 'Reservation #' . $reservationId . ' status updated to ' . escape($newStatus) . '.');
            } catch (Exception $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                set_flash('danger', 'Failed to update reservation: ' . $e->getMessage());
            }
        }
        redirect('librarian/reservations.php');
    }
}

// Search and filter
$search = trim($_GET['search'] ?? '');
$statusFilter = trim($_GET['status'] ?? '');

$sql = "
    SELECT r.*, b.book_id, b.title AS book_title, b.author, b.isbn, b.status AS book_status,
           m.member_id, m.full_name AS member_name, m.student_id, m.contact
    FROM reservations r
    JOIN books b ON r.book_id = b.book_id
    JOIN members m ON r.member_id = m.member_id
    WHERE 1=1
";
$params = [];

if (!empty($search)) {
    $sql .= " AND (m.full_name LIKE ? OR m.student_id LIKE ? OR b.title LIKE ? OR r.reservation_id = ?)";
    $like = "%$search%";
    $num = is_numeric($search) ? (int)$search : 0;
    $params = array_merge($params, [$like, $like, $like, $num]);
}

if (!empty($statusFilter)) {
    $sql .= " AND r.status = ?";
    $params[] = $statusFilter;
}

$sql .= " ORDER BY r.status = 'Pending' DESC, r.status = 'Available' DESC, r.reserved_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$reservations = $stmt->fetchAll();
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h3 class="mb-1">Reservation Queue Management</h3>
        <p class="text-muted small mb-0">Manage student book reservation holds and update fulfillment states</p>
    </div>
</div>

<!-- Search & Filter Card -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" action="<?= url('librarian/reservations.php') ?>" class="row g-2 align-items-center">
            <div class="col-md-7">
                <div class="input-group">
                    <span class="input-group-text bg-light"><i class="bi bi-search"></i></span>
                    <input type="text" name="search" class="form-control" placeholder="Search by Student Name, ID, Book Title, or Reservation ID..." value="<?= escape($search) ?>">
                </div>
            </div>
            <div class="col-md-3">
                <select name="status" class="form-select">
                    <option value="">All Reservation Statuses</option>
                    <option value="Pending" <?= $statusFilter === 'Pending' ? 'selected' : '' ?>>Pending (In Queue)</option>
                    <option value="Available" <?= $statusFilter === 'Available' ? 'selected' : '' ?>>Available (Ready for Pickup)</option>
                    <option value="Completed" <?= $statusFilter === 'Completed' ? 'selected' : '' ?>>Completed</option>
                    <option value="Cancelled" <?= $statusFilter === 'Cancelled' ? 'selected' : '' ?>>Cancelled</option>
                </select>
            </div>
            <div class="col-md-2 d-flex gap-1">
                <button type="submit" class="btn btn-teal w-100">
                    <i class="bi bi-funnel me-1"></i> Filter
                </button>
                <?php if (!empty($search) || !empty($statusFilter)): ?>
                    <a href="<?= url('librarian/reservations.php') ?>" class="btn btn-outline-secondary" title="Reset Filters">
                        <i class="bi bi-arrow-counterclockwise"></i>
                    </a>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>

<!-- Reservations Table -->
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span>Reservation Records (<?= count($reservations) ?> total)</span>
        <input type="text" class="form-control form-control-sm w-auto" placeholder="Filter rows..." data-table-search="reservationsTable">
    </div>
    <div class="table-responsive">
        <table class="table table-custom align-middle" id="reservationsTable">
            <thead>
                <tr>
                    <th style="width: 70px;">ID</th>
                    <th>Book Details</th>
                    <th>Reserved For (Student)</th>
                    <th>Reserved At</th>
                    <th class="text-center">Reservation Status</th>
                    <th class="text-center">Book Status</th>
                    <th class="text-end" style="width: 200px;">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($reservations)): ?>
                    <tr>
                        <td colspan="7" class="text-center py-4 text-muted">
                            <i class="bi bi-bookmark-x fs-2 d-block mb-2"></i>
                            No book reservations found.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($reservations as $res): ?>
                        <tr>
                            <td class="fw-bold text-muted">#<?= $res['reservation_id'] ?></td>
                            <td>
                                <div class="fw-semibold text-dark"><?= escape($res['book_title']) ?></div>
                                <div class="small text-muted">By <?= escape($res['author']) ?> &bull; Book ID #<?= $res['book_id'] ?></div>
                            </td>
                            <td>
                                <div class="fw-medium text-dark"><?= escape($res['member_name']) ?></div>
                                <code class="small"><?= escape($res['student_id']) ?></code>
                            </td>
                            <td><small><?= format_date($res['reserved_at'], true) ?></small></td>
                            <td class="text-center"><?= badge_status($res['status']) ?></td>
                            <td class="text-center"><?= badge_status($res['book_status']) ?></td>
                            <td class="text-end">
                                <?php if ($res['status'] === 'Available'): ?>
                                    <!-- Shortcut to Issue this reserved book to the student -->
                                    <form method="POST" action="<?= url('librarian/reservations.php') ?>" class="d-inline">
                                        <?= csrf_input() ?>
                                        <input type="hidden" name="action" value="update_status">
                                        <input type="hidden" name="reservation_id" value="<?= $res['reservation_id'] ?>">
                                        <input type="hidden" name="status" value="Completed">
                                        <button type="submit" class="btn btn-sm btn-success py-1 px-2" title="Mark as Completed" onclick="return confirm('Mark this reservation as Completed?');">
                                            <i class="bi bi-check2"></i> Complete
                                        </button>
                                    </form>
                                <?php elseif ($res['status'] === 'Pending'): ?>
                                    <form method="POST" action="<?= url('librarian/reservations.php') ?>" class="d-inline">
                                        <?= csrf_input() ?>
                                        <input type="hidden" name="action" value="update_status">
                                        <input type="hidden" name="reservation_id" value="<?= $res['reservation_id'] ?>">
                                        <input type="hidden" name="status" value="Available">
                                        <button type="submit" class="btn btn-sm btn-teal py-1 px-2" title="Mark Available for Pickup">
                                            <i class="bi bi-bell-fill"></i> Ready
                                        </button>
                                    </form>
                                    <form method="POST" action="<?= url('librarian/reservations.php') ?>" class="d-inline">
                                        <?= csrf_input() ?>
                                        <input type="hidden" name="action" value="update_status">
                                        <input type="hidden" name="reservation_id" value="<?= $res['reservation_id'] ?>">
                                        <input type="hidden" name="status" value="Cancelled">
                                        <button type="submit" class="btn btn-sm btn-outline-danger py-1 px-2" title="Cancel Reservation" onclick="return confirm('Cancel this reservation?');">
                                            <i class="bi bi-x"></i>
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <span class="text-muted small">Archived</span>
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
