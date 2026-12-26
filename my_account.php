<?php
require_once __DIR__ . '/db_Config/bootstrap.php';
require_login('./signin.php');
require_once __DIR__ . '/db_Config/config.php';

$username = (string)$_SESSION['username'];
$notice = '';
$noticeType = 'info';
$flash = flash_get();

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $notice = 'Invalid security token. Please refresh and try again.';
        $noticeType = 'error';
    } elseif (isset($_POST['saveBtn'])) {
        $newFirst = trim((string)($_POST['F_name'] ?? ''));
        $newLast = trim((string)($_POST['L_name'] ?? ''));
        $newPhone = trim((string)($_POST['phone'] ?? ''));
        $newEmail = trim((string)($_POST['email'] ?? ''));

        if ($newFirst === '' || $newLast === '' || !filter_var($newEmail, FILTER_VALIDATE_EMAIL)) {
            $notice = 'Please enter valid name and email details.';
            $noticeType = 'error';
        } else {
            $stmt = $Connection->prepare(
                'UPDATE User_info SET first_name = ?, last_name = ?, email = ?, phone_no = ? WHERE user_name = ?'
            );
            $stmt->bind_param('sssss', $newFirst, $newLast, $newEmail, $newPhone, $username);
            if ($stmt->execute()) {
                $stmt->close();
                $_SESSION['firstname'] = $newFirst;
                flash_set('success', 'Profile updated successfully.');
                redirect('./my_account.php');
            } else {
                $stmt->close();
                $notice = 'Could not update profile. Email may already be in use.';
                $noticeType = 'error';
            }
        }
    } elseif (isset($_POST['changePwBtn'])) {
        $currentPwd = (string)($_POST['pwd'] ?? '');
        $newPwd = (string)($_POST['newPwd'] ?? '');
        $confirmPwd = (string)($_POST['cnfmPwd'] ?? '');

        $stmt = $Connection->prepare('SELECT password FROM User_info WHERE user_name = ? LIMIT 1');
        $stmt->bind_param('s', $username);
        $stmt->execute();
        $userRow = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$userRow || !verify_and_upgrade_password($Connection, $username, $currentPwd, $userRow['password'])) {
            $notice = 'Current password is incorrect.';
            $noticeType = 'error';
        } elseif (strlen($newPwd) < 8) {
            $notice = 'New password must be at least 8 characters long.';
            $noticeType = 'error';
        } elseif ($newPwd !== $confirmPwd) {
            $notice = 'New passwords do not match.';
            $noticeType = 'error';
        } else {
            $newHash = password_hash($newPwd, PASSWORD_DEFAULT);
            $stmt = $Connection->prepare('UPDATE User_info SET password = ? WHERE user_name = ?');
            $stmt->bind_param('ss', $newHash, $username);
            if ($stmt->execute()) {
                $stmt->close();
                flash_set('success', 'Password changed successfully.');
                redirect('./my_account.php');
            } else {
                $stmt->close();
                $notice = 'Failed to change password.';
                $noticeType = 'error';
            }
        }
    } elseif (isset($_POST['deleteBtn'])) {
        $stmt = $Connection->prepare('DELETE FROM User_info WHERE user_name = ?');
        $stmt->bind_param('s', $username);
        if ($stmt->execute() && $stmt->affected_rows > 0) {
            $stmt->close();
            destroy_session_securely();
            redirect('./index.php');
        } else {
            $stmt->close();
            $notice = 'Could not delete account. Please contact support.';
            $noticeType = 'error';
        }
    } elseif (isset($_POST['addProfilePic'])) {
        $upload = secure_upload(
            $_FILES['profilePIC'] ?? [],
            __DIR__ . '/Images/Profile_Pics',
            ['jpg', 'jpeg', 'png', 'webp'],
            ['image/jpeg', 'image/png', 'image/webp'],
            2097152
        );

        if (!$upload['ok']) {
            $notice = $upload['error'] ?? 'Profile picture upload failed.';
            $noticeType = 'error';
        } else {
            $filename = (string)$upload['filename'];
            $stmt = $Connection->prepare('UPDATE User_info SET profilepic_url = ? WHERE user_name = ?');
            $stmt->bind_param('ss', $filename, $username);
            if ($stmt->execute()) {
                $stmt->close();
                $_SESSION['profilePic_url'] = $filename;
                flash_set('success', 'Profile picture updated.');
                redirect('./my_account.php');
            } else {
                $stmt->close();
                $notice = 'Failed to save profile picture.';
                $noticeType = 'error';
            }
        }
    }
}

// Fetch user data
$stmt = $Connection->prepare('SELECT user_name, first_name, last_name, email, phone_no, profilepic_url FROM User_info WHERE user_name = ? LIMIT 1');
$stmt->bind_param('s', $username);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
$stmt->close();

$firstName = (string)($row['first_name'] ?? '');
$lastName = (string)($row['last_name'] ?? '');
$phone = (string)($row['phone_no'] ?? '');
$email = (string)($row['email'] ?? '');
$storedPic = !empty($row['profilepic_url']) ? basename((string)$row['profilepic_url']) : '';
$profilePicUrl = $storedPic !== ''
    ? './Images/Profile_Pics/' . rawurlencode($storedPic)
    : './Images/Profile_Pics/student-avatar-illustratio.jpg';

