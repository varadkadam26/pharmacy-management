<?php
require_once __DIR__ . '/db_Config/bootstrap.php';
require_role('Admin', './index.php');
require_once __DIR__ . '/db_Config/config.php';
require_once __DIR__ . '/includes/mailer.php';

$UserStatus = '—';
$inputValue = '';
$flash = flash_get();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !verify_csrf()) {
    flash_set('error', 'Invalid security token. Please refresh and try again.');
    redirect('./admin_DB.php');
}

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
        $UserStatus = $row ? $row['acc_status'] : 'Not found';
    }
}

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

$stats = $Connection->query(
    "SELECT
        COUNT(user_name) AS TotalUsers,
        COUNT(CASE WHEN acc_status = 'Active' THEN 1 END) AS ActiveUsers,
        COUNT(CASE WHEN acc_status = 'Inactive' THEN 1 END) AS DeactivatedUsers
     FROM User_info WHERE user_type = 'Customer'"
)->fetch_assoc() ?: ['TotalUsers' => 0, 'ActiveUsers' => 0, 'DeactivatedUsers' => 0];

$orders = $Connection->query(
    "SELECT o.order_id, o.user_name, o.order_date, o.order_status, o.order_type, o.Order_total, o.prescription_url,
            p.payment_id,
            CASE WHEN p.payment_id IS NOT NULL THEN 'Paid' ELSE 'Not Paid' END AS payment_status
     FROM Orders o
     LEFT JOIN Payment p ON o.order_id = p.order_id
     WHERE o.order_status IN ('Pending', 'Shipped')
     ORDER BY o.order_date DESC"
)->fetch_all(MYSQLI_ASSOC);

$messages = $Connection->query(
    'SELECT message_id, user_name, message_text, Uploads_url
     FROM Messages WHERE response_text IS NULL ORDER BY message_date DESC'
)->fetch_all(MYSQLI_ASSOC);

