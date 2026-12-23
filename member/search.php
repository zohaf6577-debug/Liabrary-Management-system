<?php
/**
 * Student Catalog Search & UC-03 Reserve Book
 * Library Management System - University of Chakwal
 * Requirements: FR-05, FR-06, FR-11, Use Case UC-03
 */

$pageTitle = 'Search Catalog & Reserve';
$activeNav = 'search';

require_once __DIR__ . '/../includes/header.php';
require_role(['member']);

$pdo = getDBConnection();
$currentUser = current_user();
$memberId = (int)($currentUser['member_id'] ?? 0);

// Fallback lookup if session member_id is missing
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

// UC-03 Handle Book Reservation POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'reserve') {
        $bookId = (int)($_POST['book_id'] ?? 0);

        if ($bookId <= 0) {
            set_flash('danger', 'Error: Invalid book selected.');
            redirect('member/search.php');
        }

        // 7 & 8. Check book existence and status
        $bookStmt = $pdo->prepare("SELECT book_id, title, status FROM books WHERE book_id = ?");
        $bookStmt->execute([$bookId]);
        $book = $bookStmt->fetch();

        if (!$book) {
            set_flash('danger', 'Error: The requested book does not exist.');
            redirect('member/search.php');
        }

        // 8a. If book is available, reservation is unnecessary
        if ($book['status'] === 'Available') {
            set_flash('warning', 'Notice: Reservation is unnecessary under the current reservation policy. "' . escape($book['title']) . '" is currently Available on the library shelves. You may borrow it directly at the circulation desk.');
            redirect('member/search.php');
        }

        // 10a. Duplicate reservation check: prevent reserving the same book twice if currently active
        $dupStmt = $pdo->prepare("
            SELECT reservation_id, status 
            FROM reservations 
            WHERE book_id = ? AND member_id = ? AND status IN ('Pending', 'Available')
        ");
        $dupStmt->execute([$bookId, $memberId]);
        $existingReservation = $dupStmt->fetch();

        if ($existingReservation) {
            set_flash('danger', 'Duplicate reservation blocked: You already have an active reservation (Status: ' . escape($existingReservation['status']) . ') for "' . escape($book['title']) . '".');
            redirect('member/search.php');
        }

        // 10. Record reservation details
        try {
            $stmt = $pdo->prepare("
                INSERT INTO reservations (book_id, member_id, reserved_at, status)
                VALUES (?, ?, NOW(), 'Pending')
            ");
            $stmt->execute([$bookId, $memberId]);

            // 11. Success confirmation
            set_flash('success', 'Success: Your reservation for "' . escape($book['title']) . '" has been placed! You will be notified when the book is returned and placed on hold for you.');
            redirect('member/reservations.php');
        } catch (Exception $e) {
            set_flash('danger', 'Failed to place reservation: ' . $e->getMessage());
            redirect('member/search.php');
        }
    }
}

// Search and filter parameters
$search = trim($_GET['search'] ?? '');
$categoryFilter = trim($_GET['category'] ?? '');
$statusFilter = trim($_GET['status'] ?? '');

$sql = "SELECT * FROM books WHERE 1=1";
$params = [];

if (!empty($search)) {
    $sql .= " AND (title LIKE ? OR author LIKE ? OR category LIKE ? OR isbn LIKE ? OR book_id = ?)";
    $like = "%$search%";
    $num = is_numeric($search) ? (int)$search : 0;
    $params = array_merge($params, [$like, $like, $like, $like, $num]);
}

if (!empty($categoryFilter)) {
    $sql .= " AND category = ?";
    $params[] = $categoryFilter;
}

if (!empty($statusFilter)) {
    $sql .= " AND status = ?";
    $params[] = $statusFilter;
}

$sql .= " ORDER BY status = 'Available' DESC, title ASC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$books = $stmt->fetchAll();

