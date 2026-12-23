<?php
/**
 * System Settings Module
 * Library Management System - University of Chakwal
 * Requirement: FR-02, Admin System Settings
 */

$pageTitle = 'System Settings';
$activeNav = 'settings';

require_once __DIR__ . '/../includes/header.php';
require_role(['admin']);

$pdo = getDBConnection();

// Handle settings update POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();

    $loanPeriod = (int)($_POST['loan_period_days'] ?? 14);
    $finePerDay = (float)($_POST['fine_per_day'] ?? 10);
    $libraryName = trim($_POST['library_name'] ?? 'University of Chakwal Library');
    $currencySym = trim($_POST['currency_symbol'] ?? 'Rs. ');
    $contactEmail = trim($_POST['contact_email'] ?? 'library@uoc.edu.pk');

    if ($loanPeriod < 1) {
        set_flash('danger', 'Loan period must be at least 1 day.');
    } elseif ($finePerDay < 0) {
        set_flash('danger', 'Fine per day cannot be negative.');
    } else {
        update_setting('loan_period_days', (string)$loanPeriod);
        update_setting('fine_per_day', (string)$finePerDay);
        update_setting('library_name', $libraryName);
        update_setting('currency_symbol', $currencySym);
        update_setting('contact_email', $contactEmail);

        set_flash('success', 'System settings have been updated successfully.');
        redirect('admin/settings.php');
    }
}

// Read current settings
$loanPeriodDays = get_setting('loan_period_days', '14');
$finePerDay = get_setting('fine_per_day', '10');
$libraryName = get_setting('library_name', 'University of Chakwal Library');
$currencySym = get_setting('currency_symbol', 'Rs. ');
$contactEmail = get_setting('contact_email', 'library@uoc.edu.pk');
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h3 class="mb-1">Library System Configuration</h3>
        <p class="text-muted small mb-0">Manage circulation loan parameters, penalty rates, and institutional metadata</p>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="card shadow-sm">
            <div class="card-header bg-primary-soft text-primary-blue d-flex align-items-center gap-2">
                <i class="bi bi-sliders fs-5"></i>
                <span class="fw-bold">General Circulation &amp; Operational Policies</span>
            </div>
            <div class="card-body">
                <form method="POST" action="<?= url('admin/settings.php') ?>" class="needs-validation" novalidate>
                    <?= csrf_input() ?>

                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Standard Loan Period (Days) *</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light"><i class="bi bi-calendar-event"></i></span>
                                <input type="number" name="loan_period_days" class="form-control" min="1" max="90" required value="<?= escape($loanPeriodDays) ?>">
                                <span class="input-group-text bg-light">Days</span>
                            </div>
                            <div class="form-text small text-muted">Number of allowed borrowing days before a book is marked overdue (Default: 14 days).</div>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Overdue Fine Rate (Per Day) *</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light"><i class="bi bi-cash"></i></span>
                                <input type="number" name="fine_per_day" class="form-control" min="0" step="1" required value="<?= escape($finePerDay) ?>">
                                <span class="input-group-text bg-light">/ Day</span>
                            </div>
                            <div class="form-text small text-muted">Penalty charged per book per overdue day (FR-09 default: 10 PKR).</div>
                        </div>

                        <div class="col-md-12">
                            <label class="form-label small fw-semibold">Library / University Designation *</label>
                            <input type="text" name="library_name" class="form-control" required value="<?= escape($libraryName) ?>">
                            <div class="form-text small text-muted">Appears across header branding and printout receipts.</div>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Currency Symbol / Label</label>
                            <input type="text" name="currency_symbol" class="form-control" required value="<?= escape($currencySym) ?>">
                        </div>

                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Librarian Office Contact Email</label>
                            <input type="email" name="contact_email" class="form-control" required value="<?= escape($contactEmail) ?>">
                        </div>
                    </div>

                    <div class="d-flex justify-content-end">
                        <button type="submit" class="btn btn-primary px-4 py-2">
                            <i class="bi bi-save me-1"></i> Save Configuration
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card shadow-sm border-0 bg-primary-soft mb-4">
            <div class="card-body p-4">
                <h6 class="fw-bold text-primary-blue mb-2"><i class="bi bi-info-circle-fill me-1"></i> Business Rules in Effect</h6>
                <ul class="small text-secondary mb-0 ps-3">
                    <li class="mb-2"><strong>Issue Rule:</strong> Only books with status <code>Available</code> may be checked out.</li>
                    <li class="mb-2"><strong>Automated Fines:</strong> If a book is returned past its due date, Fine = <code>Overdue Days &times; <?= escape($currencySym) ?><?= escape($finePerDay) ?></code>.</li>
                    <li class="mb-2"><strong>Reservation Policy:</strong> Students cannot reserve Available books or place duplicate active holds.</li>
                    <li class="mb-2"><strong>Hold Handover:</strong> When a book with a Pending reservation is returned, it automatically transitions to <code>Reserved</code> for the waiting student.</li>
                </ul>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
