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
            // Always show a generic confirmation message to prevent account enumeration
            $stmt = $Connection->prepare('SELECT user_name, first_name, email FROM User_info WHERE email = ? LIMIT 1');
            $stmt->bind_param('s', $email);
            $stmt->execute();
            $user = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if ($user) {
                $rawToken = bin2hex(random_bytes(32));
                $tokenHash = hash('sha256', $rawToken);
                $expiresAt = date('Y-m-d H:i:s', time() + 3600);

                // Invalidate previous unused tokens for this user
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
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password</title>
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
                        <form action="forgot_password.php" method="post">
                            <?php echo csrf_field(); ?>
                            <h3 class="login-heading">Forgot Password</h3>
                            <?php if ($message !== ''): ?>
                                <p style="text-align:center; margin-bottom:12px; color: <?php echo $messageType === 'error' ? '#b42318' : '#0b7a3b'; ?>;">
                                    <?php echo e($message); ?>
                                </p>
                            <?php endif; ?>
                            <div class="login-inputs-box">
                                <input type="email" class="username-box" name="email" placeholder="Enter your registered email" required>
                            </div>
                            <div class="login-button-container">
                                <button type="submit" name="request_reset" class="login-button">Send Reset Link</button>
                            </div>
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

