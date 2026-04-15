<?php
/**
 * core.php
 * Consolidated configuration, database connection, helpers, and layout functions.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/* ---------------------------------------------------------------
 * Database Configuration
 * --------------------------------------------------------------- */
define('DB_HOST', 'localhost');
define('DB_NAME', 'expense_tracker');
define('DB_USER', 'root');
define('DB_PASS', 'Parth@23102025');
define('DB_CHARSET', 'utf8mb4');

function getDB(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            error_log('DB Connection Error: ' . $e->getMessage());
            die(json_encode(['error' => 'Database connection failed. Please try again later.']));
        }
    }
    return $pdo;
}

/* ---------------------------------------------------------------
 * Authentication Check
 * --------------------------------------------------------------- */
function requireLogin(): void {
    if (!isset($_SESSION['user_id'])) {
        header('Location: /auth.php?action=login');
        exit;
    }
}

/* ---------------------------------------------------------------
 * Flash Messages
 * --------------------------------------------------------------- */
function setFlash(string $type, string $message): void {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function renderFlash(): string {
    if (!isset($_SESSION['flash'])) return '';
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    $type    = htmlspecialchars($flash['type']);
    $message = htmlspecialchars($flash['message']);
    $icon = $type === 'success' ? '✓' : '✕';
    return <<<HTML
    <div class="flash flash-{$type}" id="flash-msg">
        <span class="flash-icon">{$icon}</span>
        {$message}
        <button class="flash-close" onclick="this.parentElement.remove()">✕</button>
    </div>
    HTML;
}

/* ---------------------------------------------------------------
 * Sanitization
 * --------------------------------------------------------------- */
function h(string $str): string {
    return htmlspecialchars($str, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function postStr(string $key, string $default = ''): string {
    return isset($_POST[$key]) ? trim($_POST[$key]) : $default;
}

function getStr(string $key, string $default = ''): string {
    return isset($_GET[$key]) ? trim($_GET[$key]) : $default;
}

/* ---------------------------------------------------------------
 * Formatting
 * --------------------------------------------------------------- */
function formatCurrency(float $amount): string {
    return '₹' . number_format($amount, 2);
}

function formatDate(string $date): string {
    return date('d M Y', strtotime($date));
}

/* ---------------------------------------------------------------
 * Allowed Values (whitelist)
 * --------------------------------------------------------------- */
function allowedCategories(): array {
    return [
        'Food', 'Housing', 'Transport', 'Health', 'Entertainment',
        'Education', 'Shopping', 'Utilities', 'Travel', 'Other'
    ];
}

function allowedPaymentMethods(): array {
    return ['Cash', 'Credit Card', 'Debit Card', 'UPI', 'Bank Transfer', 'Other'];
}

function allowedSortOptions(): array {
    return ['latest', 'oldest', 'highest', 'lowest'];
}

function inAllowed(string $value, array $allowed): bool {
    return in_array($value, $allowed, true);
}

/* ---------------------------------------------------------------
 * Layout functions (Replaces header.php & footer.php)
 * --------------------------------------------------------------- */
function renderHeader(string $pageTitle = 'Expense Tracker', string $bodyClass = ''): void {
    $isLoggedIn = isset($_SESSION['user_id']);
    $userName   = $isLoggedIn ? h($_SESSION['user_name'] ?? 'User') : '';
    $currentPage = basename($_SERVER['PHP_SELF']);
    // Handle auth routes highlighting
    $action = $_GET['action'] ?? '';
    
    // Output HTML head
    echo <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="SpendWise – A smart, modern expense tracker to manage your finances effortlessly.">
    <title>HTML;
    echo h($pageTitle);
    echo <<<HTML
 | SpendWise</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/assets/css/style.css">
    <link rel="icon" type="image/svg+xml" href="/assets/images/favicon.svg">
</head>
<body class="HTML;
    echo h($bodyClass);
    echo <<<HTML
">
HTML;

    if ($isLoggedIn) {
        $dashActive = $currentPage === 'dashboard.php' ? 'active' : '';
        $expActive  = $currentPage === 'expenses.php' ? 'active' : '';
        $profActive = $currentPage === 'profile.php' ? 'active' : '';
        $userInitial = strtoupper(substr($_SESSION['user_name'] ?? 'U', 0, 1));
        
        echo <<<HTML
<!-- ── Sidebar ── -->
<aside class="sidebar" id="sidebar">
    <div class="sidebar-brand">
        <span class="brand-icon">💰</span>
        <span class="brand-name">SpendWise</span>
    </div>
    <nav class="sidebar-nav">
        <a href="/dashboard.php" class="nav-link {$dashActive}">
            <span class="nav-icon">📊</span> Dashboard
        </a>
        <a href="/expenses.php" class="nav-link {$expActive}">
            <span class="nav-icon">📋</span> Expenses
        </a>
        <a href="/profile.php" class="nav-link {$profActive}">
            <span class="nav-icon">👤</span> Profile
        </a>
    </nav>
    <div class="sidebar-footer">
        <div class="user-pill">
            <span class="user-avatar">{$userInitial}</span>
            <div class="user-info">
                <span class="user-name">{$userName}</span>
                <a href="/auth.php?action=logout" class="logout-link">Sign Out</a>
            </div>
        </div>
    </div>
</aside>
<!-- ── Top Bar (mobile) ── -->
<header class="topbar">
    <button class="hamburger" id="sidebarToggle" aria-label="Toggle menu">
        <span></span><span></span><span></span>
    </button>
    <span class="topbar-title">{$pageTitle}</span>
    <a href="/auth.php?action=logout" class="topbar-logout">Sign Out</a>
</header>
<div class="sidebar-overlay" id="sidebarOverlay"></div>
<!-- ── Main content wrapper ── -->
<main class="main-content">
HTML;
    }
}

function renderFooter(): void {
    if (isset($_SESSION['user_id'])) {
        echo '</main><!-- /.main-content -->';
    }
    echo <<<HTML
<script src="/assets/js/script.js"></script>
</body>
</html>
HTML;
}
