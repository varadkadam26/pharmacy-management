<?php
require_once __DIR__ . '/db_Config/bootstrap.php';
require_role('Admin', './index.php');
require_once __DIR__ . '/db_Config/config.php';
require_once __DIR__ . '/includes/mailer.php';

$UserStatus = '-----';
$inputValue = '';
$flash = flash_get();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !verify_csrf()) {
    flash_set('error', 'Invalid security token. Please refresh and try again.');
    redirect('./admin_DB.php');
}

// Check user status
if (isset($_POST['Check'])) {
    $username = trim((string)($_POST['UserInput'] ?? ''));
    $inputValue = $username;

    if ($username === '') {
        $UserStatus = 'Empty';
    } else {
        $stmt = $Connection->prepare('SELECT acc_status FROM User_info WHERE user_name = ? LIMIT 1');
        $stmt->bind_param('s', $username);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        $UserStatus = $row ? $row['acc_status'] : 'Invalid UN';
    }
}

// Activate customer
if (isset($_POST['activate'])) {
    $username = trim((string)($_POST['UserInput'] ?? ''));
    $inputValue = $username;
    if ($username === '') {
        $UserStatus = 'Empty';
    } else {
        $stmt = $Connection->prepare("UPDATE User_info SET acc_status = 'Active' WHERE user_name = ? AND user_type = 'Customer'");
        $stmt->bind_param('s', $username);
        $stmt->execute();
        $UserStatus = $stmt->affected_rows > 0 ? 'Activated' : 'Failed';
        $stmt->close();
    }
}

// Deactivate customer
if (isset($_POST['deactivate'])) {
    $username = trim((string)($_POST['UserInput'] ?? ''));
    $inputValue = $username;
    if ($username === '') {
        $UserStatus = 'Empty';
    } else {
        $stmt = $Connection->prepare("UPDATE User_info SET acc_status = 'Inactive' WHERE user_name = ? AND user_type = 'Customer'");
        $stmt->bind_param('s', $username);
        $stmt->execute();
        $UserStatus = $stmt->affected_rows > 0 ? 'Deactivated' : 'Failed';
        $stmt->close();
    }
}

// Delete customer
if (isset($_POST['delete'])) {
    $username = trim((string)($_POST['UserInput'] ?? ''));
    $inputValue = $username;
    if ($username === '') {
        $UserStatus = 'Empty';
    } else {
        $stmt = $Connection->prepare("DELETE FROM User_info WHERE user_name = ? AND user_type = 'Customer'");
        $stmt->bind_param('s', $username);
        $stmt->execute();
        $UserStatus = $stmt->affected_rows > 0 ? 'Deleted' : 'Failed';
        $stmt->close();
    }
}

// Mark order as shipped
if (isset($_POST['Shipped'])) {
    $orderID = (int)($_POST['order_id'] ?? 0);
    if ($orderID > 0) {
        $stmt = $Connection->prepare("UPDATE Orders SET order_status = 'Shipped' WHERE order_id = ?");
        $stmt->bind_param('i', $orderID);
        $stmt->execute();
        $stmt->close();

        $custStmt = $Connection->prepare(
            'SELECT u.email, u.first_name
             FROM Orders o
             INNER JOIN User_info u ON u.user_name = o.user_name
             WHERE o.order_id = ? LIMIT 1'
        );
        $custStmt->bind_param('i', $orderID);
        $custStmt->execute();
        $custRow = $custStmt->get_result()->fetch_assoc();
        $custStmt->close();
        if ($custRow && !empty($custRow['email'])) {
            send_order_status_email($custRow['email'], $custRow['first_name'], $orderID, 'Shipped');
        }

        flash_set('success', 'Order #' . $orderID . ' marked as Shipped.');
        redirect('./admin_DB.php');
    }
}

// Reply to message
if (isset($_POST['submit_rply'])) {
    $messageID = (int)($_POST['message_id'] ?? 0);
    $reply = trim((string)($_POST['Reply_in'] ?? ''));
    if ($messageID > 0 && $reply !== '') {
        $stmt = $Connection->prepare('UPDATE Messages SET response_text = ? WHERE message_id = ?');
        $stmt->bind_param('si', $reply, $messageID);
        $stmt->execute();
        $stmt->close();
        flash_set('success', 'Reply submitted.');
        redirect('./admin_DB.php');
    }
}