$pendingCount = 0;
$shippedCount = 0;
foreach ($orders as $o) {
    if ($o['order_status'] === 'Pending') $pendingCount++;
    if ($o['order_status'] === 'Shipped') $shippedCount++;
}
$maxBar = max(1, (int)$stats['TotalUsers'], $pendingCount, $shippedCount, count($messages));
$pxPageTitle = 'Admin Console';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php include __DIR__ . '/includes/ui_head.php'; ?>
</head>
<body>
    <div class="px-drawer-backdrop" id="px-side-backdrop"></div>
    <div class="px-dash">
        <aside class="px-sidebar" id="px-sidebar">
            <a href="index.php" class="px-sidebar-brand">
                <img src="./Images/Pharmacy X.png" alt="PharmacyX">
            </a>
            <div class="px-sidebar-role">Admin Console</div>
            <nav class="px-sidebar-nav">
                <a href="admin_DB.php" class="is-active">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg>
                    Overview
                </a>
                <a href="#orders-section">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"/><line x1="3" y1="6" x2="21" y2="6"/></svg>
                    Orders
                </a>
                <a href="#inbox-section">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                    Inbox (<?php echo count($messages); ?>)
                </a>
                <a href="addDelete_Product.php">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="m7.5 4.27 9 5.15"/><path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/></svg>
                    Products
                </a>
                <a href="index.php">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/></svg>
                    Storefront
                </a>
                <a href="logout.php" onclick="return confirm('Sign out now?')">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                    Sign Out
                </a>
            </nav>
            <div class="px-sidebar-foot">
                Signed in as <strong><?php echo e($_SESSION['username']); ?></strong>
            </div>
        </aside>

        <div class="px-dash-main">
            <header class="px-dash-topbar">
                <div style="display:flex; align-items:center; gap:12px;">
                    <button type="button" class="px-sidebar-toggle" data-sidebar-toggle aria-label="Toggle sidebar">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><line x1="3" y1="7" x2="21" y2="7"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="17" x2="21" y2="17"/></svg>
                    </button>
                    <h1 class="px-dash-title">Admin Overview</h1>
                </div>
                <a href="addDelete_Product.php" class="px-btn px-btn-primary px-btn-sm">Manage Products</a>
            </header>

            <main class="px-dash-content">
                <?php if ($flash): ?>
                    <div class="px-alert <?php echo $flash['type'] === 'success' ? 'px-alert--success' : 'px-alert--error'; ?>"><?php echo e($flash['message']); ?></div>
                <?php endif; ?>

                <!-- KPIs -->
                <section class="px-kpi-grid px-enter">
                    <div class="px-kpi-card">
                        <div class="px-kpi-label">Customers</div>
                        <div class="px-kpi-value" data-countup="<?php echo (int)$stats['TotalUsers']; ?>"><?php echo (int)$stats['TotalUsers']; ?></div>
                    </div>
                    <div class="px-kpi-card">
                        <div class="px-kpi-label">Active Accounts</div>
                        <div class="px-kpi-value" data-countup="<?php echo (int)$stats['ActiveUsers']; ?>"><?php echo (int)$stats['ActiveUsers']; ?></div>
                    </div>
                    <div class="px-kpi-card">
                        <div class="px-kpi-label">Pending Orders</div>
                        <div class="px-kpi-value" data-countup="<?php echo $pendingCount; ?>"><?php echo $pendingCount; ?></div>
                    </div>
                    <div class="px-kpi-card">
                        <div class="px-kpi-label">Open Inquiries</div>
                        <div class="px-kpi-value" data-countup="<?php echo count($messages); ?>"><?php echo count($messages); ?></div>
                    </div>
                </section>

                <!-- User Controls & Activity Snapshot -->
                <section class="px-dash-grid-2">
                    <div class="px-card px-reveal">
                        <h3 class="px-h3 px-mb-2">Manage Customer Account</h3>
                        <form action="admin_DB.php" method="POST">
                            <?php echo csrf_field(); ?>
                            <div style="display:flex; gap:10px; flex-wrap:wrap;">
                                <input type="text" class="px-input" style="flex:1; min-width:180px;" placeholder="Customer username" name="UserInput" value="<?php echo e($inputValue); ?>">
                                <button type="submit" class="px-btn px-btn-outline px-btn-sm" name="Check">Check</button>
                            </div>
                            <div class="px-mt-2" style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:12px;">
                                <span class="px-text-sm px-text-muted">Status: <strong style="color:var(--px-forest);"><?php echo e($UserStatus); ?></strong></span>
                                <div style="display:flex; gap:8px; flex-wrap:wrap;">
                                    <button class="px-btn px-btn-primary px-btn-sm" name="activate" type="submit">Activate</button>
                                    <button class="px-btn px-btn-outline px-btn-sm" name="deactivate" type="submit">Deactivate</button>
                                    <button class="px-btn px-btn-danger px-btn-sm" name="delete" type="submit" onclick="return confirm('Delete this customer account?');">Delete</button>
                                </div>
                            </div>
                        </form>
                    </div>

                    <div class="px-card px-reveal px-reveal-delay-1">
                        <h3 class="px-h3">Operations Snapshot</h3>
                        <div class="px-bars">
                            <div class="px-bar-col">
                                <div class="px-bar-track"><div class="px-bar-fill" style="height:<?php echo round(((int)$stats['ActiveUsers'] / $maxBar) * 100); ?>%"></div></div>
                                <span class="px-bar-label">Active</span>
                            </div>
                            <div class="px-bar-col">
                                <div class="px-bar-track"><div class="px-bar-fill px-bar-fill--brass" style="height:<?php echo round(($pendingCount / $maxBar) * 100); ?>%"></div></div>
                                <span class="px-bar-label">Pending</span>
                            </div>
                            <div class="px-bar-col">
                                <div class="px-bar-track"><div class="px-bar-fill px-bar-fill--sage" style="height:<?php echo round(($shippedCount / $maxBar) * 100); ?>%"></div></div>
                                <span class="px-bar-label">Shipped</span>
                            </div>
                            <div class="px-bar-col">
                                <div class="px-bar-track"><div class="px-bar-fill" style="height:<?php echo round((count($messages) / $maxBar) * 100); ?>%"></div></div>
                                <span class="px-bar-label">Inbox</span>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- Orders Table -->
                <section id="orders-section" class="px-reveal">
                    <h2 class="px-h2 px-mb-2">Order Requests</h2>
                    <div class="px-table-wrap">
                        <table class="px-table">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Customer</th>
                                    <th>Date</th>
                                    <th>Status</th>
                                    <th>Total</th>
                                    <th>Payment</th>
                                    <th>Type / Rx</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($orders)): ?>
                                    <?php foreach ($orders as $row):
                                        $id = (int)$row['order_id'];
                                        $isShipped = $row['order_status'] === 'Shipped';
                                    ?>
                                        <tr>
                                            <td><strong>#<?php echo $id; ?></strong></td>
                                            <td><?php echo e($row['user_name'] ?? 'Deleted'); ?></td>
                                            <td><?php echo e($row['order_date']); ?></td>
                                            <td><span class="px-badge <?php echo $isShipped ? 'px-badge--shipped' : 'px-badge--pending'; ?>"><?php echo e($row['order_status']); ?></span></td>
                                            <td><strong>Rs. <?php echo e(number_format((float)$row['Order_total'], 2)); ?></strong></td>
                                            <td>
                                                <?php if (!empty($row['payment_id'])): ?>
                                                    <a class="px-badge px-badge--paid" href="./download.php?type=payment&amp;id=<?php echo (int)$row['payment_id']; ?>" target="_blank" rel="noopener">Paid &darr;</a>
                                                <?php else: ?>
                                                    <span class="px-badge px-badge--unpaid">Not Paid</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ($row['order_type'] === 'Prescription' && !empty($row['prescription_url'])): ?>
                                                    <a href="./download.php?type=prescription&amp;id=<?php echo $id; ?>" class="px-auth-link" target="_blank" rel="noopener">View Rx</a>
                                                <?php else: ?>
                                                    <?php echo e($row['order_type']); ?>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ($isShipped): ?>
                                                    <span class="px-text-sm px-text-muted">Completed</span>
                                                <?php else: ?>
                                                    <form action="admin_DB.php" method="POST">
                                                        <?php echo csrf_field(); ?>
                                                        <input type="hidden" value="<?php echo $id; ?>" name="order_id">
                                                        <button type="submit" name="Shipped" class="px-btn px-btn-primary px-btn-sm">Mark Shipped</button>
                                                    </form>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr><td colspan="8" style="text-align:center; padding:32px; color:var(--px-muted);">No orders found.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </section>

                <!-- Inbox Table -->
                <section id="inbox-section" class="px-reveal">
                    <h2 class="px-h2 px-mb-2">Prescription &amp; Support Inbox</h2>
                    <div class="px-table-wrap">
                        <table class="px-table">
                            <thead>
                                <tr>
                                    <th>Ref</th>
                                    <th>User</th>
                                    <th>Message</th>
                                    <th>Attachment</th>
                                    <th>Reply</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($messages)): ?>
                                    <?php foreach ($messages as $row):
                                        $msgId = (int)$row['message_id'];
                                        $formId = 'msg-form-' . $msgId;
                                    ?>
                                        <tr>
                                            <td><strong>#<?php echo $msgId; ?></strong></td>
                                            <td><?php echo e($row['user_name'] ?? 'Guest'); ?></td>
                                            <td style="max-width:260px;"><?php echo e($row['message_text']); ?></td>
                                            <td>
                                                <?php if (!empty($row['Uploads_url'])): ?>
                                                    <a href="./download.php?type=message&amp;id=<?php echo $msgId; ?>" class="px-auth-link" target="_blank" rel="noopener">Download</a>
                                                <?php else: ?>
                                                    <span class="px-text-muted">—</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <form id="<?php echo $formId; ?>" action="admin_DB.php" method="POST">
                                                    <?php echo csrf_field(); ?>
                                                    <input type="hidden" value="<?php echo $msgId; ?>" name="message_id">
                                                    <input class="px-input" style="min-height:38px; min-width:160px;" type="text" placeholder="Write reply..." name="Reply_in">
                                                </form>
                                            </td>
                                            <td>
                                                <div style="display:flex; gap:6px;">
                                                    <button type="submit" form="<?php echo $formId; ?>" class="px-btn px-btn-primary px-btn-sm" name="submit_rply">Reply</button>
                                                    <button type="submit" form="<?php echo $formId; ?>" class="px-btn px-btn-danger px-btn-sm" name="Delete_msg" onclick="return confirm('Delete this message?');">Del</button>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr><td colspan="6" style="text-align:center; padding:32px; color:var(--px-muted);">Inbox is clear.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </section>
            </main>
        </div>
    </div>
    <script src="./JS/motion.js" defer></script>
</body>
</html>
