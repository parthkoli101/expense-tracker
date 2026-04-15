<?php
/**
 * expenses.php – Consolidates Expense Listing, Adding, Editing, and Deleting
 */
require_once __DIR__ . '/core.php';
requireLogin();

$db     = getDB();
$userId = $_SESSION['user_id'];
$action = $_GET['action'] ?? 'list';
$errors = [];

// ── Shared Categories & Icons ─────────────────────────────────
$catIcons = [
    'Food'=>'🍕','Housing'=>'🏠','Transport'=>'🚗','Health'=>'💊',
    'Entertainment'=>'🎬','Education'=>'📚','Shopping'=>'🛍️',
    'Utilities'=>'⚡','Travel'=>'✈️','Other'=>'📌',
];

// ===================================================================
// DELETE Action
// ===================================================================
if ($action === 'delete') {
    $id = (int)getStr('id');
    if ($id > 0) {
        $stmt = $db->prepare('DELETE FROM expenses WHERE id = ? AND user_id = ?');
        $stmt->execute([$id, $userId]);
        if ($stmt->rowCount() > 0) {
            setFlash('success', 'Expense deleted successfully.');
        } else {
            setFlash('error', 'Expense not found or permission denied.');
        }
    }
    header('Location: /expenses.php');
    exit;
}

// ===================================================================
// ADD / EDIT Action
// ===================================================================
if ($action === 'add' || $action === 'edit') {
    $id = (int)getStr('id');
    $isEdit = ($action === 'edit');
    
    // Default form data
    $formData = [
        'title' => '', 'amount' => '', 'category' => '',
        'payment_method' => '', 'expense_date' => date('Y-m-d'), 'note' => ''
    ];

    if ($isEdit) {
        if ($id <= 0) { header('Location: /expenses.php'); exit; }
        $fetch = $db->prepare('SELECT * FROM expenses WHERE id = ? AND user_id = ? LIMIT 1');
        $fetch->execute([$id, $userId]);
        $expense = $fetch->fetch();
        if (!$expense) { header('Location: /expenses.php'); exit; }
        $formData = $expense;
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $title  = postStr('title');
        $amount = postStr('amount');
        $cat    = postStr('category');
        $pm     = postStr('payment_method');
        $date   = postStr('expense_date');
        $note   = postStr('note');

        $formData = array_merge($formData, [
            'title' => $title, 'amount' => $amount, 'category' => $cat,
            'payment_method' => $pm, 'expense_date' => $date, 'note' => $note
        ]);

        if (strlen($title) < 2 || strlen($title) > 200)   $errors[] = 'Title must be between 2 and 200 characters.';
        if (!is_numeric($amount) || (float)$amount <= 0)   $errors[] = 'Amount must be a positive number.';
        if (!inAllowed($cat, allowedCategories()))          $errors[] = 'Please select a valid category.';
        if (!inAllowed($pm,  allowedPaymentMethods()))      $errors[] = 'Please select a valid payment method.';
        if (empty($date) || !strtotime($date))              $errors[] = 'Please enter a valid date.';

        if (empty($errors)) {
            if ($isEdit) {
                $upd = $db->prepare('UPDATE expenses SET title=?, amount=?, category=?, payment_method=?, expense_date=?, note=? WHERE id=? AND user_id=?');
                $upd->execute([$title, (float)$amount, $cat, $pm, $date, $note ?: null, $id, $userId]);
                setFlash('success', 'Expense updated successfully! ✅');
            } else {
                $ins = $db->prepare('INSERT INTO expenses (user_id, title, amount, category, payment_method, expense_date, note) VALUES (?, ?, ?, ?, ?, ?, ?)');
                $ins->execute([$userId, $title, (float)$amount, $cat, $pm, $date, $note ?: null]);
                setFlash('success', 'Expense "' . $title . '" added successfully! 🎉');
            }
            header('Location: /expenses.php');
            exit;
        }
    }

    $pageTitle = $isEdit ? 'Edit Expense' : 'Add Expense';
    renderHeader($pageTitle);
    ?>
    <div class="page-header">
        <div>
            <h1 class="page-title"><?= h($pageTitle) ?></h1>
            <p class="page-subtitle"><?= $isEdit ? 'Editing: ' . h($expense['title']) : 'Record a new transaction' ?></p>
        </div>
        <a href="/expenses.php" class="btn btn-outline">← Back</a>
    </div>

    <?= renderFlash() ?>

    <div class="form-page-wrap">
        <div class="card">
            <div class="card-body">
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-error">
                        <?php foreach ($errors as $e): ?><p>✕ <?= h($e) ?></p><?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <form action="/expenses.php?action=<?= $action ?><?= $isEdit ? '&id='.$id : '' ?>" method="POST" id="expenseForm" novalidate>
                    <div class="form-grid-two">
                        <div class="form-group">
                            <label for="title">Expense Title <span class="required">*</span></label>
                            <input type="text" id="title" name="title" class="form-control"
                                   placeholder="e.g., Grocery Shopping" value="<?= h($formData['title']) ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="amount">Amount (₹) <span class="required">*</span></label>
                            <input type="number" id="amount" name="amount" class="form-control"
                                   placeholder="0.00" step="0.01" min="0.01" value="<?= h($formData['amount']) ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="category">Category <span class="required">*</span></label>
                            <select id="category" name="category" class="form-control" required>
                                <option value="">-- Select Category --</option>
                                <?php foreach (allowedCategories() as $c): ?>
                                    <option value="<?= h($c) ?>" <?= $formData['category'] === $c ? 'selected':'' ?>><?= h($c) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="payment_method">Payment Method <span class="required">*</span></label>
                            <select id="payment_method" name="payment_method" class="form-control" required>
                                <option value="">-- Select Method --</option>
                                <?php foreach (allowedPaymentMethods() as $m): ?>
                                    <option value="<?= h($m) ?>" <?= $formData['payment_method'] === $m ? 'selected':'' ?>><?= h($m) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="expense_date">Date <span class="required">*</span></label>
                            <input type="date" id="expense_date" name="expense_date" class="form-control"
                                   value="<?= h($formData['expense_date']) ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="note">Note (optional)</label>
                            <input type="text" id="note" name="note" class="form-control"
                                   placeholder="Any additional details…" value="<?= h($formData['note'] ?? '') ?>">
                        </div>
                    </div>
                    <div class="form-actions">
                        <a href="/expenses.php" class="btn btn-outline">Cancel</a>
                        <button type="submit" class="btn btn-primary">💾 <?= $isEdit ? 'Update Expense' : 'Save Expense' ?></button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <?php
    renderFooter();
    exit;
}

