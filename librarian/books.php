<?php
/**
 * Book Management Module
 * Library Management System - University of Chakwal
 * Requirements: FR-03, FR-05, FR-06
 */

$pageTitle = 'Book Management';
$activeNav = 'books';

require_once __DIR__ . '/../includes/header.php';
require_role(['admin', 'librarian']);

$pdo = getDBConnection();
$errors = [];

// Handle POST actions: Add, Edit, Delete
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $title    = trim($_POST['title'] ?? '');
        $author   = trim($_POST['author'] ?? '');
        $category = trim($_POST['category'] ?? '');
        $isbn     = trim($_POST['isbn'] ?? '');
        $copies   = (int)($_POST['copies'] ?? 1);
        $status   = in_array($_POST['status'] ?? '', ['Available', 'Issued', 'Reserved']) ? $_POST['status'] : 'Available';

        if (empty($title) || empty($author) || empty($category)) {
            set_flash('danger', 'Title, Author, and Category are required.');
        } elseif ($copies < 1) {
            set_flash('danger', 'Number of copies must be at least 1.');
        } else {
            // Check ISBN duplicate if provided
            if (!empty($isbn)) {
                $checkStmt = $pdo->prepare("SELECT book_id FROM books WHERE isbn = ?");
                $checkStmt->execute([$isbn]);
                if ($checkStmt->fetch()) {
                    set_flash('danger', 'A book with ISBN ' . escape($isbn) . ' already exists.');
                    redirect('librarian/books.php');
                }
            }

            $stmt = $pdo->prepare("
                INSERT INTO books (title, author, category, isbn, copies, status)
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([$title, $author, $category, !empty($isbn) ? $isbn : null, $copies, $status]);
            set_flash('success', 'Book "' . escape($title) . '" has been added successfully.');
            redirect('librarian/books.php');
        }
    } elseif ($action === 'edit') {
        $bookId   = (int)($_POST['book_id'] ?? 0);
        $title    = trim($_POST['title'] ?? '');
        $author   = trim($_POST['author'] ?? '');
        $category = trim($_POST['category'] ?? '');
        $isbn     = trim($_POST['isbn'] ?? '');
        $copies   = (int)($_POST['copies'] ?? 1);
        $status   = in_array($_POST['status'] ?? '', ['Available', 'Issued', 'Reserved']) ? $_POST['status'] : 'Available';

        if ($bookId <= 0 || empty($title) || empty($author) || empty($category)) {
            set_flash('danger', 'Invalid book details provided.');
        } elseif ($copies < 1) {
            set_flash('danger', 'Number of copies must be at least 1.');
        } else {
            // Check ISBN collision
            if (!empty($isbn)) {
                $checkStmt = $pdo->prepare("SELECT book_id FROM books WHERE isbn = ? AND book_id != ?");
                $checkStmt->execute([$isbn, $bookId]);
                if ($checkStmt->fetch()) {
                    set_flash('danger', 'Another book is already registered with ISBN ' . escape($isbn) . '.');
                    redirect('librarian/books.php');
                }
            }

            $stmt = $pdo->prepare("
                UPDATE books 
                SET title = ?, author = ?, category = ?, isbn = ?, copies = ?, status = ?
                WHERE book_id = ?
            ");
            $stmt->execute([$title, $author, $category, !empty($isbn) ? $isbn : null, $copies, $status, $bookId]);
            set_flash('success', 'Book details updated successfully.');
            redirect('librarian/books.php');
        }
    } elseif ($action === 'delete') {
        $bookId = (int)($_POST['book_id'] ?? 0);

        if ($bookId > 0) {
            // Business Rule: A book with an active issue cannot be deleted.
            $issueCheck = $pdo->prepare("SELECT issue_id FROM issues WHERE book_id = ? AND status IN ('Issued', 'Overdue')");
            $issueCheck->execute([$bookId]);
            if ($issueCheck->fetch()) {
                set_flash('danger', 'Cannot delete book: This book is currently issued or overdue. It must be returned first.');
            } else {
                $delStmt = $pdo->prepare("DELETE FROM books WHERE book_id = ?");
                $delStmt->execute([$bookId]);
                set_flash('success', 'Book record was deleted.');
            }
        }
        redirect('librarian/books.php');
    }
}

// Search and filter query parameters
$search = trim($_GET['search'] ?? '');
$categoryFilter = trim($_GET['category'] ?? '');
$statusFilter = trim($_GET['status'] ?? '');

$sql = "SELECT * FROM books WHERE 1=1";
$params = [];

if (!empty($search)) {
    $sql .= " AND (title LIKE ? OR author LIKE ? OR category LIKE ? OR isbn LIKE ? OR book_id = ?)";
    $like = "%$search%";
    $numericId = is_numeric($search) ? (int)$search : 0;
    $params = array_merge($params, [$like, $like, $like, $like, $numericId]);
}

