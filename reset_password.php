<?php
require_once __DIR__ . '/db_Config/bootstrap.php';
require_once __DIR__ . '/db_Config/config.php';

$token = trim((string)($_GET['token'] ?? $_POST['token'] ?? ''));
$error = '';
$tokenValid = false;
$username = '';

if ($token !== '' && preg_match('/^[a-f0-9]{64}$/', $token)) {
    $tokenHash = hash('sha256', $token);
    $stmt = $Connection->prepare(
        'SELECT user_name, expires_at FROM password_resets WHERE token_hash = ? AND used_at IS NULL LIMIT 1'
    );
    $stmt->bind_param('s', $tokenHash);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($row && strtotime($row['expires_at']) >= time()) {
        $tokenValid = true;
        $username = (string)$row['user_name'];
    } else {
        $error = 'This password reset link is invalid or has expired.';
    }
} else {
    $error = 'Invalid password reset token.';
}

if ($tokenValid && isset($_POST['reset_password'])) {
    if (!verify_csrf()) {
        $error = 'Invalid security token. Please refresh and try again.';
    } else {
        $newPwd = (string)($_POST['new_password'] ?? '');
        $confirmPwd = (string)($_POST['confirm_password'] ?? '');

        if (strlen($newPwd) < 8) {
            $error = 'Password must be at least 8 characters long.';
        } elseif ($newPwd !== $confirmPwd) {
            $error = 'Passwords do not match.';
        } else {
            $newHash = password_hash($newPwd, PASSWORD_DEFAULT);
            $upd = $Connection->prepare('UPDATE User_info SET password = ? WHERE user_name = ?');
            $upd->bind_param('ss', $newHash, $username);
            $upd->execute();
            $upd->close();

            $tokenHash = hash('sha256', $token);
            $mark = $Connection->prepare('UPDATE password_resets SET used_at = NOW() WHERE token_hash = ?');
            $mark->bind_param('s', $tokenHash);
            $mark->execute();
            $mark->close();

            flash_set('success', 'Password reset successfully! Please sign in with your new password.');
            redirect('./signin.php');
        }
    }
}
$pxPageTitle = 'Reset Password';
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
                <span class="px-eyebrow px-eyebrow--light">Security</span>
                <h2 class="px-h2 px-mt-1" style="color:#f7f4ee;">Choose a <em>strong</em> new password.</h2>
            </div>
            <p style="font-size:12px; color:rgba(247,244,238,0.52);">&copy; <?php echo date('Y'); ?> PharmacyX</p>
        </aside>

        <main class="px-auth-panel">
            <div class="px-auth-box px-enter">
                <span class="px-eyebrow">New Password</span>
                <h1>Reset password</h1>
                <p class="px-auth-sub">Enter a new password of at least 8 characters.</p>

                <?php if ($error !== ''): ?>
                    <div class="px-alert px-alert--error"><?php echo e($error); ?></div>
                <?php endif; ?>

                <?php if ($tokenValid): ?>
                    <form action="reset_password.php" method="post">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="token" value="<?php echo e($token); ?>">
                        <div class="px-field">
                            <label for="new_password">New Password</label>
                            <input type="password" id="new_password" class="px-input" name="new_password" minlength="8" required>
                        </div>
                        <div class="px-field">
                            <label for="confirm_password">Confirm Password</label>
                            <input type="password" id="confirm_password" class="px-input" name="confirm_password" minlength="8" required>
                        </div>
                        <button type="submit" name="reset_password" class="px-btn px-btn-primary px-btn-block">Update Password</button>
                    </form>
                <?php endif; ?>

                <p class="px-mt-3 px-text-sm px-text-muted" style="text-align:center;">
                    <a href="./signin.php" class="px-auth-link">Back to Sign In</a>
                </p>
            </div>
        </main>
    </div>
    <script src="./JS/motion.js" defer></script>
</body>
</html>