// ===================================================================
// LIST Action (Default)
// ===================================================================
$search  = getStr('search');
$cat     = getStr('category');
$pm      = getStr('payment_method');
$dateFrom= getStr('date_from');
$dateTo  = getStr('date_to');
$amtMin  = getStr('amount_min');
$amtMax  = getStr('amount_max');
$sort    = getStr('sort', 'latest');

if (!inAllowed($sort, allowedSortOptions())) $sort = 'latest';
$sortMap = [
    'latest'  => 'expense_date DESC, e.created_at DESC',
    'oldest'  => 'expense_date ASC,  e.created_at ASC',
    'highest' => 'amount DESC',
    'lowest'  => 'amount ASC',
];
$orderBy = $sortMap[$sort];

$params = [':uid' => $userId];
$where  = 'WHERE e.user_id = :uid';

if ($search !== '') {
    $where .= ' AND (e.title LIKE :search OR e.note LIKE :search2)';
    $params[':search']  = '%' . $search . '%';
    $params[':search2'] = '%' . $search . '%';
}
if ($cat !== '' && inAllowed($cat, allowedCategories())) {
    $where .= ' AND e.category = :cat';
    $params[':cat'] = $cat;
}
if ($pm !== '' && inAllowed($pm, allowedPaymentMethods())) {
    $where .= ' AND e.payment_method = :pm';
    $params[':pm'] = $pm;
}
if ($dateFrom !== '') {
    $where .= ' AND e.expense_date >= :date_from';
    $params[':date_from'] = $dateFrom;
}
if ($dateTo !== '') {
    $where .= ' AND e.expense_date <= :date_to';
    $params[':date_to'] = $dateTo;
}
if ($amtMin !== '' && is_numeric($amtMin)) {
    $where .= ' AND e.amount >= :amt_min';
    $params[':amt_min'] = (float)$amtMin;
}
if ($amtMax !== '' && is_numeric($amtMax)) {
    $where .= ' AND e.amount <= :amt_max';
    $params[':amt_max'] = (float)$amtMax;
}

