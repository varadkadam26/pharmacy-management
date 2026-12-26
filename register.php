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
        $error = 'Username must be 3-50 characters (letters, numbers, _, ., -).';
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
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register</title>
    <link rel="stylesheet" href="./CSS/index.css">
    <link rel="stylesheet" href="./CSS/register.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
    <link rel="icon" type="image/png" sizes="32x32" href="./Images/Pharmacy X Icon.png">
    <link rel="icon" type="image/png" sizes="16x16" href="./Images/Pharmacy X Icon.png">
</head>
<body>
<div class="container">
    <h2>Registration</h2>
    <?php if ($error !== ''): ?>
        <p style="color: #b42318; text-align: center; margin-bottom: 12px;"><?php echo e($error); ?></p>
    <?php endif; ?>

    <form action="register.php" method="POST" id="registrationForm">
        <?php echo csrf_field(); ?>
        <div class="form-row">
            <div class="form-column">
                <div class="form-group">
                    <label for="firstName">First Name</label>
                    <input type="text" id="firstName" name="firstName" placeholder="Enter Your First Name" value="<?php echo e($formData['firstName']); ?>" required>
                </div>

                <div class="form-group">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" placeholder="Enter Your Username" value="<?php echo e($formData['username']); ?>" required>
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="pword" placeholder="Minimum of 8 characters" minlength="8" required>
                </div>
            </div>

            <div class="form-column">
                <div class="form-group">
                    <label for="lastname">Last Name</label>
                    <input type="text" id="lastname" name="lastname" placeholder="Enter Your Last Name" value="<?php echo e($formData['lastname']); ?>" required>
                </div>

                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" placeholder="mail@example.com" value="<?php echo e($formData['email']); ?>" required>
                </div>

                <div class="form-group">
                    <label for="confirmPassword">Confirm Password</label>
                    <input type="password" id="confirmPassword" name="confirmPassword" placeholder="Minimum of 8 characters" minlength="8" required>
                </div>
            </div>
        </div>

        <br>
        <button type="submit" name="Submit_frm" id="submit">Create Account</button>
    </form>
</div>
</body>
</html>