// Delete message
if (isset($_POST['Delete_msg'])) {
    $messageID = (int)($_POST['message_id'] ?? 0);
    if ($messageID > 0) {
        $stmt = $Connection->prepare('DELETE FROM Messages WHERE message_id = ?');
        $stmt->bind_param('i', $messageID);
        $stmt->execute();
        $stmt->close();
        flash_set('success', 'Message deleted.');
        redirect('./admin_DB.php');
    }
}

// User Analytics
$statRes = $Connection->query(
    "SELECT
        COUNT(user_name) AS TotalUsers,
        COUNT(CASE WHEN acc_status = 'Active' THEN 1 END) AS ActiveUsers,
        COUNT(CASE WHEN acc_status = 'Inactive' THEN 1 END) AS DeactivatedUsers
     FROM User_info
     WHERE user_type = 'Customer'"
);
$stats = $statRes->fetch_assoc() ?: ['TotalUsers' => 0, 'ActiveUsers' => 0, 'DeactivatedUsers' => 0];
$TotalUsers = (int)$stats['TotalUsers'];
$ActiveUsers = (int)$stats['ActiveUsers'];
$DeactivatedUsers = (int)$stats['DeactivatedUsers'];

// Orders
$orders = $Connection->query(
    "SELECT o.order_id, o.user_name, o.order_date, o.order_status, o.order_type, o.Order_total, o.prescription_url,
            p.payment_id,
            CASE WHEN p.payment_id IS NOT NULL THEN 'Paid' ELSE 'Not Paid' END AS payment_status
     FROM Orders o
     LEFT JOIN Payment p ON o.order_id = p.order_id
     WHERE o.order_status IN ('Pending', 'Shipped')
     ORDER BY o.order_date DESC"
)->fetch_all(MYSQLI_ASSOC);

// Pending Inbox Messages
$messages = $Connection->query(
    'SELECT message_id, user_name, message_text, Uploads_url
     FROM Messages
     WHERE response_text IS NULL
     ORDER BY message_date DESC'
)->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
    <link rel="icon" type="image/png" sizes="32x32" href="./Images/Pharmacy X Icon.png">
    <link rel="icon" type="image/png" sizes="16x16" href="./Images/Pharmacy X Icon.png">
    <link rel="stylesheet" href="./CSS/admin_DB.css">
    <script src="./JS/admin_DB.js" defer></script>