// Fetch inbox messages with replies
$stmt = $Connection->prepare('SELECT message_id, message_text, response_text FROM Messages WHERE response_text IS NOT NULL AND user_name = ? ORDER BY message_date DESC');
$stmt->bind_param('s', $username);
$stmt->execute();
$messages = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile</title>
    <link rel="stylesheet" href="./CSS/index.css">
    <link rel="stylesheet" href="./CSS/my_account.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
    <link rel="icon" type="image/png" sizes="32x32" href="./Images/Pharmacy X Icon.png">
    <link rel="icon" type="image/png" sizes="16x16" href="./Images/Pharmacy X Icon.png">
</head>
<body>
    <?php include __DIR__ . '/header.php'; ?>

    <?php if ($flash): ?>
        <p style="text-align:center; padding:10px; color: <?php echo $flash['type'] === 'success' ? '#0b7a3b' : '#b42318'; ?>;">
            <?php echo e($flash['message']); ?>
        </p>
    <?php endif; ?>
    <?php if ($notice !== ''): ?>
        <p style="text-align:center; padding:10px; color: <?php echo $noticeType === 'error' ? '#b42318' : '#0b7a3b'; ?>;">
            <?php echo e($notice); ?>
        </p>
    <?php endif; ?>

    <div class="my-account-content">
        <div class="edit-container">
            <div class="profile-pic">
                <img src="<?php echo e($profilePicUrl); ?>" alt="Profile Picture">
            </div>
            <div class="upload-profile">
                <form action="my_account.php" method="POST" enctype="multipart/form-data">
                    <?php echo csrf_field(); ?>
                    <input type="file" name="profilePIC" class="profilePIC" accept=".jpg,.jpeg,.png,.webp" required>
                    <button type="submit" name="addProfilePic" class="addProfileBtn">Add Picture</button>
                </form>
            </div>
            <div class="background-img">
                <img src="./Images/myaccount-background-image.png" alt="Background">
            </div>
            <div class="delete-account-container">
                <form action="my_account.php" method="POST" onsubmit="return confirm('Are you sure you want to delete this account?');">
                    <?php echo csrf_field(); ?>
                    <button type="submit" name="deleteBtn" class="delete-account-button">Delete Account</button>
                </form>
            </div>
        </div>

        <div class="box">
            <div class="account-information-form-container">
                <form action="my_account.php" method="POST">
                    <?php echo csrf_field(); ?>
                    <div class="my-account-form">
                        <h3>Account Information</h3>
                        <div class="account-edit">
                            <div class="input-container">
                                <label>First Name</label>
                                <input type="text" name="F_name" value="<?php echo e($firstName); ?>" required>
                            </div>
                            <div class="input-container">
                                <label>Last Name</label>
                                <input type="text" name="L_name" value="<?php echo e($lastName); ?>" required>
                            </div>
                        </div>
                        <div class="account-edit">
                            <div class="input-container">
                                <label>Username</label>
                                <input type="text" name="username" value="<?php echo e($username); ?>" disabled>
                            </div>
                            <div class="input-container">
                                <label>Phone Number</label>
                                <input type="text" name="phone" value="<?php echo e($phone); ?>">
                            </div>
                        </div>
                        <div class="account-edit">
                            <div class="input-container">
                                <label>Email</label>
                                <input type="email" name="email" value="<?php echo e($email); ?>" required>
                            </div>
                        </div>
                        <div class="save-changes-container">
                            <button type="submit" name="saveBtn" class="save-changes-button">Save Changes</button>
                        </div>
                    </div>
                </form>
            </div>

            <div class="change-password-form-container">
                <form action="my_account.php" method="post">
                    <?php echo csrf_field(); ?>
                    <div id="change-password-form">
                        <h3>Change Password</h3>
                        <div class="account-edit">
                            <div class="input-container">
                                <label>Current Password</label>
                                <input type="password" name="pwd" required>
                            </div>
                        </div>
                        <div class="account-edit">
                            <div class="input-container">
                                <label>New Password</label>
                                <input type="password" name="newPwd" class="newPassword" minlength="8" required>
                            </div>
                            <div class="input-container">
                                <label>Confirm Password</label>
                                <input type="password" name="cnfmPwd" class="confirmPassword" minlength="8" onkeyup="checkPassword()" required>
                            </div>
                        </div>
                        <div class="display-error"></div>
                        <div class="save-changes-container">
                            <button type="submit" name="changePwBtn" class="save-changes-button">Save Changes</button>
                            <p id="error-message" style="color: red;"></p>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="inbox-container">
        <h2 class="inbox"><b>Inbox</b></h2>
        <div class="inbox-content">
            <table>
                <tr>
                    <th>Message ID</th>
                    <th>Message</th>
                    <th>Reply</th>
                </tr>
                <?php if (!empty($messages)): ?>
                    <?php foreach ($messages as $msg): ?>
                        <tr>
                            <td><?php echo (int)$msg['message_id']; ?></td>
                            <td><?php echo e($msg['message_text']); ?></td>
                            <td><?php echo e($msg['response_text']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="3">No messages found</td>
                    </tr>
                <?php endif; ?>
            </table>
        </div>
    </div>

    <script src="./JS/my_account.js"></script>
    <?php include __DIR__ . '/footer.php'; ?>
</body>
</html>
