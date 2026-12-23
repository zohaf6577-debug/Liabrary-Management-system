<?php
ob_start();
/**
 * User & Role Management Module
 * Library Management System - University of Chakwal
 * Requirements: FR-01, FR-02
 */

$pageTitle = 'User Management';
$activeNav = 'users';

require_once __DIR__ . '/../includes/header.php';
require_role(['admin']);

$pdo = getDBConnection();

// Process POST actions: Add User, Edit User, Reset Password
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $username = trim($_POST['username'] ?? '');
        $email    = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $role     = in_array($_POST['role'] ?? '', ['admin', 'librarian', 'member']) ? $_POST['role'] : 'member';
        $status   = in_array($_POST['status'] ?? '', ['Active', 'Inactive']) ? $_POST['status'] : 'Active';

        if (empty($username) || empty($email) || empty($password)) {
            set_flash('danger', 'Username, email, and password are required.');
        } else {
            // Check uniqueness
            $checkStmt = $pdo->prepare("SELECT user_id FROM users WHERE username = ? OR email = ?");
            $checkStmt->execute([$username, $email]);
            if ($checkStmt->fetch()) {
                set_flash('danger', 'Username or email already exists.');
                redirect('admin/users.php');
            }

            try {
                $pdo->beginTransaction();

                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("
                    INSERT INTO users (username, email, password_hash, role, status)
                    VALUES (?, ?, ?, ?, ?)
                ");
                $stmt->execute([$username, $email, $hash, $role, $status]);
                $userId = (int)$pdo->lastInsertId();

                // If member, create member entry
                if ($role === 'member') {
                    $fullName  = trim($_POST['full_name'] ?? $username);
                    $studentId = trim($_POST['student_id'] ?? ('UOC-' . strtoupper(substr(md5(uniqid()), 0, 8))));
                    $contact   = trim($_POST['contact'] ?? '+92 300 0000000');
                    $address   = trim($_POST['address'] ?? 'University Campus');

                    $memStmt = $pdo->prepare("
                        INSERT INTO members (user_id, student_id, full_name, contact, address, join_date, status)
                        VALUES (?, ?, ?, ?, ?, CURRENT_DATE(), ?)
                    ");
                    $memStmt->execute([$userId, $studentId, $fullName, $contact, $address, $status]);
                }

                $pdo->commit();
                set_flash('success', 'User account @' . escape($username) . ' (' . ucfirst($role) . ') created successfully.');
            } catch (Exception $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                set_flash('danger', 'Failed to create user: ' . $e->getMessage());
            }

            redirect('admin/users.php');
        }
    } elseif ($action === 'edit') {
        $userId = (int)($_POST['user_id'] ?? 0);
        $email  = trim($_POST['email'] ?? '');
        $role   = in_array($_POST['role'] ?? '', ['admin', 'librarian', 'member']) ? $_POST['role'] : 'member';
        $status = in_array($_POST['status'] ?? '', ['Active', 'Inactive']) ? $_POST['status'] : 'Active';

        if ($userId <= 0 || empty($email)) {
            set_flash('danger', 'Invalid user details.');
        } else {
            // Check email uniqueness for other users
            $check = $pdo->prepare("SELECT user_id FROM users WHERE email = ? AND user_id != ?");
            $check->execute([$email, $userId]);
            if ($check->fetch()) {
                set_flash('danger', 'Email is already used by another account.');
                redirect('admin/users.php');
            }

            $stmt = $pdo->prepare("UPDATE users SET email = ?, role = ?, status = ? WHERE user_id = ?");
            $stmt->execute([$email, $role, $status, $userId]);

            // Sync status to members table if member
            $syncMem = $pdo->prepare("UPDATE members SET status = ? WHERE user_id = ?");
            $syncMem->execute([$status, $userId]);

            set_flash('success', 'User details updated successfully.');
            redirect('admin/users.php');
        }
    } elseif ($action === 'reset_password') {
        $userId      = (int)($_POST['user_id'] ?? 0);
        $newPassword = $_POST['new_password'] ?? '';

        if ($userId <= 0 || strlen($newPassword) < 6) {
            set_flash('danger', 'Password must be at least 6 characters.');
        } else {
            $hash = password_hash($newPassword, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE users SET password_hash = ? WHERE user_id = ?");
            $stmt->execute([$hash, $userId]);

            set_flash('success', 'Password reset successfully.');
        }
        redirect('admin/users.php');
    }
}

// Search & filter
$search = trim($_GET['search'] ?? '');
$roleFilter = trim($_GET['role'] ?? '');

$sql = "
    SELECT u.*, m.member_id, m.student_id, m.full_name
    FROM users u
    LEFT JOIN members m ON u.user_id = m.user_id
    WHERE 1=1
";
$params = [];

if (!empty($search)) {
    $sql .= " AND (u.username LIKE ? OR u.email LIKE ? OR m.full_name LIKE ? OR m.student_id LIKE ? OR u.user_id = ?)";
    $like = "%$search%";
    $num = is_numeric($search) ? (int)$search : 0;
    $params = array_merge($params, [$like, $like, $like, $like, $num]);
}

if (!empty($roleFilter)) {
    $sql .= " AND u.role = ?";
    $params[] = $roleFilter;
}

$sql .= " ORDER BY u.user_id ASC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$users = $stmt->fetchAll();
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h3 class="mb-1">User &amp; Access Control (RBAC)</h3>
        <p class="text-muted small mb-0">Manage system administrators, librarian credentials, and student accounts</p>
    </div>
    <div>
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addUserModal">
            <i class="bi bi-person-plus-fill me-1"></i> Add New System User
        </button>
    </div>
</div>

<!-- Search & Filter Card -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" action="<?= url('admin/users.php') ?>" class="row g-2 align-items-center">
            <div class="col-md-7">
                <div class="input-group">
                    <span class="input-group-text bg-light"><i class="bi bi-search"></i></span>
                    <input type="text" name="search" class="form-control" placeholder="Search by Username, Email, Student ID, or Name..." value="<?= escape($search) ?>">
                </div>
            </div>
            <div class="col-md-3">
                <select name="role" class="form-select">
                    <option value="">All Roles</option>
                    <option value="admin" <?= $roleFilter === 'admin' ? 'selected' : '' ?>>Administrator</option>
                    <option value="librarian" <?= $roleFilter === 'librarian' ? 'selected' : '' ?>>Librarian</option>
                    <option value="member" <?= $roleFilter === 'member' ? 'selected' : '' ?>>Member (Student)</option>
                </select>
            </div>
            <div class="col-md-2 d-flex gap-1">
                <button type="submit" class="btn btn-teal w-100">
                    <i class="bi bi-funnel me-1"></i> Filter
                </button>
                <?php if (!empty($search) || !empty($roleFilter)): ?>
                    <a href="<?= url('admin/users.php') ?>" class="btn btn-outline-secondary" title="Reset Filters">
                        <i class="bi bi-arrow-counterclockwise"></i>
                    </a>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>

<!-- Users Table -->
<div class="card shadow-sm">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span class="fw-bold">All User Accounts (<?= count($users) ?> total)</span>
        <input type="text" class="form-control form-control-sm w-auto" placeholder="Filter rows..." data-table-search="usersTable">
    </div>
    <div class="table-responsive">
        <table class="table table-custom align-middle" id="usersTable">
            <thead>
                <tr>
                    <th style="width: 70px;">ID</th>
                    <th>User Profile</th>
                    <th>Email Address</th>
                    <th class="text-center">Assigned Role</th>
                    <th class="text-center">Status</th>
                    <th>Registered</th>
                    <th class="text-end" style="width: 150px;">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $u): ?>
                    <tr>
                        <td class="fw-bold text-muted">#<?= $u['user_id'] ?></td>
                        <td>
                            <div class="fw-semibold text-dark"><?= escape($u['username']) ?></div>
                            <?php if (!empty($u['full_name'])): ?>
                                <small class="text-muted"><?= escape($u['full_name']) ?> &bull; <code><?= escape($u['student_id']) ?></code></small>
                            <?php endif; ?>
                        </td>
                        <td><small><?= escape($u['email']) ?></small></td>
                        <td class="text-center">
                            <span class="badge <?= $u['role'] === 'admin' ? 'bg-danger' : ($u['role'] === 'librarian' ? 'bg-teal text-white' : 'bg-primary') ?> px-2.5 py-1">
                                <?= ucfirst($u['role']) ?>
                            </span>
                        </td>
                        <td class="text-center"><?= badge_status($u['status']) ?></td>
                        <td><small><?= format_date($u['created_at']) ?></small></td>
                        <td class="text-end">
                            <button type="button" class="btn btn-sm btn-outline-primary py-1 px-2" data-bs-toggle="modal" data-bs-target="#editUserModal<?= $u['user_id'] ?>" title="Edit User">
                                <i class="bi bi-pencil-square"></i>
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-warning py-1 px-2" data-bs-toggle="modal" data-bs-target="#resetPassModal<?= $u['user_id'] ?>" title="Reset Password">
                                <i class="bi bi-key-fill"></i>
                            </button>
                        </td>
                    </tr>

                    <!-- Edit User Modal -->
                    <div class="modal fade" id="editUserModal<?= $u['user_id'] ?>" tabindex="-1" aria-hidden="true">
                        <div class="modal-dialog">
                            <div class="modal-content">
                                <form method="POST" action="<?= url('admin/users.php') ?>">
                                    <?= csrf_input() ?>
                                    <input type="hidden" name="action" value="edit">
                                    <input type="hidden" name="user_id" value="<?= $u['user_id'] ?>">

                                    <div class="modal-header">
                                        <h5 class="modal-title"><i class="bi bi-pencil-square text-primary me-2"></i>Edit User: <?= escape($u['username']) ?></h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                    </div>
                                    <div class="modal-body">
                                        <div class="mb-3">
                                            <label class="form-label small fw-semibold">Email Address *</label>
                                            <input type="email" name="email" class="form-control" required value="<?= escape($u['email']) ?>">
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label small fw-semibold">Assigned Role *</label>
                                            <select name="role" class="form-select">
                                                <option value="admin" <?= $u['role'] === 'admin' ? 'selected' : '' ?>>Administrator</option>
                                                <option value="librarian" <?= $u['role'] === 'librarian' ? 'selected' : '' ?>>Librarian</option>
                                                <option value="member" <?= $u['role'] === 'member' ? 'selected' : '' ?>>Member (Student)</option>
                                            </select>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label small fw-semibold">Status *</label>
                                            <select name="status" class="form-select">
                                                <option value="Active" <?= $u['status'] === 'Active' ? 'selected' : '' ?>>Active</option>
                                                <option value="Inactive" <?= $u['status'] === 'Inactive' ? 'selected' : '' ?>>Inactive (Blocked)</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                        <button type="submit" class="btn btn-primary">Save Changes</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>

                    <!-- Reset Password Modal -->
                    <div class="modal fade" id="resetPassModal<?= $u['user_id'] ?>" tabindex="-1" aria-hidden="true">
                        <div class="modal-dialog">
                            <div class="modal-content">
                                <form method="POST" action="<?= url('admin/users.php') ?>">
                                    <?= csrf_input() ?>
                                    <input type="hidden" name="action" value="reset_password">
                                    <input type="hidden" name="user_id" value="<?= $u['user_id'] ?>">

                                    <div class="modal-header bg-warning-subtle">
                                        <h5 class="modal-title text-warning-emphasis"><i class="bi bi-key-fill me-2"></i>Reset Password: <?= escape($u['username']) ?></h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                    </div>
                                    <div class="modal-body">
                                        <div class="mb-3">
                                            <label class="form-label small fw-semibold">New Password *</label>
                                            <input type="password" name="new_password" class="form-control" required minlength="6" placeholder="Enter new password (min 6 characters)">
                                        </div>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                        <button type="submit" class="btn btn-warning fw-semibold">Update Password</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>

                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Add User Modal -->
