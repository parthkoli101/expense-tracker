<?php
/**
 * profile.php – Basic user profile (read from session + users table)
 */
require_once __DIR__ . '/core.php';
requireLogin();

$pageTitle = 'Profile';
$db        = getDB();
$userId    = $_SESSION['user_id'];
$errors    = [];
$successMsg = '';

// Fetch fresh data
$stmt = $db->prepare('SELECT id, full_name, email, created_at FROM users WHERE id = ?');
$stmt->execute([$userId]);
$user = $stmt->fetch();

// Stats
$statsStmt = $db->prepare('
    SELECT COUNT(*) AS cnt, COALESCE(SUM(amount),0) AS total
    FROM expenses WHERE user_id = ?
');
$statsStmt->execute([$userId]);
$stats = $statsStmt->fetch();

// Handle profile update (name only; email change requires re-verification in prod)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_name') {
    $newName = postStr('full_name');
    if (strlen($newName) < 2 || strlen($newName) > 100) {
        $errors[] = 'Full name must be between 2 and 100 characters.';
    } else {
        $upd = $db->prepare('UPDATE users SET full_name = ? WHERE id = ?');
        $upd->execute([$newName, $userId]);
        $_SESSION['user_name'] = $newName;
        $user['full_name'] = $newName;
        setFlash('success', 'Profile name updated! ✅');
        header('Location: /profile.php');
        exit;
    }
}

// Handle password change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'change_password') {
    $current = postStr('current_password');
    $new     = postStr('new_password');
    $confirm = postStr('confirm_password');

    $hash = $db->prepare('SELECT password FROM users WHERE id = ?');
    $hash->execute([$userId]);
    $row  = $hash->fetch();

    if (!password_verify($current, $row['password'])) {
        $errors[] = 'Current password is incorrect.';
    } elseif (strlen($new) < 8) {
        $errors[] = 'New password must be at least 8 characters.';
    } elseif ($new !== $confirm) {
        $errors[] = 'New passwords do not match.';
    } else {
        $hashed = password_hash($new, PASSWORD_BCRYPT, ['cost' => 12]);
        $db->prepare('UPDATE users SET password = ? WHERE id = ?')->execute([$hashed, $userId]);
        setFlash('success', 'Password changed successfully! 🔒');
        header('Location: /profile.php');
        exit;
    }
}

renderHeader($pageTitle);
?>

<div class="page-header">
    <div>
        <h1 class="page-title">My Profile</h1>
        <p class="page-subtitle">Manage your account details</p>
    </div>
</div>

<?= renderFlash() ?>

<?php if (!empty($errors)): ?>
    <div class="alert alert-error">
        <?php foreach ($errors as $e): ?><p>✕ <?= h($e) ?></p><?php endforeach; ?>
    </div>
<?php endif; ?>

<div class="profile-grid">

    <!-- Avatar & Stats -->
    <div class="card profile-stats-card">
        <div class="profile-avatar-wrap">
            <div class="profile-avatar"><?= strtoupper(substr($user['full_name'], 0, 1)) ?></div>
            <h2><?= h($user['full_name']) ?></h2>
            <p class="profile-email"><?= h($user['email']) ?></p>
            <p class="profile-joined">Member since <?= date('M Y', strtotime($user['created_at'])) ?></p>
        </div>
        <div class="profile-stat-row">
            <div class="profile-stat">
                <span class="profile-stat-val"><?= (int)$stats['cnt'] ?></span>
                <span class="profile-stat-lbl">Expenses</span>
            </div>
            <div class="profile-stat">
                <span class="profile-stat-val"><?= formatCurrency($stats['total']) ?></span>
                <span class="profile-stat-lbl">Total Spent</span>
            </div>
        </div>
    </div>

    <!-- Forms -->
    <div class="profile-forms">

        <!-- Update Name -->
        <div class="card">
            <div class="card-header"><h2 class="card-title">Update Name</h2></div>
            <div class="card-body">
                <form action="/profile.php" method="POST">
                    <input type="hidden" name="action" value="update_name">
                    <div class="form-group">
                        <label for="full_name">Full Name</label>
                        <input type="text" id="full_name" name="full_name" class="form-control"
                               value="<?= h($user['full_name']) ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Email Address</label>
                        <input type="email" class="form-control" value="<?= h($user['email']) ?>" disabled>
                        <small class="form-hint">Email cannot be changed.</small>
                    </div>
                    <button type="submit" class="btn btn-primary">Save Changes</button>
                </form>
            </div>
        </div>

        <!-- Change Password -->
        <div class="card">
            <div class="card-header"><h2 class="card-title">Change Password</h2></div>
            <div class="card-body">
                <form action="/profile.php" method="POST">
                    <input type="hidden" name="action" value="change_password">
                    <div class="form-group">
                        <label for="current_password">Current Password</label>
                        <div class="input-with-icon">
                            <input type="password" id="current_password" name="current_password"
                                   class="form-control" required>
                            <button type="button" class="toggle-password" data-target="current_password">👁</button>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="new_password">New Password</label>
                        <div class="input-with-icon">
                            <input type="password" id="new_password" name="new_password"
                                   class="form-control" placeholder="Minimum 8 characters" required>
                            <button type="button" class="toggle-password" data-target="new_password">👁</button>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="confirm_password">Confirm New Password</label>
                        <div class="input-with-icon">
                            <input type="password" id="confirm_password" name="confirm_password"
                                   class="form-control" required>
                            <button type="button" class="toggle-password" data-target="confirm_password">👁</button>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary">🔒 Change Password</button>
                </form>
            </div>
        </div>

        <!-- Danger Zone -->
        <div class="card card-danger">
            <div class="card-header"><h2 class="card-title">Sign Out</h2></div>
            <div class="card-body">
                <p>Click below to safely sign out of your account on this device.</p>
                <a href="/auth.php?action=logout" class="btn btn-danger">Sign Out Now</a>
            </div>
        </div>

    </div><!-- /.profile-forms -->
</div><!-- /.profile-grid -->

<?php renderFooter(); ?>
