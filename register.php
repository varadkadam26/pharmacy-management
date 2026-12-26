<?php
require_once __DIR__ . '/db_Config/bootstrap.php';
require_once __DIR__ . '/db_Config/config.php';
require_once __DIR__ . '/includes/mailer.php';

$error = '';
$formData = [
    'firstName' => '',
    'lastname' => '',
    'username' => '',
    'email' => '',
];

if (isset($_POST['Submit_frm'])) {
    $formData['firstName'] = trim((string)($_POST['firstName'] ?? ''));
    $formData['lastname'] = trim((string)($_POST['lastname'] ?? ''));
    $formData['username'] = trim((string)($_POST['username'] ?? ''));
    $formData['email'] = trim((string)($_POST['email'] ?? ''));
    $pWord = (string)($_POST['pword'] ?? '');
    $confirmPwd = (string)($_POST['confirmPassword'] ?? '');

    if (!verify_csrf()) {
        $error = 'Invalid security token. Please refresh and try again.';
    } elseif ($formData['firstName'] === '' || $formData['lastname'] === '' || $formData['username'] === '' || $formData['email'] === '' || $pWord === '' || $confirmPwd === '') {
        $error = 'Please fill in all fields.';
    } elseif (!preg_match('/^[a-zA-Z0-9_.-]{3,50}$/', $formData['username'])) {
        $error = 'Username must be 3–50 characters (letters, numbers, _, ., -).';
    } elseif (!filter_var($formData['email'], FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (strlen($pWord) < 8) {
        $error = 'Password must be at least 8 characters long.';
    } elseif ($pWord !== $confirmPwd) {
        $error = 'Passwords do not match.';
    } else {
        $stmt = $Connection->prepare('SELECT user_name FROM User_info WHERE user_name = ? OR email = ? LIMIT 1');
        $stmt->bind_param('ss', $formData['username'], $formData['email']);
        $stmt->execute();
        $exists = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($exists) {
            $error = 'Username or email is already registered.';
        } else {
            $hashedPassword = password_hash($pWord, PASSWORD_DEFAULT);
            $accStatus = 'Active';
            $userType = 'Customer';

            $insert = $Connection->prepare(
                'INSERT INTO User_info (user_name, first_name, last_name, email, password, acc_status, user_type)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            $insert->bind_param(
                'sssssss',
                $formData['username'],
                $formData['firstName'],
                $formData['lastname'],
                $formData['email'],
                $hashedPassword,
                $accStatus,
                $userType
            );

            if ($insert->execute()) {
                $insert->close();
                send_registration_email($formData['email'], $formData['firstName'], $formData['username']);
                flash_set('success', 'Account created successfully! Please sign in.');
                redirect('./signin.php');
            } else {
                $insert->close();
                $error = 'Registration failed. Please try again.';
            }
        }
    }
}
$pxPageTitle = 'Create Account';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php include __DIR__ . '/includes/ui_head.php'; ?>
</head>
<body>
    <div class="px-auth-shell">
        <aside class="px-auth-visual">
            <img src="./Images/product-image-slider-2.jpg" alt="" class="px-auth-visual-bg">
            <a href="index.php" class="px-brand">
                <img src="./Images/Pharmacy X.png" alt="PharmacyX" style="height:30px; filter:brightness(0) invert(1);">
            </a>
            <div style="max-width:400px;">
                <span class="px-eyebrow px-eyebrow--light">Join PharmacyX</span>
                <h2 class="px-h2 px-mt-1" style="color:#f7f4ee;">Personal care, <em>simplified</em>.</h2>
                <p style="margin-top:16px; color:rgba(247,244,238,0.72); font-size:14.5px; line-height:1.7;">
                    Create a customer account to order essentials, upload prescriptions privately, and receive timely order updates.
                </p>
            </div>
            <p style="font-size:12px; color:rgba(247,244,238,0.52);">&copy; <?php echo date('Y'); ?> PharmacyX</p>
        </aside>

        <main class="px-auth-panel">
            <div class="px-auth-box px-auth-box--wide px-enter">
                <span class="px-eyebrow">Registration</span>
                <h1>Create your account</h1>
                <p class="px-auth-sub">Complete the details below to get started.</p>

                <?php if ($error !== ''): ?>
                    <div class="px-alert px-alert--error"><?php echo e($error); ?></div>
                <?php endif; ?>

                <form action="register.php" method="POST" id="registrationForm">
                    <?php echo csrf_field(); ?>
                    <div class="px-form-grid">
                        <div class="px-field">
                            <label for="firstName">First Name</label>
                            <input type="text" id="firstName" class="px-input" name="firstName" placeholder="First name" value="<?php echo e($formData['firstName']); ?>" required>
                        </div>
                        <div class="px-field">
                            <label for="lastname">Last Name</label>
                            <input type="text" id="lastname" class="px-input" name="lastname" placeholder="Last name" value="<?php echo e($formData['lastname']); ?>" required>
                        </div>
                    </div>

                    <div class="px-form-grid">
                        <div class="px-field">
                            <label for="username">Username</label>
                            <input type="text" id="username" class="px-input" name="username" placeholder="Choose a username" value="<?php echo e($formData['username']); ?>" required>
                        </div>
                        <div class="px-field">
                            <label for="email">Email Address</label>
                            <input type="email" id="email" class="px-input" name="email" placeholder="you@example.com" value="<?php echo e($formData['email']); ?>" required>
                        </div>
                    </div>

                    <div class="px-form-grid">
                        <div class="px-field">
                            <label for="password">Password</label>
                            <input type="password" id="password" class="px-input" name="pword" placeholder="Minimum 8 characters" minlength="8" required>
                        </div>
                        <div class="px-field">
                            <label for="confirmPassword">Confirm Password</label>
                            <input type="password" id="confirmPassword" class="px-input" name="confirmPassword" placeholder="Re-enter password" minlength="8" required>
                        </div>
                    </div>

                    <button type="submit" name="Submit_frm" id="submit" class="px-btn px-btn-primary px-btn-block px-mt-1">Create Account</button>
                </form>

                <p class="px-mt-3 px-text-sm px-text-muted" style="text-align:center;">
                    Already have an account? <a href="./signin.php" class="px-auth-link">Sign in</a>
                </p>
            </div>
        </main>
    </div>
    <script src="./JS/motion.js" defer></script>
</body>
</html>