<div class="modal fade" id="addUserModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST" action="<?= url('admin/users.php') ?>" class="needs-validation" novalidate>
                <?= csrf_input() ?>
                <input type="hidden" name="action" value="add">

                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-person-plus text-primary me-2"></i>Create New System User</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Username *</label>
                            <input type="text" name="username" class="form-control" required placeholder="e.g. jdoe">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Email Address *</label>
                            <input type="email" name="email" class="form-control" required placeholder="e.g. jdoe@uoc.edu.pk">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Initial Password *</label>
                            <input type="password" name="password" class="form-control" required minlength="6" placeholder="At least 6 characters">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Role *</label>
                            <select name="role" class="form-select" id="roleSelector">
                                <option value="librarian">Librarian (Staff)</option>
                                <option value="admin">Administrator</option>
                                <option value="member" selected>Member (Student)</option>
                            </select>
                        </div>

                        <!-- Member profile extra fields -->
                        <div class="col-12 member-fields border-top pt-3">
                            <h6 class="small fw-bold text-muted text-uppercase mb-2">Student Profile Information (for Member role)</h6>
                            <div class="row g-2">
                                <div class="col-md-6">
                                    <label class="form-label small">Full Name</label>
                                    <input type="text" name="full_name" class="form-control" placeholder="Student Full Name">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small">Student ID</label>
                                    <input type="text" name="student_id" class="form-control" placeholder="e.g. UOC-ITEF2025-099">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small">Contact</label>
                                    <input type="text" name="contact" class="form-control" placeholder="+92 300 0000000">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small">Address</label>
                                    <input type="text" name="address" class="form-control" placeholder="Chakwal">
                                </div>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Initial Status</label>
                            <select name="status" class="form-select">
                                <option value="Active" selected>Active</option>
                                <option value="Inactive">Inactive</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-person-check-fill me-1"></i> Create Account</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