// Pagination
$perPage     = 10;
$page        = max(1, (int)getStr('page', '1'));
$offset      = ($page - 1) * $perPage;

$countStmt = $db->prepare("SELECT COUNT(*) FROM expenses e $where");
$countStmt->execute($params);
$totalRows  = (int)$countStmt->fetchColumn();
$totalPages = (int)ceil($totalRows / $perPage);

$params[':limit']  = $perPage;
$params[':offset'] = $offset;
$stmt = $db->prepare("SELECT e.* FROM expenses e $where ORDER BY $orderBy LIMIT :limit OFFSET :offset");
foreach ($params as $key => $val) {
    $type = ($key === ':limit' || $key === ':offset') ? PDO::PARAM_INT : PDO::PARAM_STR;
    $stmt->bindValue($key, $val, $type);
}
$stmt->execute();
$expenses = $stmt->fetchAll();

$sumParams = $params;
unset($sumParams[':limit'], $sumParams[':offset']);
$sumStmt = $db->prepare("SELECT COALESCE(SUM(e.amount),0) FROM expenses e $where");
$sumStmt->execute($sumParams);
$filteredTotal = (float)$sumStmt->fetchColumn();

renderHeader('Expenses');
?>

<div class="page-header">
    <div>
        <h1 class="page-title">Expenses</h1>
        <p class="page-subtitle"><?= $totalRows ?> record<?= $totalRows !== 1 ? 's' : '' ?> found</p>
    </div>
    <a href="/expenses.php?action=add" class="btn btn-primary">+ Add Expense</a>
</div>

<?= renderFlash() ?>

<!-- ── Filter Panel ── -->
<div class="card filter-card">
    <form method="GET" action="/expenses.php" id="filterForm">
        <input type="hidden" name="action" value="list">
        <div class="filter-grid">
            <div class="form-group">
                <label for="search">Search</label>
                <input type="text" id="search" name="search" class="form-control"
                       placeholder="Search expenses…" value="<?= h($search) ?>">
            </div>
            <div class="form-group">
                <label for="category">Category</label>
                <select id="category" name="category" class="form-control">
                    <option value="">All Categories</option>
                    <?php foreach (allowedCategories() as $c): ?>
                        <option value="<?= h($c) ?>" <?= $cat === $c ? 'selected' : '' ?>><?= h($c) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="payment_method">Payment Method</label>
                <select id="payment_method" name="payment_method" class="form-control">
                    <option value="">All Methods</option>
                    <?php foreach (allowedPaymentMethods() as $m): ?>
                        <option value="<?= h($m) ?>" <?= $pm === $m ? 'selected' : '' ?>><?= h($m) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="date_from">From Date</label>
                <input type="date" id="date_from" name="date_from" class="form-control" value="<?= h($dateFrom) ?>">
            </div>
            <div class="form-group">
                <label for="date_to">To Date</label>
                <input type="date" id="date_to" name="date_to" class="form-control" value="<?= h($dateTo) ?>">
            </div>
            <div class="form-group">
                <label for="amount_min">Min Amount (₹)</label>
                <input type="number" id="amount_min" name="amount_min" class="form-control"
                       placeholder="0" value="<?= h($amtMin) ?>" min="0">
            </div>
            <div class="form-group">
                <label for="amount_max">Max Amount (₹)</label>
                <input type="number" id="amount_max" name="amount_max" class="form-control"
                       placeholder="Any" value="<?= h($amtMax) ?>" min="0">
            </div>
            <div class="form-group">
                <label for="sort">Sort By</label>
                <select id="sort" name="sort" class="form-control">
                    <option value="latest"  <?= $sort==='latest'  ?'selected':''?>>Latest First</option>
                    <option value="oldest"  <?= $sort==='oldest'  ?'selected':''?>>Oldest First</option>
                    <option value="highest" <?= $sort==='highest' ?'selected':''?>>Highest Amount</option>
                    <option value="lowest"  <?= $sort==='lowest'  ?'selected':''?>>Lowest Amount</option>
                </select>
            </div>
        </div>
        <div class="filter-actions">
            <button type="submit" class="btn btn-primary">Apply Filters</button>
            <a href="/expenses.php" class="btn btn-outline">Clear All</a>
        </div>
    </form>
