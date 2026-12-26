<?php
require_once __DIR__ . '/db_Config/bootstrap.php';
require_login('./signin.php');
require_once __DIR__ . '/db_Config/config.php';

$username = (string)$_SESSION['username'];
$notice = '';
$noticeType = 'info';
$flash = flash_get();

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

$stmt = $Connection->prepare('SELECT message_id, message_text, response_text FROM Messages WHERE response_text IS NOT NULL AND user_name = ? ORDER BY message_date DESC');
$stmt->bind_param('s', $username);
$stmt->execute();
$messages = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
$pxPageTitle = 'My Profile';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php include __DIR__ . '/includes/ui_head.php'; ?>
</head>
<body>
    <?php include __DIR__ . '/header.php'; ?>

    <main>
        <section class="px-page-hero">
            <div class="px-container px-enter">
                <span class="px-eyebrow">Account Settings</span>
                <h1>Hello, <?php echo e($firstName); ?>.</h1>
                <p>Manage your contact details, password, and pharmacist inbox replies.</p>
            </div>
        </section>

        <section class="px-section px-section--tight">
            <div class="px-container">
                <?php if ($flash): ?>
                    <div class="px-alert <?php echo $flash['type'] === 'success' ? 'px-alert--success' : 'px-alert--error'; ?>"><?php echo e($flash['message']); ?></div>
                <?php endif; ?>
                <?php if ($notice !== ''): ?>
                    <div class="px-alert <?php echo $noticeType === 'error' ? 'px-alert--error' : 'px-alert--success'; ?>"><?php echo e($notice); ?></div>
                <?php endif; ?>

                <div class="px-split" style="grid-template-columns: 0.72fr 1.28fr; align-items:start; gap:28px;">
                    <!-- Profile Card -->
                    <aside class="px-card px-reveal" style="text-align:center;">
                        <img src="<?php echo e($profilePicUrl); ?>" alt="Profile Picture" style="width:108px; height:108px; border-radius:50%; object-fit:cover; margin:0 auto 16px; border:2px solid var(--px-border);">
                        <h3 class="px-h3"><?php echo e($firstName . ' ' . $lastName); ?></h3>
                        <p class="px-text-sm px-text-muted">@<?php echo e($username); ?></p>

                        <form action="my_account.php" method="POST" enctype="multipart/form-data" class="px-mt-3">
                            <?php echo csrf_field(); ?>
                            <div class="px-dropzone" style="padding:18px 14px;">
                                <input type="file" name="profilePIC" accept=".jpg,.jpeg,.png,.webp" required>
                                <div class="px-dropzone-title" style="font-size:13px;">Choose new photo</div>
                                <div class="px-dropzone-hint">JPG, PNG, WebP (max 2 MB)</div>
                                <div class="px-dropzone-file"></div>
                            </div>
                            <button type="submit" name="addProfilePic" class="px-btn px-btn-outline px-btn-sm px-btn-block px-mt-2">Update Photo</button>
                        </form>

                        <div style="margin-top:24px; padding-top:20px; border-top:1px solid var(--px-border);">
                            <form action="my_account.php" method="POST" onsubmit="return confirm('Permanently delete your account?');">
                                <?php echo csrf_field(); ?>
                                <button type="submit" name="deleteBtn" class="px-btn px-btn-danger px-btn-sm px-btn-block">Delete Account</button>
                            </form>
                        </div>
                    </aside>

                    <!-- Forms Column -->
                    <div style="display:flex; flex-direction:column; gap:24px;">
                        <div class="px-card px-reveal px-reveal-delay-1">
                            <h3 class="px-h3 px-mb-2">Account Information</h3>
                            <form action="my_account.php" method="POST">
                                <?php echo csrf_field(); ?>
                                <div class="px-form-grid">
                                    <div class="px-field">
                                        <label>First Name</label>
                                        <input type="text" class="px-input" name="F_name" value="<?php echo e($firstName); ?>" required>
                                    </div>
                                    <div class="px-field">
                                        <label>Last Name</label>
                                        <input type="text" class="px-input" name="L_name" value="<?php echo e($lastName); ?>" required>
                                    </div>
                                </div>
                                <div class="px-form-grid">
                                    <div class="px-field">
                                        <label>Username</label>
                                        <input type="text" class="px-input" value="<?php echo e($username); ?>" disabled>
                                    </div>
                                    <div class="px-field">
                                        <label>Phone Number</label>
                                        <input type="text" class="px-input" name="phone" value="<?php echo e($phone); ?>">
                                    </div>
                                </div>
                                <div class="px-field">
                                    <label>Email Address</label>
                                    <input type="email" class="px-input" name="email" value="<?php echo e($email); ?>" required>
                                </div>
                                <button type="submit" name="saveBtn" class="px-btn px-btn-primary px-btn-sm">Save Changes</button>
                            </form>
                        </div>

                        <div class="px-card px-reveal px-reveal-delay-2">
                            <h3 class="px-h3 px-mb-2">Change Password</h3>
                            <form action="my_account.php" method="post">
                                <?php echo csrf_field(); ?>
                                <div class="px-field">
                                    <label>Current Password</label>
                                    <input type="password" class="px-input" name="pwd" required>
                                </div>
                                <div class="px-form-grid">
                                    <div class="px-field">
                                        <label>New Password</label>
                                        <input type="password" class="px-input" name="newPwd" minlength="8" required>
                                    </div>
                                    <div class="px-field">
                                        <label>Confirm Password</label>
                                        <input type="password" class="px-input" name="cnfmPwd" minlength="8" required>
                                    </div>
                                </div>
                                <button type="submit" name="changePwBtn" class="px-btn px-btn-primary px-btn-sm">Update Password</button>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Inbox Replies -->
                <div class="px-mt-4 px-reveal">
                    <h2 class="px-h2 px-mb-2">Pharmacist Inbox</h2>
                    <div class="px-table-wrap">
                        <table class="px-table">
                            <thead>
                                <tr>
                                    <th>Ref</th>
                                    <th>Your Message</th>
                                    <th>Reply</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($messages)): ?>
                                    <?php foreach ($messages as $msg): ?>
                                        <tr>
                                            <td><strong>#<?php echo (int)$msg['message_id']; ?></strong></td>
                                            <td><?php echo e($msg['message_text']); ?></td>
                                            <td><?php echo e($msg['response_text']); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="3" style="text-align:center; padding:32px; color:var(--px-muted);">No replies yet.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <?php include __DIR__ . '/footer.php'; ?>
</body>
</html>
