<?php
/**
 * auth.php – Handles Login, Register, and Logout
 */
require_once __DIR__ . '/core.php';

$action = $_GET['action'] ?? 'login';

// If already logged in (and not logging out), go to dashboard
if (isset($_SESSION['user_id']) && $action !== 'logout') {
    header('Location: /dashboard.php');
    exit;
}

// -------------------------------------------------------------------
// LOGOUT ROUTINE
// -------------------------------------------------------------------
if ($action === 'logout') {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params['path'], $params['domain'],
            $params['secure'], $params['httponly']
        );
    }
    session_destroy();
    header('Location: /auth.php?action=login');
    exit;
}

// -------------------------------------------------------------------
// LOGIN & REGISTER SHARED VARS
// -------------------------------------------------------------------
$errors   = [];
$email    = '';
$fullName = '';

// -------------------------------------------------------------------
// FORM SUBMISSION HANDLING
// -------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $db = getDB();

    if ($action === 'login') {
        $email    = postStr('email');
        $password = postStr('password');

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Please enter a valid email address.';
        } elseif (empty($password)) {
            $errors[] = 'Password is required.';
        } else {
            $stmt = $db->prepare('SELECT id, full_name, password FROM users WHERE email = ? LIMIT 1');
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password'])) {
                session_regenerate_id(true);
                $_SESSION['user_id']    = $user['id'];
                $_SESSION['user_name']  = $user['full_name'];
                $_SESSION['user_email'] = $email;
                setFlash('success', 'Welcome back, ' . $user['full_name'] . '! 👋');
                header('Location: /dashboard.php');
                exit;
            } else {
                $errors[] = 'Invalid email or password. Please try again.';
            }
        }
    } elseif ($action === 'register') {
        $fullName = postStr('full_name');
        $email    = postStr('email');
        $password = postStr('password');
        $confirm  = postStr('confirm_password');

        if (strlen($fullName) < 2 || strlen($fullName) > 100)
            $errors[] = 'Full name must be between 2 and 100 characters.';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL))
            $errors[] = 'Please enter a valid email address.';
        if (strlen($password) < 8)
            $errors[] = 'Password must be at least 8 characters.';
        if ($password !== $confirm)
            $errors[] = 'Passwords do not match.';

        if (empty($errors)) {
            $stmt = $db->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                $errors[] = 'An account with this email already exists.';
            } else {
                $hashed = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
                $ins = $db->prepare('INSERT INTO users (full_name, email, password) VALUES (?, ?, ?)');
                $ins->execute([$fullName, $email, $hashed]);
                
                $_SESSION['user_id']   = $db->lastInsertId();
                $_SESSION['user_name'] = $fullName;
                $_SESSION['user_email']= $email;
                setFlash('success', 'Welcome to SpendWise, ' . $fullName . '! 🎉');
                header('Location: /dashboard.php');
                exit;
            }
        }
    }
}

// -------------------------------------------------------------------
// HTML RENDERING
// -------------------------------------------------------------------
$pageTitle = $action === 'register' ? 'Register | SpendWise' : 'Login | SpendWise';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Access SpendWise to manage your expenses.">
    <title><?= h($pageTitle) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body class="auth-body">
<div class="auth-container">
    <!-- Left Panel -->
    <div class="auth-panel auth-panel-left">
        <a href="/" class="auth-brand">💰 SpendWise</a>
        <div class="auth-panel-content">
            <?php if ($action === 'register'): ?>
                <h2>Join SpendWise</h2>
                <p>Create a free account and take the first step towards financial freedom.</p>
                <ul class="auth-perks">
                    <li>✓ Free forever, no credit card needed</li>
                    <li>✓ Bank-level password security</li>
                    <li>✓ Track unlimited expenses</li>
                    <li>✓ Beautiful analytics dashboard</li>
                </ul>
            <?php else: ?>
                <h2>Welcome Back!</h2>
                <p>Log in to your account to continue tracking your expenses and reach your financial goals.</p>
                <div class="auth-stats">
                    <div class="auth-stat"><span>💰</span><p>Expense Tracking</p></div>
                    <div class="auth-stat"><span>📊</span><p>Smart Analytics</p></div>
                    <div class="auth-stat"><span>🔒</span><p>Secure & Private</p></div>
                </div>
            <?php endif; ?>
        </div>
    </div>
    <!-- Right Panel – Form -->
    <div class="auth-panel auth-panel-right">
        <div class="auth-form-wrap">
            <h1 class="auth-title"><?= $action === 'register' ? 'Create Account' : 'Sign In' ?></h1>
            <p class="auth-subtitle">
                <?php if ($action === 'register'): ?>
                    Already have an account? <a href="/auth.php?action=login">Log in</a>
                <?php else: ?>
                    New here? <a href="/auth.php?action=register">Create a free account</a>
                <?php endif; ?>
            </p>

            <?= renderFlash() ?>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-error">
                    <?php foreach ($errors as $e): ?><p>✕ <?= h($e) ?></p><?php endforeach; ?>
                </div>
            <?php endif; ?>

            <form action="/auth.php?action=<?= h($action) ?>" method="POST" id="authForm" novalidate>
                <?php if ($action === 'register'): ?>
                    <div class="form-group">
                        <label for="full_name">Full Name</label>
                        <input type="text" id="full_name" name="full_name" class="form-control"
                               placeholder="John Doe" value="<?= h($fullName) ?>"
                               required autocomplete="name">
                        <span class="field-error" id="err-name"></span>
                    </div>
                <?php endif; ?>

                <div class="form-group">
                    <label for="email">Email Address</label>
                    <input type="email" id="email" name="email" class="form-control"
                           placeholder="you@example.com" value="<?= h($email) ?>"
                           required autocomplete="email">
                    <span class="field-error" id="err-email"></span>
                </div>
                <div class="form-group">
                    <label for="password">Password</label>
                    <div class="input-with-icon">
                        <input type="password" id="password" name="password" class="form-control"
                               placeholder="<?= $action === 'register' ? 'Minimum 8 characters' : 'Your password' ?>" 
                               required autocomplete="<?= $action === 'register' ? 'new-password' : 'current-password' ?>">
                        <button type="button" class="toggle-password" data-target="password">👁</button>
                    </div>
                    <span class="field-error" id="err-password"></span>
                    <?php if ($action === 'register'): ?>
                        <div class="password-strength" id="passwordStrength">
                            <div class="strength-bar"><div class="strength-fill" id="strengthFill"></div></div>
                            <span id="strengthText"></span>
                        </div>
                    <?php endif; ?>
                </div>
                
                <?php if ($action === 'register'): ?>
                    <div class="form-group">
                        <label for="confirm_password">Confirm Password</label>
                        <div class="input-with-icon">
                            <input type="password" id="confirm_password" name="confirm_password" class="form-control"
                                   placeholder="Repeat your password" required autocomplete="new-password">
                            <button type="button" class="toggle-password" data-target="confirm_password">👁</button>
                        </div>
                        <span class="field-error" id="err-confirm"></span>
                    </div>
                <?php endif; ?>

                <button type="submit" class="btn btn-primary btn-full" id="authBtn">
                    <span class="btn-text"><?= $action === 'register' ? 'Create Account' : 'Sign In' ?></span>
                    <span class="btn-loader" style="display:none">⏳</span>
                </button>
            </form>

            <?php if ($action === 'login'): ?>
                <div class="auth-demo-hint">
                    <p><strong>Demo:</strong> alice@example.com | Test@1234</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
<script src="/assets/js/script.js"></script>
</body>
</html>
