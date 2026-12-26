<?php
require_once __DIR__ . '/db_Config/bootstrap.php';
require_role('Manager', './index.php');
require_once __DIR__ . '/db_Config/config.php';

$AdminStatus = '----';
$inputValue = '';
$notice = '';
$noticeType = 'info';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !verify_csrf()) {
    $notice = 'Invalid security token. Please refresh and try again.';
    $noticeType = 'error';
} elseif (isset($_POST['addAdmin'])) {
    $firstname = trim((string)($_POST['firstname'] ?? ''));
    $lastname = trim((string)($_POST['lastname'] ?? ''));
    $username = trim((string)($_POST['username'] ?? ''));
    $email = trim((string)($_POST['email'] ?? ''));
    $userpassword = (string)($_POST['userpassword'] ?? '');
    $usertype = 'Admin';
    $status = 'Active';

    if ($firstname === '' || $lastname === '' || $username === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($userpassword) < 8) {
        $notice = 'Please fill all fields with a valid email and password (min 8 chars).';
        $noticeType = 'error';
    } else {
        $hash = password_hash($userpassword, PASSWORD_DEFAULT);
        try {
            $stmt = $Connection->prepare(
                'INSERT INTO User_info (first_name, last_name, user_name, email, password, acc_status, user_type)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->bind_param('sssssss', $firstname, $lastname, $username, $email, $hash, $status, $usertype);
            $stmt->execute();
            $stmt->close();
            $notice = 'Admin account added successfully.';
            $noticeType = 'success';
        } catch (Throwable $e) {
            error_log('[PharmacyX] Add admin failed: ' . $e->getMessage());
            $notice = 'Could not add admin. Username or email may already exist.';
            $noticeType = 'error';
        }
    }
}

if (isset($_POST['check']) && verify_csrf()) {
    $username = trim((string)($_POST['adminInput'] ?? ''));
    $inputValue = $username;
    if ($username === '') {
        $AdminStatus = 'Empty';
    } else {
        $stmt = $Connection->prepare("SELECT acc_status FROM User_info WHERE user_name = ? AND user_type = 'Admin' LIMIT 1");
        $stmt->bind_param('s', $username);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        $AdminStatus = $row ? $row['acc_status'] : 'Invalid UN';
    }
}

if (isset($_POST['activate']) && verify_csrf()) {
    $username = trim((string)($_POST['adminInput'] ?? ''));
    $inputValue = $username;
    if ($username === '') {
        $AdminStatus = 'Empty';
    } else {
        $stmt = $Connection->prepare("UPDATE User_info SET acc_status = 'Active' WHERE user_name = ? AND user_type = 'Admin'");
        $stmt->bind_param('s', $username);
        $stmt->execute();
        $AdminStatus = $stmt->affected_rows > 0 ? 'Activated' : 'Failed';
        $stmt->close();
    }
}

if (isset($_POST['deactivate']) && verify_csrf()) {
    $username = trim((string)($_POST['adminInput'] ?? ''));
    $inputValue = $username;
    if ($username === '') {
        $AdminStatus = 'Empty';
    } else {
        $stmt = $Connection->prepare("UPDATE User_info SET acc_status = 'Inactive' WHERE user_name = ? AND user_type = 'Admin'");
        $stmt->bind_param('s', $username);
        $stmt->execute();
        $AdminStatus = $stmt->affected_rows > 0 ? 'Deactivated' : 'Failed';
        $stmt->close();
    }
}

if (isset($_POST['delete']) && verify_csrf()) {
    $username = trim((string)($_POST['adminInput'] ?? ''));
    $inputValue = $username;
    if ($username === '') {
        $AdminStatus = 'Empty';
    } else {
        $stmt = $Connection->prepare("DELETE FROM User_info WHERE user_name = ? AND user_type = 'Admin'");
        $stmt->bind_param('s', $username);
        $stmt->execute();
        $AdminStatus = $stmt->affected_rows > 0 ? 'Deleted' : 'Failed';
        $stmt->close();
    }
}

// Total Revenue
$sumRow = $Connection->query('SELECT COALESCE(SUM(Order_total), 0) AS totalAmount FROM Orders')->fetch_assoc();
$totalAmount = (float)($sumRow['totalAmount'] ?? 0);

// Orders list
$orders = $Connection->query('SELECT order_id, order_date, order_status, Order_total FROM Orders ORDER BY order_date DESC')->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manager Dashboard</title>
    <link rel="stylesheet" href="./CSS/index.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
    <link rel="icon" type="image/png" sizes="32x32" href="./Images/Pharmacy X Icon.png">
    <link rel="icon" type="image/png" sizes="16x16" href="./Images/Pharmacy X Icon.png">
    <link rel="stylesheet" href="./CSS/manager_DB.css">
</head>
<body>
    <?php include __DIR__ . '/header.php'; ?>

    <?php if ($notice !== ''): ?>
        <p style="text-align:center; padding:8px; color: <?php echo $noticeType === 'error' ? '#b42318' : '#0b7a3b'; ?>;">
            <?php echo e($notice); ?>
        </p>
    <?php endif; ?>

    <div class="manager-dashboard-container">
        <div class="orders-container">
            <h1 class="manager-headings">Orders</h1>
            <div class="order-table-container">
                <table class="order-table">
                    <tr>
                        <th class="order-table-heading">Order ID</th>
                        <th class="order-table-heading">Date</th>
                        <th class="order-table-heading">Status</th>
                        <th class="order-table-heading">Amount</th>
                    </tr>
                    <?php if (!empty($orders)): ?>
                        <?php foreach ($orders as $row): ?>
                            <tr>
                                <td><?php echo (int)$row['order_id']; ?></td>
                                <td><?php echo e($row['order_date']); ?></td>
                                <td class="status-result"><?php echo e($row['order_status']); ?></td>
                                <td>Rs. <?php echo e(number_format((float)$row['Order_total'], 2)); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4">No Orders Found</td>
                        </tr>
                    <?php endif; ?>
                </table>
            </div>
        </div>

        <div class="total-amount-container">
            <h2 class="total-amount-heading">Total Earned Amount:</h2>
            <div class="total-amount-show-box">
                <h3 class="total-amount">Rs. <?php echo e(number_format($totalAmount, 2)); ?></h3>
            </div>
        </div>

        <div class="manage-admin-container">
            <div class="add-admin-container">
                <h1 class="manager-headings">Add Admin</h1>
                <div class="admin-form-container">
                    <form action="manager_DB.php" method="POST">
                        <?php echo csrf_field(); ?>
                        <div class="admin-form">
                            <div class="form-rows">
                                <input type="text" class="form-input-box" placeholder="First Name" name="firstname" required>
                                <input type="text" class="form-input-box-right" placeholder="Last Name" name="lastname" required>
                            </div>
                            <div class="form-rows">
                                <input type="text" class="form-input-box" placeholder="Username" name="username" required>
                                <input type="email" class="form-input-box-right" placeholder="Email" name="email" required>
                            </div>
                            <div class="form-rows">
                                <input type="password" class="form-input-box enter-password" placeholder="Enter Password (min 8 chars)" name="userpassword" minlength="8" required>
                                <input type="password" class="form-input-box-right re-enter-password" placeholder="Re-Enter Password" minlength="8" onkeyup="checkPassword();" required>
                            </div>
                            <div class="display-error"></div>
                            <div class="add-admin-button-container">
                                <button type="submit" class="add-admin-button" name="addAdmin">Add Admin</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <div class="control-admins">
                <h1 class="check-admin-heading">Manage Admins</h1>
                <div class="control-admin-form">
                    <form action="manager_DB.php" method="POST">
                        <?php echo csrf_field(); ?>
                        <div class="check-admin">
                            <input type="text" class="check-admin-input" placeholder="Username" name="adminInput" value="<?php echo e($inputValue); ?>">
                            <button type="submit" class="check-admin-button" name="check">Check</button>
                        </div>

                        <div class="admin-satus-container">
                            <h3 class="status-heading">Status :</h3>
                            <div class="admin-status"><?php echo e($AdminStatus); ?></div>
                        </div>

                        <div class="admin-control-buttons">
                            <button class="activate" name="activate" type="submit">Activate</button>
                            <button class="deactivate" name="deactivate" type="submit">Deactivate</button>
                            <button class="delete" name="delete" type="submit" onclick="return confirm('Delete this admin account?');">Delete</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <?php include __DIR__ . '/footer.php'; ?>
    <script src="./JS/manager_DB.js"></script>
</body>
</html>