// Fetch member's current active reservations to easily highlight reserved books
$myActiveResStmt = $pdo->prepare("
    SELECT book_id, status 
    FROM reservations 
    WHERE member_id = ? AND status IN ('Pending', 'Available')
");
$myActiveResStmt->execute([$memberId]);
$myActiveResMap = $myActiveResStmt->fetchAll(PDO::FETCH_KEY_PAIR);

// Distinct categories
$categories = $pdo->query("SELECT DISTINCT category FROM books ORDER BY category ASC")->fetchAll(PDO::FETCH_COLUMN);
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h3 class="mb-1">Search Catalog &amp; Book Availability</h3>
        <p class="text-muted small mb-0">Search books across departments, verify shelf availability, and place hold reservations</p>
    </div>
    <div>
        <a href="<?= url('member/reservations.php') ?>" class="btn btn-outline-teal">
            <i class="bi bi-bookmark-check-fill me-1"></i> View My Reservations
        </a>
    </div>
</div>

<!-- Search & Filter Card -->
<div class="card mb-4 shadow-sm">
    <div class="card-body">
        <form method="GET" action="<?= url('member/search.php') ?>" class="row g-2 align-items-center">
            <div class="col-md-5">
                <div class="input-group">
                    <span class="input-group-text bg-light"><i class="bi bi-search"></i></span>
                    <input type="text" name="search" class="form-control" placeholder="Search by Book Title, Author, ISBN, or Book ID..." value="<?= escape($search) ?>" autofocus>
                </div>
            </div>
            <div class="col-md-3">
                <select name="category" class="form-select">
                    <option value="">All Categories</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= escape($cat) ?>" <?= $categoryFilter === $cat ? 'selected' : '' ?>><?= escape($cat) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <select name="status" class="form-select">
                    <option value="">All Availability</option>
                    <option value="Available" <?= $statusFilter === 'Available' ? 'selected' : '' ?>>Available (On Shelf)</option>
                    <option value="Issued" <?= $statusFilter === 'Issued' ? 'selected' : '' ?>>Issued (Borrowed)</option>
                    <option value="Reserved" <?= $statusFilter === 'Reserved' ? 'selected' : '' ?>>Reserved (On Hold)</option>
                </select>
            </div>
            <div class="col-md-2 d-flex gap-1">
                <button type="submit" class="btn btn-teal w-100">
                    <i class="bi bi-funnel me-1"></i> Search
                </button>
                <?php if (!empty($search) || !empty($categoryFilter) || !empty($statusFilter)): ?>
                    <a href="<?= url('member/search.php') ?>" class="btn btn-outline-secondary" title="Reset Search">
                        <i class="bi bi-arrow-counterclockwise"></i>
                    </a>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>

<!-- Books Results -->
<div class="card shadow-sm">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span>Catalog Results (<?= count($books) ?> books found)</span>
        <input type="text" class="form-control form-control-sm w-auto" placeholder="Quick filter..." data-table-search="catalogTable">
    </div>
    <div class="table-responsive">
        <table class="table table-custom align-middle" id="catalogTable">
            <thead>
                <tr>
                    <th style="width: 70px;">ID</th>
                    <th>Title &amp; Author</th>
                    <th>Category</th>
                    <th>ISBN</th>
                    <th class="text-center">Availability</th>
                    <th class="text-end" style="width: 170px;">Reservation</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($books)): ?>
                    <!-- 5a. If no matching book is found -->
                    <tr>
                        <td colspan="6" class="text-center py-5 text-muted">
                            <i class="bi bi-search fs-2 d-block mb-2 text-muted"></i>
                            <strong>No books found matching your query.</strong><br>
                            <span class="small">Try searching by partial title, author surname, or browse all categories.</span>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($books as $book): ?>
                        <?php 
                            $isReservedByMe = isset($myActiveResMap[$book['book_id']]);
                        ?>
                        <tr>
                            <td class="fw-bold text-muted">#<?= $book['book_id'] ?></td>
                            <td>
                                <div class="fw-semibold text-dark"><?= escape($book['title']) ?></div>
                                <div class="text-muted small"><i class="bi bi-pen me-1"></i><?= escape($book['author']) ?></div>
                            </td>
                            <td><span class="badge bg-light text-dark border"><?= escape($book['category']) ?></span></td>
                            <td><code class="small"><?= escape($book['isbn'] ?? 'N/A') ?></code></td>
                            <td class="text-center">
                                <?= badge_status($book['status']) ?>
                            </td>
                            <td class="text-end">
                                <?php if ($isReservedByMe): ?>
                                    <span class="badge bg-teal-soft text-teal border border-teal fw-semibold">
                                        <i class="bi bi-check2-circle me-1"></i> You Reserved
                                    </span>
                                <?php elseif ($book['status'] === 'Available'): ?>
                                    <!-- 8a: Available, reservation unnecessary -->
                                    <button type="button" class="btn btn-sm btn-outline-success py-1 px-2" data-bs-toggle="modal" data-bs-target="#availNoticeModal<?= $book['book_id'] ?>" title="Check status">
                                        <i class="bi bi-check-circle me-1"></i> In Stock
                                    </button>
                                <?php else: ?>
                                    <!-- 9: Unavailable, allow reservation -->
                                    <button type="button" class="btn btn-sm btn-teal py-1 px-2" data-bs-toggle="modal" data-bs-target="#reserveModal<?= $book['book_id'] ?>" title="Reserve Book">
                                        <i class="bi bi-bookmark-plus me-1"></i> Reserve
                                    </button>
                                <?php endif; ?>
                            </td>
                        </tr>

                        <!-- Modal for Available Book (Reservation Unnecessary Notice) -->
                        <div class="modal fade" id="availNoticeModal<?= $book['book_id'] ?>" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog">
                                <div class="modal-content">
                                    <div class="modal-header bg-success-subtle">
                                        <h5 class="modal-title text-success"><i class="bi bi-check-circle-fill me-2"></i>Book In Stock</h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                    </div>
                                    <div class="modal-body">
                                        <h6 class="fw-bold"><?= escape($book['title']) ?></h6>
                                        <p class="text-muted small">Author: <?= escape($book['author']) ?> &bull; Book ID #<?= $book['book_id'] ?></p>
                                        <div class="alert alert-info py-2 small mb-0">
                                            <i class="bi bi-info-circle-fill me-1"></i> <strong>Reservation Unnecessary:</strong> This book is currently Available on the library shelves. Please visit the circulation desk to borrow it directly.
                                        </div>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Modal for Reserve Book Action -->
                        <div class="modal fade" id="reserveModal<?= $book['book_id'] ?>" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog">
                                <div class="modal-content">
                                    <form method="POST" action="<?= url('member/search.php') ?>">
                                        <?= csrf_input() ?>
                                        <input type="hidden" name="action" value="reserve">
                                        <input type="hidden" name="book_id" value="<?= $book['book_id'] ?>">

                                        <div class="modal-header bg-teal-soft">
                                            <h5 class="modal-title text-teal"><i class="bi bi-bookmark-plus-fill me-2"></i>UC-03: Reserve Book</h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                        </div>
                                        <div class="modal-body">
                                            <p>This book is currently <strong><?= escape($book['status']) ?></strong>. You can place a hold reservation to reserve the next available copy.</p>
                                            <div class="p-3 bg-light rounded border mb-3">
                                                <div class="fw-bold"><?= escape($book['title']) ?></div>
                                                <div class="small text-muted">Author: <?= escape($book['author']) ?></div>
                                                <div class="small text-muted">Book ID: #<?= $book['book_id'] ?> | Category: <?= escape($book['category']) ?></div>
                                            </div>
                                            <div class="small text-muted">
                                                <i class="bi bi-shield-check text-success me-1"></i> As soon as this book is returned, it will be placed on hold for you to pick up at the library desk.
                                            </div>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                            <button type="submit" class="btn btn-teal"><i class="bi bi-check2 me-1"></i> Confirm Reservation</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>

                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
