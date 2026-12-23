<?php
/**
 * Member Management Module
 * Library Management System - University of Chakwal
 * Requirement: FR-04
 */

$pageTitle = 'Member Management';
$activeNav = 'members';

require_once __DIR__ . '/../includes/header.php';
require_role(['admin', 'librarian']);

$pdo = getDBConnection();

// Process POST actions: Register member, Update member, Toggle status
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'register') {
        $username  = trim($_POST['username'] ?? '');
        $email     = trim($_POST['email'] ?? '');
        $password  = $_POST['password'] ?? '';
        $fullName  = trim($_POST['full_name'] ?? '');
        $studentId = trim($_POST['student_id'] ?? '');
        $contact   = trim($_POST['contact'] ?? '');
        $address   = trim($_POST['address'] ?? '');

        if (empty($username) || empty($email) || empty($password) || empty($fullName) || empty($studentId) || empty($contact)) {
            set_flash('danger', 'Please fill in all mandatory fields.');
        } else {
            // Check username or email uniqueness
            $checkUser = $pdo->prepare("SELECT user_id FROM users WHERE username = ? OR email = ?");
            $checkUser->execute([$username, $email]);
            if ($checkUser->fetch()) {
                set_flash('danger', 'Username or Email is already taken.');
                redirect('librarian/members.php');
            }

            // Check student ID uniqueness
            $checkStudent = $pdo->prepare("SELECT member_id FROM members WHERE student_id = ?");
            $checkStudent->execute([$studentId]);
            if ($checkStudent->fetch()) {
                set_flash('danger', 'Student ID ' . escape($studentId) . ' is already registered.');
                redirect('librarian/members.php');
            }

            try {
                $pdo->beginTransaction();

                // Create user login record
                $passwordHash = password_hash($password, PASSWORD_DEFAULT);
                $stmtUser = $pdo->prepare("
                    INSERT INTO users (username, email, password_hash, role, status)
                    VALUES (?, ?, ?, 'member', 'Active')
                ");
                $stmtUser->execute([$username, $email, $passwordHash]);
                $userId = (int)$pdo->lastInsertId();

                // Create member profile record
                $stmtMember = $pdo->prepare("
                    INSERT INTO members (user_id, student_id, full_name, contact, address, join_date, status)
                    VALUES (?, ?, ?, ?, ?, CURRENT_DATE(), 'Active')
                ");
                $stmtMember->execute([$userId, $studentId, $fullName, $contact, $address]);

                $pdo->commit();
                set_flash('success', 'Student member ' . escape($fullName) . ' (' . escape($studentId) . ') successfully registered.');
            } catch (Exception $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                set_flash('danger', 'Failed to register member: ' . $e->getMessage());
            }

            redirect('librarian/members.php');
        }
    } elseif ($action === 'edit') {
        $memberId  = (int)($_POST['member_id'] ?? 0);
        $userId    = (int)($_POST['user_id'] ?? 0);
        $fullName  = trim($_POST['full_name'] ?? '');
        $studentId = trim($_POST['student_id'] ?? '');
        $contact   = trim($_POST['contact'] ?? '');
        $address   = trim($_POST['address'] ?? '');
        $status    = in_array($_POST['status'] ?? '', ['Active', 'Inactive']) ? $_POST['status'] : 'Active';
        $email     = trim($_POST['email'] ?? '');

        if ($memberId <= 0 || empty($fullName) || empty($studentId) || empty($contact) || empty($email)) {
            set_flash('danger', 'Invalid details provided.');
        } else {
            // Check student_id collision
            $checkStudent = $pdo->prepare("SELECT member_id FROM members WHERE student_id = ? AND member_id != ?");
            $checkStudent->execute([$studentId, $memberId]);
            if ($checkStudent->fetch()) {
                set_flash('danger', 'Student ID ' . escape($studentId) . ' already belongs to another member.');
                redirect('librarian/members.php');
            }

            // Check email collision
            $checkEmail = $pdo->prepare("SELECT user_id FROM users WHERE email = ? AND user_id != ?");
            $checkEmail->execute([$email, $userId]);
            if ($checkEmail->fetch()) {
                set_flash('danger', 'Email ' . escape($email) . ' is already registered to another user.');
                redirect('librarian/members.php');
            }

            try {
                $pdo->beginTransaction();

                $stmtMem = $pdo->prepare("
                    UPDATE members 
                    SET full_name = ?, student_id = ?, contact = ?, address = ?, status = ?
                    WHERE member_id = ?
                ");
                $stmtMem->execute([$fullName, $studentId, $contact, $address, $status, $memberId]);

                $stmtUsr = $pdo->prepare("
                    UPDATE users 
                    SET email = ?, status = ?
                    WHERE user_id = ?
                ");
                $stmtUsr->execute([$email, $status, $userId]);

                $pdo->commit();
                set_flash('success', 'Member record updated successfully.');
            } catch (Exception $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                set_flash('danger', 'Update failed: ' . $e->getMessage());
            }

            redirect('librarian/members.php');
        }
    }
}

// Search and filter
$search = trim($_GET['search'] ?? '');
$statusFilter = trim($_GET['status'] ?? '');

$sql = "
    SELECT m.*, u.username, u.email,
           (SELECT COUNT(*) FROM issues i WHERE i.member_id = m.member_id AND i.status IN ('Issued', 'Overdue')) AS active_issues,
           (SELECT COALESCE(SUM(f.amount), 0) FROM fines f WHERE f.member_id = m.member_id AND f.status = 'Unpaid') AS unpaid_fines
    FROM members m
    JOIN users u ON m.user_id = u.user_id
    WHERE 1=1
";
$params = [];

if (!empty($search)) {
    $sql .= " AND (m.full_name LIKE ? OR m.student_id LIKE ? OR m.contact LIKE ? OR u.username LIKE ? OR u.email LIKE ? OR m.member_id = ?)";
    $like = "%$search%";
    $num = is_numeric($search) ? (int)$search : 0;
    $params = array_merge($params, [$like, $like, $like, $like, $like, $num]);
}

if (!empty($statusFilter)) {
    $sql .= " AND m.status = ?";
    $params[] = $statusFilter;
}

$sql .= " ORDER BY m.member_id DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$members = $stmt->fetchAll();
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h3 class="mb-1">Member Management</h3>
        <p class="text-muted small mb-0">Register student memberships, update records, and monitor loan accounts</p>
    </div>
    <div>
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#registerMemberModal">
            <i class="bi bi-person-plus-fill me-1"></i> Register New Member
        </button>
    </div>
</div>

<!-- Search & Filter Card -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" action="<?= url('librarian/members.php') ?>" class="row g-2 align-items-center">
            <div class="col-md-7">
                <div class="input-group">
                    <span class="input-group-text bg-light"><i class="bi bi-search"></i></span>
                    <input type="text" name="search" class="form-control" placeholder="Search by Full Name, Student ID, Email, Username, or Member ID..." value="<?= escape($search) ?>">
                </div>
            </div>
            <div class="col-md-3">
                <select name="status" class="form-select">
                    <option value="">All Statuses</option>
                    <option value="Active" <?= $statusFilter === 'Active' ? 'selected' : '' ?>>Active</option>
                    <option value="Inactive" <?= $statusFilter === 'Inactive' ? 'selected' : '' ?>>Inactive</option>
                </select>
            </div>
            <div class="col-md-2 d-flex gap-1">
                <button type="submit" class="btn btn-teal w-100">
                    <i class="bi bi-funnel me-1"></i> Filter
                </button>
                <?php if (!empty($search) || !empty($statusFilter)): ?>
                    <a href="<?= url('librarian/members.php') ?>" class="btn btn-outline-secondary" title="Reset Filters">
                        <i class="bi bi-arrow-counterclockwise"></i>
                    </a>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>

<!-- Members Table -->
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span>Registered Library Members (<?= count($members) ?> total)</span>
        <input type="text" class="form-control form-control-sm w-auto" placeholder="Filter rows..." data-table-search="membersTable">
    </div>
    <div class="table-responsive">
        <table class="table table-custom align-middle" id="membersTable">
            <thead>
                <tr>
                    <th style="width: 70px;">ID</th>
                    <th>Member Profile</th>
                    <th>Student ID</th>
                    <th>Contact Info</th>
                    <th>Join Date</th>
                    <th class="text-center">Active Loans</th>
                    <th class="text-center">Unpaid Fines</th>
                    <th class="text-center">Status</th>
                    <th class="text-end" style="width: 110px;">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($members)): ?>
                    <tr>
                        <td colspan="9" class="text-center py-4 text-muted">
                            <i class="bi bi-people fs-2 d-block mb-2"></i>
                            No members found.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($members as $m): ?>
                        <tr>
                            <td class="fw-bold text-muted">#<?= $m['member_id'] ?></td>
                            <td>
                                <div class="fw-semibold text-dark"><?= escape($m['full_name']) ?></div>
                                <div class="text-muted small">@<?= escape($m['username']) ?></div>
                            </td>
                            <td><span class="badge bg-light text-dark border"><?= escape($m['student_id']) ?></span></td>
                            <td>
                                <div class="small"><i class="bi bi-telephone me-1 text-muted"></i><?= escape($m['contact']) ?></div>
                                <div class="small text-muted"><i class="bi bi-envelope me-1"></i><?= escape($m['email']) ?></div>
                            </td>
                            <td><small><?= format_date($m['join_date']) ?></small></td>
                            <td class="text-center">
                                <?php if ($m['active_issues'] > 0): ?>
                                    <span class="badge bg-primary-soft text-primary fw-bold px-2 py-1"><?= $m['active_issues'] ?> active</span>
                                <?php else: ?>
                                    <span class="text-muted small">0</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center">
                                <?php if ($m['unpaid_fines'] > 0): ?>
                                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle fw-bold"><?= format_currency($m['unpaid_fines']) ?></span>
                                <?php else: ?>
                                    <span class="text-success small fw-medium"><i class="bi bi-check2"></i> Cleared</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center"><?= badge_status($m['status']) ?></td>
                            <td class="text-end">
                                <button type="button" class="btn btn-sm btn-outline-primary py-1 px-2" data-bs-toggle="modal" data-bs-target="#editMemberModal<?= $m['member_id'] ?>" title="Edit Member">
                                    <i class="bi bi-pencil-square"></i>
                                </button>
                            </td>
                        </tr>

                        <!-- Edit Member Modal -->
                        <div class="modal fade" id="editMemberModal<?= $m['member_id'] ?>" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog modal-lg">
                                <div class="modal-content">
                                    <form method="POST" action="<?= url('librarian/members.php') ?>" class="needs-validation" novalidate>
                                        <?= csrf_input() ?>
                                        <input type="hidden" name="action" value="edit">
                                        <input type="hidden" name="member_id" value="<?= $m['member_id'] ?>">
                                        <input type="hidden" name="user_id" value="<?= $m['user_id'] ?>">

                                        <div class="modal-header">
                                            <h5 class="modal-title"><i class="bi bi-pencil-square text-primary me-2"></i>Edit Member: <?= escape($m['full_name']) ?></h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                        </div>
                                        <div class="modal-body">
                                            <div class="row g-3">
                                                <div class="col-md-6">
                                                    <label class="form-label small fw-semibold">Full Name *</label>
                                                    <input type="text" name="full_name" class="form-control" required value="<?= escape($m['full_name']) ?>">
                                                </div>
                                                <div class="col-md-6">
                                                    <label class="form-label small fw-semibold">Student ID (University ID) *</label>
                                                    <input type="text" name="student_id" class="form-control" required value="<?= escape($m['student_id']) ?>">
                                                </div>
                                                <div class="col-md-6">
                                                    <label class="form-label small fw-semibold">Email Address *</label>
                                                    <input type="email" name="email" class="form-control" required value="<?= escape($m['email']) ?>">
                                                </div>
                                                <div class="col-md-6">
                                                    <label class="form-label small fw-semibold">Contact / Phone *</label>
                                                    <input type="text" name="contact" class="form-control" required value="<?= escape($m['contact']) ?>">
                                                </div>
                                                <div class="col-md-8">
                                                    <label class="form-label small fw-semibold">Residential / Campus Address</label>
                                                    <input type="text" name="address" class="form-control" value="<?= escape($m['address'] ?? '') ?>">
                                                </div>
                                                <div class="col-md-4">
                                                    <label class="form-label small fw-semibold">Account Status</label>
                                                    <select name="status" class="form-select">
                                                        <option value="Active" <?= $m['status'] === 'Active' ? 'selected' : '' ?>>Active</option>
                                                        <option value="Inactive" <?= $m['status'] === 'Inactive' ? 'selected' : '' ?>>Inactive</option>
                                                    </select>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                            <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i> Update Member Record</button>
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

<!-- Register New Member Modal -->
<div class="modal fade" id="registerMemberModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST" action="<?= url('librarian/members.php') ?>" class="needs-validation" novalidate>
                <?= csrf_input() ?>
                <input type="hidden" name="action" value="register">

                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-person-plus-fill text-primary me-2"></i>Register New Student Member</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-info py-2 small mb-3">
                        <i class="bi bi-info-circle me-1"></i> This will generate both an LMS student login and a library membership profile.
                    </div>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Full Name *</label>
                            <input type="text" name="full_name" class="form-control" placeholder="e.g. Aleesha Areej" required>
                            <div class="invalid-feedback">Full name is required.</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Student ID *</label>
                            <input type="text" name="student_id" class="form-control" placeholder="e.g. UOC-ITEF2025-080" required>
                            <div class="invalid-feedback">Student ID is required.</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Portal Username *</label>
                            <input type="text" name="username" class="form-control" placeholder="e.g. aleesha" required>
                            <div class="invalid-feedback">Username is required.</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Institutional Email *</label>
                            <input type="email" name="email" class="form-control" placeholder="e.g. aleesha@uoc.edu.pk" required>
                            <div class="invalid-feedback">Valid email is required.</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Initial Password *</label>
                            <input type="password" name="password" class="form-control" placeholder="Create student password" required minlength="6">
                            <div class="invalid-feedback">Password must be at least 6 characters.</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Contact / Phone *</label>
                            <input type="text" name="contact" class="form-control" placeholder="e.g. +92 300 0000000" required>
                            <div class="invalid-feedback">Contact number is required.</div>
                        </div>
                        <div class="col-md-12">
                            <label class="form-label small fw-semibold">Address / Hostel</label>
                            <input type="text" name="address" class="form-control" placeholder="e.g. Chakwal City / UOC Hostel Block A">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-person-check-fill me-1"></i> Register Student</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