if (!empty($categoryFilter)) {
    $sql .= " AND category = ?";
    $params[] = $categoryFilter;
}

if (!empty($statusFilter)) {
    $sql .= " AND status = ?";
    $params[] = $statusFilter;
}

$sql .= " ORDER BY book_id DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$books = $stmt->fetchAll();

// Fetch distinct categories for filter dropdown
$catStmt = $pdo->query("SELECT DISTINCT category FROM books ORDER BY category ASC");
$categories = $catStmt->fetchAll(PDO::FETCH_COLUMN);
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h3 class="mb-1">Book Management</h3>
        <p class="text-muted small mb-0">Browse, catalog, edit, and track library book inventory</p>
    </div>
    <div class="d-flex gap-2">
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addBookModal">
            <i class="bi bi-plus-circle me-1"></i> Add New Book
        </button>
    </div>
</div>

<!-- Search & Filter Card -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" action="<?= url('librarian/books.php') ?>" class="row g-2 align-items-center">
            <div class="col-md-5">
                <div class="input-group">
                    <span class="input-group-text bg-light"><i class="bi bi-search"></i></span>
                    <input type="text" name="search" class="form-control" placeholder="Search by Title, Author, Category, ISBN or Book ID..." value="<?= escape($search) ?>">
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
                    <option value="">All Statuses</option>
                    <option value="Available" <?= $statusFilter === 'Available' ? 'selected' : '' ?>>Available</option>
                    <option value="Issued" <?= $statusFilter === 'Issued' ? 'selected' : '' ?>>Issued</option>
                    <option value="Reserved" <?= $statusFilter === 'Reserved' ? 'selected' : '' ?>>Reserved</option>
                </select>
            </div>
            <div class="col-md-2 d-flex gap-1">
                <button type="submit" class="btn btn-teal w-100">
                    <i class="bi bi-funnel me-1"></i> Filter
                </button>
                <?php if (!empty($search) || !empty($categoryFilter) || !empty($statusFilter)): ?>
                    <a href="<?= url('librarian/books.php') ?>" class="btn btn-outline-secondary" title="Reset Filters">
                        <i class="bi bi-arrow-counterclockwise"></i>
                    </a>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>

