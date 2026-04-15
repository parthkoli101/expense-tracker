<?php
/**
 * index.php – Public landing page
 */
if (session_status() === PHP_SESSION_NONE) session_start();
if (isset($_SESSION['user_id'])) {
    header('Location: /dashboard.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="SpendWise – Track your expenses effortlessly. Free, secure, and always available.">
    <title>SpendWise – Smart Expense Tracker</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/assets/css/style.css">
    <link rel="icon" type="image/svg+xml" href="/assets/images/favicon.svg">
</head>
<body class="landing-body">

<!-- ── NAVBAR ── -->
<nav class="landing-nav">
    <div class="landing-nav-inner">
        <a href="/" class="nav-brand">💰 SpendWise</a>
        <div class="nav-links">
            <a href="/auth.php?action=login"    class="btn btn-outline">Login</a>
            <a href="/auth.php?action=register" class="btn btn-primary">Get Started</a>
        </div>
    </div>
</nav>

<!-- ── HERO ── -->
<section class="hero">
    <div class="hero-content">
        <span class="hero-badge">✨ Free & Secure</span>
        <h1 class="hero-title">Take Control of Your <span class="gradient-text">Finances</span></h1>
        <p class="hero-subtitle">
            SpendWise helps you track every rupee, analyse your spending habits,
            and make smarter money decisions – all in one beautiful dashboard.
        </p>
        <div class="hero-actions">
            <a href="/auth.php?action=register" class="btn btn-primary btn-lg">Start Tracking Free →</a>
            <a href="/auth.php?action=login"    class="btn btn-ghost btn-lg">Login</a>
        </div>
    </div>
    <div class="hero-visual">
        <div class="mock-dashboard">
            <div class="mock-bar">
                <span class="mock-dot red"></span>
                <span class="mock-dot yellow"></span>
                <span class="mock-dot green"></span>
            </div>
            <div class="mock-cards">
                <div class="mock-card">
                    <div class="mock-label">Total Spent</div>
                    <div class="mock-value">₹43,250</div>
                </div>
                <div class="mock-card accent">
                    <div class="mock-label">This Month</div>
                    <div class="mock-value">₹12,800</div>
                </div>
                <div class="mock-card">
                    <div class="mock-label">Today</div>
                    <div class="mock-value">₹1,680</div>
                </div>
            </div>
            <div class="mock-list">
                <div class="mock-item"><span class="mock-cat food">🍕</span><span>Lunch</span><span>₹350</span></div>
                <div class="mock-item"><span class="mock-cat travel">🚗</span><span>Fuel</span><span>₹780</span></div>
                <div class="mock-item"><span class="mock-cat health">💊</span><span>Pharmacy</span><span>₹550</span></div>
            </div>
        </div>
    </div>
</section>

<!-- ── FEATURES ── -->
<section class="features">
    <div class="section-inner">
        <h2 class="section-title">Everything You Need</h2>
        <p class="section-subtitle">Powerful features wrapped in a beautifully simple interface.</p>
        <div class="features-grid">
            <div class="feature-card">
                <div class="feature-icon">📊</div>
                <h3>Smart Dashboard</h3>
                <p>Get instant summaries of your daily, monthly, and total expenses at a glance.</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon">🔍</div>
                <h3>Search & Filter</h3>
                <p>Find any expense instantly by date, category, payment method, or amount range.</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon">🔒</div>
                <h3>Secure & Private</h3>
                <p>Your data is encrypted and only visible to you. Industry-grade password security.</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon">📱</div>
                <h3>Fully Responsive</h3>
                <p>Works beautifully on desktop, tablet, and mobile. Track expenses anywhere.</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon">💳</div>
                <h3>Payment Methods</h3>
                <p>Track cash, UPI, credit/debit cards, and bank transfers all in one place.</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon">🗂️</div>
                <h3>Categories</h3>
                <p>Organise expenses into categories like Food, Housing, Entertainment, and more.</p>
            </div>
        </div>
    </div>
</section>

<!-- ── CTA ── -->
<section class="cta-section">
    <div class="cta-inner">
        <h2>Ready to take control?</h2>
        <p>Join thousands of users who are managing their money smarter with SpendWise.</p>
        <a href="/auth.php?action=register" class="btn btn-primary btn-lg">Create Free Account</a>
    </div>
</section>

<!-- ── FOOTER ── -->
<footer class="landing-footer">
    <p>© 2026 SpendWise. Built with ❤️ for smart spenders.</p>
</footer>

<script src="/assets/js/script.js"></script>
</body>
</html>
