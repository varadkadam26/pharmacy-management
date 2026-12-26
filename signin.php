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
                    $errors = 'Account is deactivated. Contact <a href="./contact.php">HERE</a>';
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
                $errors = 'Invalid Username or Password';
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
  <title>Sign In</title>
  <link rel="stylesheet" href="./CSS/signin.css">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
  <link rel="icon" type="image/png" sizes="32x32" href="./Images/Pharmacy X Icon.png">
  <link rel="icon" type="image/png" sizes="16x16" href="./Images/Pharmacy X Icon.png">
</head>
<body>
  <div class="container-top">
    <div class="main-container">
      <div class="container">
        <div class="login-container">
          <div class="login-image-container">
            <img src="./Images/Login-image.jpg" alt="PharmacyX Login" class="login-image">
          </div>
          <div class="login-form">
            <form action="signin.php" method="post">
              <?php echo csrf_field(); ?>
              <h3 class="login-heading">Log In</h3>
              <?php if ($flash): ?>
                <p style="color: <?php echo $flash['type'] === 'success' ? '#0b7a3b' : '#b42318'; ?>; text-align: center; margin-bottom: 10px;">
                  <?php echo e($flash['message']); ?>
                </p>
              <?php endif; ?>
              <div class="login-inputs-box">
                <input type="text" class="username-box" name="username" placeholder="Username" required autocomplete="username">
                <input type="password" class="username-box" name="password" placeholder="Password" id="password" required autocomplete="current-password">
              </div>
              <div class="special-tasks">
                <div class="remember-me">
                  <input type="checkbox" class="remember-me" id="showpw" onclick="showPassword()">
                  <h4 class="remember-me-content">Show Password</h4>
                </div>
                <a href="./forgot_password.php" style="font-size:13px; color:#0098DA; text-decoration:none;">Forgot Password?</a>
              </div>
              <div class="login-button-container">
                <button type="submit" name="signin" class="login-button">Login</button>
              </div>

              <div class="signup-container">
                <h3 class="signup-heading">Still don't have an account?</h3>
                <div class="signup-button-container">
                  <a href="./register.php" class="signup-button">Sign Up</a>
                </div>

                <?php if ($errors !== ''): ?>
                  <p class="error"><?php echo $errors; ?></p>
                <?php endif; ?>

                <div class="pages-container">
                  <a href="./t&amp;c.php" class="page-links">Terms &amp; Conditions</a>
                  <h4 class="middle-section">||</h4>
                  <a href="./privacyPolicy.php" class="page-links">Privacy Policy</a>
                </div>
              </div>
            </form>
          </div>
        </div>
      </div>
    </div>
  </div>
  <script src="./JS/signin.js"></script>
</body>
</html>