</head>
<body>
    <?php include __DIR__ . '/header.php'; ?>

    <?php if ($flash): ?>
        <p style="text-align:center; padding:8px; color: <?php echo $flash['type'] === 'success' ? '#0b7a3b' : '#b42318'; ?>;">
            <?php echo e($flash['message']); ?>
        </p>
    <?php endif; ?>

    <div class="Container1">
        <div class="user_box">
            <h2 class="user-heading">Manage Users</h2>
            <div class="user_content">
                <form action="admin_DB.php" method="POST">
                    <?php echo csrf_field(); ?>
                    <div class="check-users">
                        <input type="text" class="check-user-input" placeholder="Username" name="UserInput" value="<?php echo e($inputValue); ?>">
                        <button type="submit" class="check-user-button" name="Check">Check</button>
                    </div>

                    <div class="user-satus-container">
                        <h3 class="status-heading">Status :</h3>
                        <div class="user-status"><?php echo e($UserStatus); ?></div>
                    </div>

                    <div class="user-control-buttons">
                        <button class="action_btn bg" name="activate" type="submit">Activate</button>
                        <button class="action_btn bg" name="deactivate" type="submit">Deactivate</button>
                        <button class="delete" name="delete" type="submit" onclick="return confirm('Delete this customer account?');">Delete</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="stat_box">
            <h2 class="user-heading">User Statistics Overview</h2>
            <div class="stat_content">
                <h3>Total Registered Users: <span class="stat_value"><?php echo $TotalUsers; ?></span></h3>
                <h3>Active Users: <span class="stat_value"><?php echo $ActiveUsers; ?></span></h3>
                <h3>Deactivated Users: <span class="stat_value"><?php echo $DeactivatedUsers; ?></span></h3>
            </div>
        </div>
    </div>

    <div class="Container2">
        <h2>Order Requests</h2>
        <div class="order_content">
            <table>
                <?php if (!empty($orders)): ?>
                    <?php foreach ($orders as $row):
                        $id = (int)$row['order_id'];
                        $orderTypeHtml = e($row['order_type']);
                        if ($row['order_type'] === 'Prescription' && !empty($row['prescription_url'])) {
                            $orderTypeHtml = '<a href="./download.php?type=prescription&amp;id=' . $id . '" target="_blank" rel="noopener">Prescription</a>';
                        }
                        $paymentHtml = e($row['payment_status']);
                        if (!empty($row['payment_id'])) {
                            $paymentHtml = '<a href="./download.php?type=payment&amp;id=' . (int)$row['payment_id'] . '" target="_blank" rel="noopener">Paid (Receipt)</a>';
                        }
                    ?>
                        <tr>
                            <td><span class="ordertb_title">ID:</span> <?php echo $id; ?></td>
                            <td><span class="ordertb_title">Customer:</span> <?php echo e($row['user_name'] ?? 'Deleted'); ?></td>
                            <td><span class="ordertb_title">Date:</span> <?php echo e($row['order_date']); ?></td>
                            <td><span class="ordertb_title">Status:</span> <span class="order_stat_row"><?php echo e($row['order_status']); ?></span></td>
                            <td><span class="ordertb_title">Total:</span> Rs. <?php echo e(number_format((float)$row['Order_total'], 2)); ?></td>
                            <td><span class="order_stat_row"><?php echo $paymentHtml; ?></span></td>
                            <td><?php echo $orderTypeHtml; ?></td>
                            <?php if ($row['order_status'] === 'Shipped'): ?>
                                <td class="disable_box">
                                    <input type="button" value="Mark as Shipped" disabled>
                                </td>
                            <?php else: ?>
                                <td class="shipped_box">
                                    <form action="admin_DB.php" method="POST">
                                        <?php echo csrf_field(); ?>
                                        <input type="hidden" value="<?php echo $id; ?>" name="order_id">
                                        <input type="submit" name="Shipped" value="Mark as Shipped">
                                    </form>
                                </td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="8">No Orders Found</td></tr>
                <?php endif; ?>
            </table>
        </div>
    </div>

    <div class="Container2">
        <h2>Inbox</h2>
        <div class="message_content">
            <table>
                <tr>
                    <th>Message ID</th>
                    <th>Sender Username</th>
                    <th>Message</th>
                    <th>Attachments</th>
                    <th>Reply</th>
                    <th>Submit</th>
                    <th>Delete</th>
                </tr>
                <?php if (!empty($messages)): ?>
                    <?php foreach ($messages as $row):
                        $msgId = (int)$row['message_id'];
                        $formId = 'msg-form-' . $msgId;
                    ?>
                        <tr>
                            <td><?php echo $msgId; ?></td>
                            <td><?php echo e($row['user_name'] ?? 'Guest'); ?></td>
                            <td><?php echo e($row['message_text']); ?></td>
                            <td>
                                <?php if (!empty($row['Uploads_url'])): ?>
                                    <a href="./download.php?type=message&amp;id=<?php echo $msgId; ?>" target="_blank" rel="noopener">Download</a>
                                <?php else: ?>
                                    ----
                                <?php endif; ?>
                            </td>
                            <td>
                                <form id="<?php echo $formId; ?>" action="admin_DB.php" method="POST">
                                    <?php echo csrf_field(); ?>
                                    <input type="hidden" value="<?php echo $msgId; ?>" name="message_id">
                                    <input class="Reply_in" type="text" placeholder="Reply" name="Reply_in">
                                </form>
                            </td>
                            <td><button type="submit" form="<?php echo $formId; ?>" class="Submit_rply" name="submit_rply">Submit</button></td>
                            <td><button type="submit" form="<?php echo $formId; ?>" class="Delete_rply" name="Delete_msg" onclick="return confirm('Delete this message?');">Delete</button></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="7">No Messages Found</td></tr>
                <?php endif; ?>
            </table>
        </div>
    </div>

    <hr class="order_hr">

    <div class="manage_product">
        <button class="action_btn bg" type="button" onclick="manage_Product()">Manage Products</button>
    </div>

    <?php include __DIR__ . '/footer.php'; ?>
</body>
</html>
