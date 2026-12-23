<?php
/**
 * Member Reservations Management
 * Library Management System - University of Chakwal
 * Requirement: FR-11, FR-12
 */

$pageTitle = 'My Book Reservations';
$activeNav = 'reservations';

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

// Handle Cancel Reservation POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'cancel') {
        $resId = (int)($_POST['reservation_id'] ?? 0);

        if ($resId > 0) {
            // Verify reservation belongs to this student and is Pending
            $stmt = $pdo->prepare("
                SELECT r.book_id, r.status 
                FROM reservations r 
                WHERE r.reservation_id = ? AND r.member_id = ?
            ");
            $stmt->execute([$resId, $memberId]);
            $res = $stmt->fetch();

            if ($res && in_array($res['status'], ['Pending', 'Available'])) {
                try {
                    $pdo->beginTransaction();

                    $cancelStmt = $pdo->prepare("UPDATE reservations SET status = 'Cancelled' WHERE reservation_id = ?");
                    $cancelStmt->execute([$resId]);

                    // If it was marked Available, release the book back to Available if no other active reservation
                    if ($res['status'] === 'Available') {
                        $otherCheck = $pdo->prepare("
                            SELECT reservation_id FROM reservations 
                            WHERE book_id = ? AND status = 'Available' AND reservation_id != ?
                        ");
                        $otherCheck->execute([$res['book_id'], $resId]);
                        if (!$otherCheck->fetch()) {
                            $updateBook = $pdo->prepare("UPDATE books SET status = 'Available' WHERE book_id = ?");
                            $updateBook->execute([$res['book_id']]);
                        }
                    }

                    $pdo->commit();
                    set_flash('success', 'Your reservation #' . $resId . ' has been cancelled.');
                } catch (Exception $e) {
                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }
                    set_flash('danger', 'Failed to cancel reservation: ' . $e->getMessage());
                }
            } else {
                set_flash('danger', 'Reservation cannot be cancelled or was not found.');
            }
        }
        redirect('member/reservations.php');
    }
}

// Fetch member reservations
$stmt = $pdo->prepare("
    SELECT r.*, b.book_id, b.title AS book_title, b.author, b.category, b.isbn, b.status AS book_status
    FROM reservations r
    JOIN books b ON r.book_id = b.book_id
    WHERE r.member_id = ?
    ORDER BY r.status = 'Available' DESC, r.status = 'Pending' DESC, r.reserved_at DESC
");
$stmt->execute([$memberId]);
$myReservations = $stmt->fetchAll();
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h3 class="mb-1">My Book Reservations</h3>
        <p class="text-muted small mb-0">Track your reserved library books and pickup notifications</p>
    </div>
    <div>
        <a href="<?= url('member/search.php') ?>" class="btn btn-primary">
            <i class="bi bi-search me-1"></i> Browse Books to Reserve
        </a>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span class="fw-bold">My Reservation Records (<?= count($myReservations) ?> total)</span>
        <input type="text" class="form-control form-control-sm w-auto" placeholder="Filter..." data-table-search="myResTable">
    </div>
    <div class="table-responsive">
        <table class="table table-custom align-middle" id="myResTable">
            <thead>
                <tr>
                    <th style="width: 70px;">ID</th>
                    <th>Book Details</th>
                    <th>Date Placed</th>
                    <th class="text-center">Reservation Status</th>
                    <th>Pickup Guidance</th>
                    <th class="text-end" style="width: 140px;">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($myReservations)): ?>
                    <tr>
                        <td colspan="6" class="text-center py-5 text-muted">
                            <i class="bi bi-bookmark-plus fs-2 d-block mb-2 text-muted"></i>
                            You have not reserved any books yet.<br>
                            <a href="<?= url('member/search.php') ?>" class="btn btn-sm btn-outline-teal mt-2">Explore the Library Catalog</a>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($myReservations as $res): ?>
                        <tr>
                            <td class="fw-bold text-muted">#<?= $res['reservation_id'] ?></td>
                            <td>
                                <div class="fw-semibold text-dark"><?= escape($res['book_title']) ?></div>
                                <div class="small text-muted">By <?= escape($res['author']) ?> &bull; <?= escape($res['category']) ?></div>
                            </td>
                            <td><small><?= format_date($res['reserved_at'], true) ?></small></td>
                            <td class="text-center"><?= badge_status($res['status']) ?></td>
                            <td>
                                <?php if ($res['status'] === 'Available'): ?>
                                    <span class="text-success small fw-bold">
                                        <i class="bi bi-check-circle-fill me-1"></i> Ready at Desk! Collect within 48 hours.
                                    </span>
                                <?php elseif ($res['status'] === 'Pending'): ?>
                                    <span class="text-muted small">
                                        <i class="bi bi-hourglass me-1"></i> Waiting for current borrower to return.
                                    </span>
                                <?php elseif ($res['status'] === 'Completed'): ?>
                                    <span class="text-muted small"><i class="bi bi-check2-all me-1"></i> Successfully issued.</span>
                                <?php else: ?>
                                    <span class="text-muted small"><i class="bi bi-x me-1"></i> Cancelled</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end">
                                <?php if (in_array($res['status'], ['Pending', 'Available'])): ?>
                                    <form method="POST" action="<?= url('member/reservations.php') ?>" class="d-inline">
                                        <?= csrf_input() ?>
                                        <input type="hidden" name="action" value="cancel">
                                        <input type="hidden" name="reservation_id" value="<?= $res['reservation_id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger py-1 px-2" onclick="return confirm('Cancel this reservation for <?= escape($res['book_title']) ?>?');">
                                            <i class="bi bi-x-circle me-1"></i> Cancel
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <span class="text-muted small">—</span>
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
