<?php
require_once __DIR__ . '/db_Config/bootstrap.php';
require_once __DIR__ . '/db_Config/config.php';
require_once __DIR__ . '/includes/mailer.php';

$message = '';
$messageType = 'info';

if (isset($_POST['request_reset'])) {
    if (!verify_csrf()) {
        $message = 'Invalid security token. Please refresh and try again.';
        $messageType = 'error';
    } else {
        $email = trim((string)($_POST['email'] ?? ''));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $message = 'Please enter a valid email address.';
            $messageType = 'error';
        } else {
            $stmt = $Connection->prepare('SELECT user_name, first_name, email FROM User_info WHERE email = ? LIMIT 1');
            $stmt->bind_param('s', $email);
            $stmt->execute();
            $user = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if ($user) {
                $rawToken = bin2hex(random_bytes(32));
                $tokenHash = hash('sha256', $rawToken);
                $expiresAt = date('Y-m-d H:i:s', time() + 3600);

                $del = $Connection->prepare('DELETE FROM password_resets WHERE user_name = ?');
                $del->bind_param('s', $user['user_name']);
                $del->execute();
                $del->close();

                $ins = $Connection->prepare(
                    'INSERT INTO password_resets (user_name, token_hash, expires_at) VALUES (?, ?, ?)'
                );
                $ins->bind_param('sss', $user['user_name'], $tokenHash, $expiresAt);
                $ins->execute();
                $ins->close();

                $cfg = get_email_config();
                $baseUrl = $cfg['site_url'] !== ''
                    ? $cfg['site_url']
                    : (((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://') . ($_SERVER['HTTP_HOST'] ?? 'localhost'));
                $resetLink = $baseUrl . '/reset_password.php?token=' . urlencode($rawToken);

                send_password_reset_email($user['email'], $user['first_name'], $resetLink);
            }

            $message = 'If an account matches that email, a password reset link has been sent.';
            $messageType = 'success';
        }
    }
}
$pxPageTitle = 'Forgot Password';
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
                <span class="px-eyebrow px-eyebrow--light">Account Recovery</span>
                <h2 class="px-h2 px-mt-1" style="color:#f7f4ee;">Reset your password <em>safely</em>.</h2>
                <p style="margin-top:16px; color:rgba(247,244,238,0.72); font-size:14.5px; line-height:1.7;">
                    We'll email a single-use recovery link that expires after 1 hour.
                </p>
            </div>
            <p style="font-size:12px; color:rgba(247,244,238,0.52);">&copy; <?php echo date('Y'); ?> PharmacyX</p>
        </aside>

        <main class="px-auth-panel">
            <div class="px-auth-box px-enter">
                <span class="px-eyebrow">Recovery</span>
                <h1>Forgot password</h1>
                <p class="px-auth-sub">Enter your registered email address to receive a reset link.</p>

                <?php if ($message !== ''): ?>
                    <div class="px-alert <?php echo $messageType === 'error' ? 'px-alert--error' : 'px-alert--success'; ?>">
                        <?php echo e($message); ?>
                    </div>
                <?php endif; ?>

                <form action="forgot_password.php" method="post">
                    <?php echo csrf_field(); ?>
                    <div class="px-field">
                        <label for="email">Email Address</label>
                        <input type="email" id="email" class="px-input" name="email" placeholder="you@example.com" required>
                    </div>
                    <button type="submit" name="request_reset" class="px-btn px-btn-primary px-btn-block">Send Reset Link</button>
                </form>

                <p class="px-mt-3 px-text-sm px-text-muted" style="text-align:center;">
                    <a href="./signin.php" class="px-auth-link">Back to Sign In</a>
                </p>
            </div>
        </main>
    </div>
    <script src="./JS/motion.js" defer></script>
</body>
</html>