</div>

<!-- ── Filtered Total ── -->
<?php if ($totalRows > 0): ?>
<div class="filter-total">
    Showing <strong><?= $totalRows ?></strong> expense<?= $totalRows !==1?'s':'' ?> totalling
    <strong><?= formatCurrency($filteredTotal) ?></strong>
</div>
<?php endif; ?>

<!-- ── Expenses Table ── -->
<div class="card">
    <div class="card-body no-pad">
        <?php if (empty($expenses)): ?>
            <div class="empty-state">
                <span class="empty-icon">🔍</span>
                <p>No expenses match your search.</p>
                <a href="/expenses.php" class="btn btn-outline btn-sm">Clear Filters</a>
            </div>
        <?php else: ?>
        <div class="table-responsive">
            <table class="data-table" id="expenseTable">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Title</th>
                        <th>Category</th>
                        <th>Payment</th>
                        <th>Date</th>
                        <th>Amount</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($expenses as $i => $exp): ?>
                    <tr>
                        <td><?= $offset + $i + 1 ?></td>
                        <td>
                            <div class="cell-title"><?= h($exp['title']) ?></div>
                            <?php if ($exp['note']): ?>
                                <div class="cell-note"><?= h(mb_strimwidth($exp['note'], 0, 60, '…')) ?></div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="badge badge-cat">
                                <?= $catIcons[$exp['category']] ?? '📌' ?> <?= h($exp['category']) ?>
                            </span>
                        </td>
                        <td><?= h($exp['payment_method']) ?></td>
                        <td><?= formatDate($exp['expense_date']) ?></td>
                        <td class="amount-cell"><?= formatCurrency($exp['amount']) ?></td>
                        <td>
                            <div class="action-btns">
                                <a href="/expenses.php?action=edit&id=<?= $exp['id'] ?>"
                                   class="btn btn-sm btn-outline" title="Edit">✏️ Edit</a>
                                <button class="btn btn-sm btn-danger"
                                        onclick="if(confirm('Are you sure you want to delete \'<?= h(addslashes($exp['title'])) ?>\'?')) { window.location.href='/expenses.php?action=delete&id=<?= $exp['id'] ?>'; }"
                                        title="Delete">🗑</button>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <?php if ($totalPages > 1): ?>
        <div class="pagination">
            <?php
            $baseUrl = '/expenses.php?' . http_build_query(array_filter([
                'action' => 'list', 'search' => $search, 'category' => $cat,
                'payment_method' => $pm, 'date_from' => $dateFrom,
                'date_to' => $dateTo, 'amount_min' => $amtMin,
                'amount_max' => $amtMax, 'sort' => $sort
            ]));
            for ($p = 1; $p <= $totalPages; $p++):
            ?>
                <a href="<?= $baseUrl ?>&page=<?= $p ?>"
                   class="page-btn <?= $p === $page ? 'active' : '' ?>"><?= $p ?></a>
            <?php endfor; ?>
        </div>
        <?php endif; ?>
        <?php endif; ?>
    </div>
</div>

<?php renderFooter(); ?>
