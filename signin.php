<?php
require_once __DIR__ . '/db_Config/bootstrap.php';
require_once __DIR__ . '/db_Config/config.php';

$errors = '';
$flash = flash_get();

if (isset($_POST['signin'])) {
    if (!verify_csrf()) {
        $errors = 'Invalid security token. Please refresh the page and try again.';
    } else {
        $user_name = trim((string)($_POST['username'] ?? ''));
        $password = (string)($_POST['password'] ?? '');
        $ip = client_ip();

        if ($user_name === '' || $password === '') {
            $errors = 'Please enter both username and password.';
        } elseif (is_rate_limited($Connection, $ip, $user_name)) {
            $errors = 'Too many failed login attempts. Please try again in 15 minutes.';
        } else {
            $stmt = $Connection->prepare(
                'SELECT user_name, first_name, profilepic_url, user_type, acc_status, password
                 FROM User_info WHERE user_name = ? LIMIT 1'
            );
            $stmt->bind_param('s', $user_name);
            $stmt->execute();
            $row = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if ($row && verify_and_upgrade_password($Connection, $row['user_name'], $password, $row['password'])) {
                if ($row['acc_status'] !== 'Active') {
                    $errors = 'Account is deactivated. Contact <a href="./contact.php" class="px-auth-link">support</a>.';
                } else {
                    clear_login_attempts($Connection, $ip, $row['user_name']);
                    session_regenerate_id(true);

                    $_SESSION['username'] = $row['user_name'];
                    $_SESSION['firstname'] = $row['first_name'];
                    $_SESSION['profilePic_url'] = $row['profilepic_url'];
                    $_SESSION['user_type'] = $row['user_type'];

                    if ($row['user_type'] === 'Admin') {
                        redirect('./admin_DB.php');
                    } elseif ($row['user_type'] === 'Customer') {
                        redirect('./products.php');
                    } elseif ($row['user_type'] === 'Manager') {
                        redirect('./manager_DB.php');
                    } else {
                        destroy_session_securely();
                        $errors = 'Invalid account type. Please contact support.';
                    }
                }
            } else {
                record_login_attempt($Connection, $ip, $user_name);
                $errors = 'Invalid username or password.';
            }
        }
    }
}
$pxPageTitle = 'Sign In';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php include __DIR__ . '/includes/ui_head.php'; ?>
</head>
<body>
    <div class="px-auth-shell">
        <aside class="px-auth-visual">
            <img src="./Images/Login-image.jpg" alt="" class="px-auth-visual-bg">
            <a href="index.php" class="px-brand">
                <img src="./Images/Pharmacy X.png" alt="PharmacyX" style="height:30px; filter:brightness(0) invert(1);">
            </a>
            <div style="max-width:400px;">
                <span class="px-eyebrow px-eyebrow--light">Member Access</span>
                <h2 class="px-h2 px-mt-1" style="color:#f7f4ee;">Welcome back to <em>calm</em>, private care.</h2>
                <p style="margin-top:16px; color:rgba(247,244,238,0.72); font-size:14.5px; line-height:1.7;">
                    Access your order history, upload prescriptions securely, and manage deliveries from your PharmacyX account.
                </p>
            </div>
            <p style="font-size:12px; color:rgba(247,244,238,0.52);">&copy; <?php echo date('Y'); ?> PharmacyX</p>
        </aside>

        <main class="px-auth-panel">
            <div class="px-auth-box px-enter">
                <span class="px-eyebrow">Sign In</span>
                <h1>Access your account</h1>
                <p class="px-auth-sub">Enter your username and password to continue.</p>

                <?php if ($flash): ?>
                    <div class="px-alert <?php echo $flash['type'] === 'success' ? 'px-alert--success' : 'px-alert--error'; ?>">
                        <?php echo e($flash['message']); ?>
                    </div>
                <?php endif; ?>
                <?php if ($errors !== ''): ?>
                    <div class="px-alert px-alert--error"><?php echo $errors; ?></div>
                <?php endif; ?>

                <form action="signin.php" method="post">
                    <?php echo csrf_field(); ?>
                    <div class="px-field">
                        <label for="username">Username</label>
                        <input type="text" id="username" class="px-input" name="username" placeholder="Your username" required autocomplete="username">
                    </div>

                    <div class="px-field">
                        <label for="password">Password</label>
                        <div class="px-password-wrap">
                            <input type="password" id="password" class="px-input" name="password" placeholder="Your password" required autocomplete="current-password">
                            <button type="button" class="px-password-toggle" data-toggle-password="password" aria-label="Show password">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                            </button>
                        </div>
                    </div>

                    <div class="px-auth-meta-row">
                        <a href="./forgot_password.php" class="px-auth-link">Forgot password?</a>
                        <a href="./index.php" class="px-text-muted">Return home</a>
                    </div>

                    <button type="submit" name="signin" class="px-btn px-btn-primary px-btn-block">Sign In</button>
                </form>

                <p class="px-mt-3 px-text-sm px-text-muted" style="text-align:center;">
                    New to PharmacyX? <a href="./register.php" class="px-auth-link">Create an account</a>
                </p>
                <p class="px-mt-2 px-text-sm px-text-muted" style="text-align:center; font-size:12px;">
                    <a href="./t&amp;c.php">Terms &amp; Conditions</a> &middot; <a href="./privacyPolicy.php">Privacy Policy</a>
                </p>
            </div>
        </main>
    </div>
    <script src="./JS/motion.js" defer></script>
</body>
</html>
