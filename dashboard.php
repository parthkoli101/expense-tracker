<?php
/**
 * dashboard.php – Main dashboard with summary cards & recent transactions
 */
require_once __DIR__ . '/core.php';
requireLogin();

$pageTitle = 'Dashboard';
$db        = getDB();
$userId    = $_SESSION['user_id'];

// ── Summary Totals ────────────────────────────────────────────
$today = date('Y-m-d');
$monthStart = date('Y-m-01');

$totals = $db->prepare('
    SELECT
        COALESCE(SUM(amount), 0)                                          AS total_all,
        COALESCE(SUM(CASE WHEN expense_date = :today  THEN amount END),0) AS total_today,
        COALESCE(SUM(CASE WHEN expense_date >= :month THEN amount END),0) AS total_month,
        COUNT(*)                                                           AS count_all
    FROM expenses
    WHERE user_id = :uid
');
$totals->execute([':today' => $today, ':month' => $monthStart, ':uid' => $userId]);
$summary = $totals->fetch();

// ── Category Breakdown (top 5 this month) ────────────────────
$catStmt = $db->prepare('
    SELECT category, SUM(amount) AS cat_total
    FROM expenses
    WHERE user_id = :uid AND expense_date >= :month
    GROUP BY category
    ORDER BY cat_total DESC
    LIMIT 5
');
$catStmt->execute([':uid' => $userId, ':month' => $monthStart]);
$categories = $catStmt->fetchAll();

// ── Recent 7 Transactions ─────────────────────────────────────
$recentStmt = $db->prepare('
    SELECT id, title, amount, category, payment_method, expense_date
    FROM expenses
    WHERE user_id = :uid
    ORDER BY expense_date DESC, created_at DESC
    LIMIT 7
');
$recentStmt->execute([':uid' => $userId]);
$recent = $recentStmt->fetchAll();

// Category icon map
$catIcons = [
    'Food'          => '🍕',
    'Housing'       => '🏠',
    'Transport'     => '🚗',
    'Health'        => '💊',
    'Entertainment' => '🎬',
    'Education'     => '📚',
    'Shopping'      => '🛍️',
    'Utilities'     => '⚡',
    'Travel'        => '✈️',
    'Other'         => '📌',
];

renderHeader($pageTitle);
?>

<div class="page-header">
    <div>
        <h1 class="page-title">Dashboard</h1>
        <p class="page-subtitle">Here's your financial snapshot, <?= h(explode(' ', $_SESSION['user_name'])[0]) ?>.</p>
    </div>
    <a href="/expenses.php?action=add" class="btn btn-primary">
        <span>+</span> Add Expense
    </a>
</div>

<?= renderFlash() ?>

<!-- ── Summary Cards ── -->
<div class="cards-grid">
    <div class="stat-card stat-card-purple">
        <div class="stat-icon">💰</div>
        <div class="stat-body">
            <span class="stat-label">Total Expenses</span>
            <span class="stat-value"><?= formatCurrency($summary['total_all']) ?></span>
            <span class="stat-meta"><?= (int)$summary['count_all'] ?> transactions</span>
        </div>
    </div>
    <div class="stat-card stat-card-blue">
        <div class="stat-icon">📅</div>
        <div class="stat-body">
            <span class="stat-label">This Month</span>
            <span class="stat-value"><?= formatCurrency($summary['total_month']) ?></span>
            <span class="stat-meta"><?= date('F Y') ?></span>
        </div>
    </div>
    <div class="stat-card stat-card-green">
        <div class="stat-icon">☀️</div>
        <div class="stat-body">
            <span class="stat-label">Today</span>
            <span class="stat-value"><?= formatCurrency($summary['total_today']) ?></span>
            <span class="stat-meta"><?= date('d M Y') ?></span>
        </div>
    </div>
    <div class="stat-card stat-card-orange">
        <div class="stat-icon">📊</div>
        <div class="stat-body">
            <span class="stat-label">Top Category</span>
            <span class="stat-value"><?= !empty($categories) ? h($categories[0]['category']) : 'N/A' ?></span>
            <span class="stat-meta">This month</span>
        </div>
    </div>
</div>

<!-- ── Bottom Grid: Recent + Categories ── -->
<div class="dashboard-grid">

    <!-- Recent Transactions -->
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Recent Transactions</h2>
            <a href="/expenses.php" class="card-link">View All →</a>
        </div>
        <div class="card-body">
            <?php if (empty($recent)): ?>
                <div class="empty-state">
                    <span class="empty-icon">🧾</span>
                    <p>No expenses yet.</p>
                    <a href="/expenses.php?action=add" class="btn btn-primary btn-sm">Add First Expense</a>
                </div>
            <?php else: ?>
                <ul class="transaction-list">
                    <?php foreach ($recent as $exp): ?>
                    <li class="transaction-item">
                        <span class="txn-icon"><?= $catIcons[$exp['category']] ?? '📌' ?></span>
                        <div class="txn-details">
                            <span class="txn-title"><?= h($exp['title']) ?></span>
                            <span class="txn-meta"><?= h($exp['category']) ?> · <?= formatDate($exp['expense_date']) ?></span>
                        </div>
                        <span class="txn-amount negative"><?= formatCurrency($exp['amount']) ?></span>
                    </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </div>

    <!-- Category Breakdown -->
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">This Month by Category</h2>
        </div>
        <div class="card-body">
            <?php if (empty($categories)): ?>
                <div class="empty-state">
                    <span class="empty-icon">📂</span>
                    <p>No data for <?= date('F') ?> yet.</p>
                </div>
            <?php else: ?>
                <?php
                $monthTotal = array_sum(array_column($categories, 'cat_total'));
                $catColors  = ['#8B5CF6','#3B82F6','#10B981','#F59E0B','#EF4444'];
                foreach ($categories as $i => $cat):
                    $pct = $monthTotal > 0 ? round($cat['cat_total'] / $monthTotal * 100) : 0;
                ?>
                <div class="cat-row">
                    <div class="cat-info">
                        <span class="cat-dot" style="background:<?= $catColors[$i % count($catColors)] ?>"></span>
                        <span class="cat-name"><?= h($cat['category']) ?></span>
                    </div>
                    <div class="cat-bar-wrap">
                        <div class="cat-bar" style="width:<?= $pct ?>%;background:<?= $catColors[$i % count($catColors)] ?>"></div>
                    </div>
                    <span class="cat-amount"><?= formatCurrency($cat['cat_total']) ?></span>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

</div><!-- /.dashboard-grid -->

<?php renderFooter(); ?>
