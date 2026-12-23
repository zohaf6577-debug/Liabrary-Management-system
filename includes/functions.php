<?php
/**
 * Global Helper Functions
 * Library Management System - University of Chakwal
 */

require_once __DIR__ . '/../config/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Escape output for HTML (XSS prevention)
 * @param mixed $data
 * @return string
 */
function escape($data) {
    return htmlspecialchars((string)($data ?? ''), ENT_QUOTES, 'UTF-8');
}

/**
 * Determine dynamic base URL for the application
 * @param string $path
 * @return string
 */
function url($path = '') {
    $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    // Detect folder relative to doc root
    $docRoot = str_replace('\\', '/', $_SERVER['DOCUMENT_ROOT'] ?? '');
    $appRoot = str_replace('\\', '/', dirname(__DIR__));
    
    $relative = trim(str_replace($docRoot, '', $appRoot), '/');
    $base = '/' . ($relative ? $relative . '/' : '');
    
    $path = ltrim($path, '/');
    return $base . $path;
}

/**
 * Safe redirect to a URL or internal path
 * @param string $path
 */
function redirect($path) {
    if (!preg_match('#^https?://#i', $path) && strpos($path, '/') !== 0) {
        $path = url($path);
    }
    header("Location: " . $path);
    exit;
}

/**
 * Set flash alert notification
 * @param string $type success|danger|warning|info
 * @param string $message
 */
function set_flash($type, $message) {
    $_SESSION['flash'] = [
        'type' => $type,
        'message' => $message
    ];
}

/**
 * Retrieve and clear flash notification
 * @return array|null
 */
function get_flash() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

/**
 * Fetch a system setting value by key
 * @param string $key
 * @param string $default
 * @return string
 */
function get_setting($key, $default = '') {
    static $settingsCache = null;
    $pdo = getDBConnection();

    if ($settingsCache === null) {
        try {
            $stmt = $pdo->query("SELECT setting_key, setting_value FROM settings");
            $settingsCache = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
        } catch (Exception $e) {
            $settingsCache = [];
        }
    }

    return $settingsCache[$key] ?? $default;
}

/**
 * Update or insert a system setting
 * @param string $key
 * @param string $value
 * @return bool
 */
function update_setting($key, $value) {
    $pdo = getDBConnection();
    try {
        $stmt = $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = ?");
        return $stmt->execute([$key, $value, $value]);
    } catch (Exception $e) {
        return false;
    }
}

/**
 * Calculate overdue days and fine amount
 * @param string $dueDate YYYY-MM-DD
 * @param string|null $returnDate YYYY-MM-DD (defaults to today if null)
 * @return array ['overdue_days' => int, 'fine_amount' => float]
 */
function calculate_fine($dueDate, $returnDate = null) {
    $finePerDay = (float) get_setting('fine_per_day', '10');
    $due = new DateTime($dueDate);
    $return = $returnDate ? new DateTime($returnDate) : new DateTime(date('Y-m-d'));

    // Compare date parts only
    $due->setTime(0, 0, 0);
    $return->setTime(0, 0, 0);

    if ($return > $due) {
        $diff = $return->diff($due);
        $overdueDays = (int) $diff->days;
        $fineAmount = $overdueDays * $finePerDay;
        return [
            'overdue_days' => $overdueDays,
            'fine_amount' => $fineAmount,
            'is_overdue' => true
        ];
    }

    return [
        'overdue_days' => 0,
        'fine_amount' => 0.00,
        'is_overdue' => false
    ];
}

/**
 * Routine to sync active issue statuses and mark overdue items
 */
function sync_overdue_issues() {
    $pdo = getDBConnection();
    try {
        $today = date('Y-m-d');
        // Mark active issues where due_date < today as 'Overdue'
        $stmt = $pdo->prepare("
            UPDATE issues 
            SET status = 'Overdue' 
            WHERE status = 'Issued' AND due_date < ?
        ");
        $stmt->execute([$today]);
    } catch (Exception $e) {
        // Silently continue if tables not initialized
    }
}

/**
 * Format currency with symbol
 * @param float|int $amount
 * @return string
 */
function format_currency($amount) {
    $sym = get_setting('currency_symbol', 'Rs. ');
    return $sym . number_format((float)$amount, 2);
}

/**
 * Format standard date
 * @param string $date
 * @param bool $includeTime
 * @return string
 */
function format_date($date, $includeTime = false) {
    if (empty($date)) return 'N/A';
    $format = $includeTime ? 'd M Y, h:i A' : 'd M Y';
    return date($format, strtotime($date));
}

/**
 * Generate UI badge for various entity statuses
 * @param string $status
 * @return string
 */
function badge_status($status) {
    $statusTrimmed = trim($status);
    $class = 'bg-secondary';
    $icon = '';

    switch (strtolower($statusTrimmed)) {
        case 'available':
            $class = 'bg-success text-white';
            $icon = '<i class="bi bi-check-circle-fill me-1"></i>';
            break;
        case 'issued':
            $class = 'bg-warning text-dark';
            $icon = '<i class="bi bi-journal-arrow-up me-1"></i>';
            break;
        case 'reserved':
            $class = 'bg-info text-dark';
            $icon = '<i class="bi bi-bookmark-check-fill me-1"></i>';
            break;
        case 'returned':
            $class = 'bg-primary text-white';
            $icon = '<i class="bi bi-journal-check me-1"></i>';
            break;
        case 'overdue':
            $class = 'bg-danger text-white';
            $icon = '<i class="bi bi-exclamation-triangle-fill me-1"></i>';
            break;
        case 'paid':
            $class = 'bg-success text-white';
            $icon = '<i class="bi bi-cash-stack me-1"></i>';
            break;
        case 'unpaid':
            $class = 'bg-danger text-white';
            $icon = '<i class="bi bi-clock-history me-1"></i>';
            break;
        case 'pending':
            $class = 'bg-secondary text-white';
            $icon = '<i class="bi bi-hourglass-split me-1"></i>';
            break;
        case 'cancelled':
            $class = 'bg-dark text-white';
            $icon = '<i class="bi bi-x-circle me-1"></i>';
            break;
        case 'completed':
            $class = 'bg-success text-white';
            $icon = '<i class="bi bi-check2-all me-1"></i>';
            break;
        case 'active':
            $class = 'bg-success text-white';
            $icon = '<i class="bi bi-person-check-fill me-1"></i>';
            break;
        case 'inactive':
            $class = 'bg-danger text-white';
            $icon = '<i class="bi bi-person-x-fill me-1"></i>';
            break;
    }

    return '<span class="badge ' . $class . ' px-2.5 py-1.5 fw-semibold">' . $icon . escape($statusTrimmed) . '</span>';
}