<!-- Books Table Card -->
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span>Books Inventory (<?= count($books) ?> total)</span>
        <input type="text" class="form-control form-control-sm w-auto" placeholder="Quick filter page..." data-table-search="booksTable">
    </div>
    <div class="table-responsive">
        <table class="table table-custom align-middle" id="booksTable">
            <thead>
                <tr>
                    <th style="width: 70px;">ID</th>
                    <th>Title &amp; Author</th>
                    <th>Category</th>
                    <th>ISBN</th>
                    <th class="text-center">Copies</th>
                    <th class="text-center">Status</th>
                    <th class="text-end" style="width: 140px;">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($books)): ?>
                    <tr>
                        <td colspan="7" class="text-center py-4 text-muted">
                            <i class="bi bi-inbox fs-2 d-block mb-2"></i>
                            No books found matching the specified criteria.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($books as $b): ?>
                        <tr>
                            <td class="fw-bold text-muted">#<?= $b['book_id'] ?></td>
                            <td>
                                <div class="fw-semibold text-dark"><?= escape($b['title']) ?></div>
                                <div class="text-muted small"><i class="bi bi-pen me-1"></i><?= escape($b['author']) ?></div>
                            </td>
                            <td><span class="badge bg-light text-dark border"><?= escape($b['category']) ?></span></td>
                            <td><code class="small"><?= escape($b['isbn'] ?? 'N/A') ?></code></td>
                            <td class="text-center fw-medium"><?= (int)$b['copies'] ?></td>
                            <td class="text-center"><?= badge_status($b['status']) ?></td>
                            <td class="text-end">
                                <button type="button" class="btn btn-sm btn-outline-primary py-1 px-2" data-bs-toggle="modal" data-bs-target="#editBookModal<?= $b['book_id'] ?>" title="Edit Book">
                                    <i class="bi bi-pencil-square"></i>
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-danger py-1 px-2" data-bs-toggle="modal" data-bs-target="#deleteBookModal<?= $b['book_id'] ?>" title="Delete Book">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </td>
                        </tr>

                        <!-- Edit Book Modal -->
                        <div class="modal fade" id="editBookModal<?= $b['book_id'] ?>" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog modal-lg">
                                <div class="modal-content">
                                    <form method="POST" action="<?= url('librarian/books.php') ?>" class="needs-validation" novalidate>
                                        <?= csrf_input() ?>
                                        <input type="hidden" name="action" value="edit">
                                        <input type="hidden" name="book_id" value="<?= $b['book_id'] ?>">

                                        <div class="modal-header">
                                            <h5 class="modal-title"><i class="bi bi-pencil-square text-primary me-2"></i>Edit Book: <?= escape($b['title']) ?></h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                        </div>
                                        <div class="modal-body">
                                            <div class="row g-3">
                                                <div class="col-md-12">
                                                    <label class="form-label small fw-semibold">Book Title *</label>
                                                    <input type="text" name="title" class="form-control" required value="<?= escape($b['title']) ?>">
                                                </div>
                                                <div class="col-md-6">
                                                    <label class="form-label small fw-semibold">Author(s) *</label>
                                                    <input type="text" name="author" class="form-control" required value="<?= escape($b['author']) ?>">
                                                </div>
                                                <div class="col-md-6">
                                                    <label class="form-label small fw-semibold">Category *</label>
                                                    <input type="text" name="category" class="form-control" required value="<?= escape($b['category']) ?>" list="categoryList">
                                                </div>
                                                <div class="col-md-4">
                                                    <label class="form-label small fw-semibold">ISBN</label>
                                                    <input type="text" name="isbn" class="form-control" value="<?= escape($b['isbn'] ?? '') ?>">
                                                </div>
                                                <div class="col-md-4">
                                                    <label class="form-label small fw-semibold">Copies Available</label>
                                                    <input type="number" name="copies" class="form-control" min="1" required value="<?= (int)$b['copies'] ?>">
                                                </div>
                                                <div class="col-md-4">
                                                    <label class="form-label small fw-semibold">Availability Status</label>
                                                    <select name="status" class="form-select">
                                                        <option value="Available" <?= $b['status'] === 'Available' ? 'selected' : '' ?>>Available</option>
                                                        <option value="Issued" <?= $b['status'] === 'Issued' ? 'selected' : '' ?>>Issued</option>
                                                        <option value="Reserved" <?= $b['status'] === 'Reserved' ? 'selected' : '' ?>>Reserved</option>
                                                    </select>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                            <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i> Save Changes</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>

                        <!-- Delete Book Modal -->
                        <div class="modal fade" id="deleteBookModal<?= $b['book_id'] ?>" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog">
                                <div class="modal-content">
                                    <form method="POST" action="<?= url('librarian/books.php') ?>">
                                        <?= csrf_input() ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="book_id" value="<?= $b['book_id'] ?>">

                                        <div class="modal-header bg-light">
                                            <h5 class="modal-title text-danger"><i class="bi bi-exclamation-triangle-fill me-2"></i>Delete Book Record</h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                        </div>
                                        <div class="modal-body">
                                            <p>Are you sure you want to permanently remove this book from the catalog?</p>
                                            <div class="p-3 bg-light rounded border mb-2">
                                                <strong><?= escape($b['title']) ?></strong><br>
                                                <small class="text-muted">By <?= escape($b['author']) ?> &bull; Book ID #<?= $b['book_id'] ?></small>
                                            </div>
                                            <p class="small text-muted mb-0"><i class="bi bi-info-circle me-1"></i> Note: Books with active loans cannot be removed.</p>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                            <button type="submit" class="btn btn-danger"><i class="bi bi-trash me-1"></i> Confirm Delete</button>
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

<!-- Add Book Modal -->
<div class="modal fade" id="addBookModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST" action="<?= url('librarian/books.php') ?>" class="needs-validation" novalidate>
                <?= csrf_input() ?>
                <input type="hidden" name="action" value="add">

                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-plus-circle text-primary me-2"></i>Add New Catalog Book</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-12">
                            <label class="form-label small fw-semibold">Book Title *</label>
                            <input type="text" name="title" class="form-control" placeholder="e.g. Clean Architecture: A Craftsman's Guide" required>
                            <div class="invalid-feedback">Title is required.</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Author(s) *</label>
                            <input type="text" name="author" class="form-control" placeholder="e.g. Robert C. Martin" required>
                            <div class="invalid-feedback">Author is required.</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Category *</label>
                            <input type="text" name="category" class="form-control" placeholder="e.g. Software Engineering" required list="categoryList">
                            <div class="invalid-feedback">Category is required.</div>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">ISBN</label>
                            <input type="text" name="isbn" class="form-control" placeholder="e.g. 978-0134494166">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Number of Copies *</label>
                            <input type="number" name="copies" class="form-control" min="1" value="1" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Initial Status</label>
                            <select name="status" class="form-select">
                                <option value="Available" selected>Available</option>
                                <option value="Issued">Issued</option>
                                <option value="Reserved">Reserved</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i> Add Book Record</button>
                </div>
            </form>
        </div>
    </div>
</div>

<datalist id="categoryList">
    <?php foreach ($categories as $cat): ?>
        <option value="<?= escape($cat) ?>">
    <?php endforeach; ?>
</datalist>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
