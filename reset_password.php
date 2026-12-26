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
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password</title>
    <link rel="stylesheet" href="./CSS/signin.css">
    <link rel="icon" type="image/png" sizes="32x32" href="./Images/Pharmacy X Icon.png">
</head>
<body>
    <div class="container-top">
        <div class="main-container">
            <div class="container">
                <div class="login-container">
                    <div class="login-image-container">
                        <img src="./Images/Login-image.jpg" alt="PharmacyX" class="login-image">
                    </div>
                    <div class="login-form">
                        <form action="reset_password.php" method="post">
                            <?php echo csrf_field(); ?>
                            <input type="hidden" name="token" value="<?php echo e($token); ?>">
                            <h3 class="login-heading">Reset Password</h3>
                            <?php if ($error !== ''): ?>
                                <p class="error"><?php echo e($error); ?></p>
                            <?php endif; ?>
                            <?php if ($tokenValid): ?>
                                <div class="login-inputs-box">
                                    <input type="password" class="username-box" name="new_password" placeholder="New password (min 8 chars)" minlength="8" required>
                                    <input type="password" class="username-box" name="confirm_password" placeholder="Confirm new password" minlength="8" required>
                                </div>
                                <div class="login-button-container">
                                    <button type="submit" name="reset_password" class="login-button">Update Password</button>
                                </div>
                            <?php endif; ?>
                            <div class="signup-container">
                                <div class="signup-button-container">
                                    <a href="./signin.php" class="signup-button">Back to Sign In</a>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>

