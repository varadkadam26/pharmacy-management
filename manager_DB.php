<?php
require_once __DIR__ . '/db_Config/bootstrap.php';
require_role('Manager', './index.php');
require_once __DIR__ . '/db_Config/config.php';

$AdminStatus = '—';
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
        $AdminStatus = $row ? $row['acc_status'] : 'Not found';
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

$sumRow = $Connection->query('SELECT COALESCE(SUM(Order_total), 0) AS totalAmount FROM Orders')->fetch_assoc();
$totalAmount = (float)($sumRow['totalAmount'] ?? 0);
$orders = $Connection->query('SELECT order_id, order_date, order_status, Order_total FROM Orders ORDER BY order_date DESC')->fetch_all(MYSQLI_ASSOC);
$adminCountRow = $Connection->query("SELECT COUNT(*) AS c FROM User_info WHERE user_type = 'Admin'")->fetch_assoc();
$adminCount = (int)($adminCountRow['c'] ?? 0);
$pxPageTitle = 'Manager Console';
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
            <div class="px-sidebar-role">Manager Console</div>
            <nav class="px-sidebar-nav">
                <a href="manager_DB.php" class="is-active">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg>
                    Revenue &amp; Orders
                </a>
                <a href="#admins-section">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>
                    Admin Team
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
                    <h1 class="px-dash-title">Manager Overview</h1>
                </div>
            </header>

            <main class="px-dash-content">
                <?php if ($notice !== ''): ?>
                    <div class="px-alert <?php echo $noticeType === 'error' ? 'px-alert--error' : 'px-alert--success'; ?>"><?php echo e($notice); ?></div>
                <?php endif; ?>

                <section class="px-kpi-grid px-enter" style="grid-template-columns: repeat(3, 1fr);">
                    <div class="px-kpi-card">
                        <div class="px-kpi-label">Total Revenue</div>
                        <div class="px-kpi-value" data-countup="<?php echo $totalAmount; ?>" data-decimals="2" data-prefix="Rs. ">Rs. <?php echo e(number_format($totalAmount, 2)); ?></div>
                    </div>
                    <div class="px-kpi-card">
                        <div class="px-kpi-label">Total Orders</div>
                        <div class="px-kpi-value" data-countup="<?php echo count($orders); ?>"><?php echo count($orders); ?></div>
                    </div>
                    <div class="px-kpi-card">
                        <div class="px-kpi-label">Admin Accounts</div>
                        <div class="px-kpi-value" data-countup="<?php echo $adminCount; ?>"><?php echo $adminCount; ?></div>
                    </div>
                </section>

                <section class="px-reveal">
                    <h2 class="px-h2 px-mb-2">All Orders</h2>
                    <div class="px-table-wrap">
                        <table class="px-table">
                            <thead>
                                <tr>
                                    <th>Order ID</th>
                                    <th>Date</th>
                                    <th>Status</th>
                                    <th>Amount</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($orders)): ?>
                                    <?php foreach ($orders as $row):
                                        $isPending = $row['order_status'] === 'Pending';
                                    ?>
                                        <tr>
                                            <td><strong>#<?php echo (int)$row['order_id']; ?></strong></td>
                                            <td><?php echo e($row['order_date']); ?></td>
                                            <td><span class="px-badge <?php echo $isPending ? 'px-badge--pending' : 'px-badge--shipped'; ?>"><?php echo e($row['order_status']); ?></span></td>
                                            <td><strong>Rs. <?php echo e(number_format((float)$row['Order_total'], 2)); ?></strong></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr><td colspan="4" style="text-align:center; padding:32px; color:var(--px-muted);">No orders found.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </section>

                <section id="admins-section" class="px-dash-grid-2">
                    <div class="px-card px-reveal">
                        <h3 class="px-h3 px-mb-2">Add Admin Account</h3>
                        <form action="manager_DB.php" method="POST">
                            <?php echo csrf_field(); ?>
                            <div class="px-form-grid">
                                <div class="px-field"><label>First Name</label><input type="text" class="px-input" name="firstname" required></div>
                                <div class="px-field"><label>Last Name</label><input type="text" class="px-input" name="lastname" required></div>
                            </div>
                            <div class="px-form-grid">
                                <div class="px-field"><label>Username</label><input type="text" class="px-input" name="username" required></div>
                                <div class="px-field"><label>Email</label><input type="email" class="px-input" name="email" required></div>
                            </div>
                            <div class="px-field"><label>Password (min 8 chars)</label><input type="password" class="px-input" name="userpassword" minlength="8" required></div>
                            <button type="submit" class="px-btn px-btn-primary px-btn-sm" name="addAdmin">Create Admin</button>
                        </form>
                    </div>

                    <div class="px-card px-reveal px-reveal-delay-1">
                        <h3 class="px-h3 px-mb-2">Manage Admin Status</h3>
                        <form action="manager_DB.php" method="POST">
                            <?php echo csrf_field(); ?>
                            <div style="display:flex; gap:10px; flex-wrap:wrap;">
                                <input type="text" class="px-input" style="flex:1; min-width:160px;" placeholder="Admin username" name="adminInput" value="<?php echo e($inputValue); ?>">
                                <button type="submit" class="px-btn px-btn-outline px-btn-sm" name="check">Check</button>
                            </div>
                            <p class="px-text-sm px-text-muted px-mt-2">Status: <strong style="color:var(--px-forest);"><?php echo e($AdminStatus); ?></strong></p>
                            <div style="display:flex; gap:8px; flex-wrap:wrap; margin-top:16px;">
                                <button class="px-btn px-btn-primary px-btn-sm" name="activate" type="submit">Activate</button>
                                <button class="px-btn px-btn-outline px-btn-sm" name="deactivate" type="submit">Deactivate</button>
                                <button class="px-btn px-btn-danger px-btn-sm" name="delete" type="submit" onclick="return confirm('Delete this admin account?');">Delete</button>
                            </div>
                        </form>
                    </div>
                </section>
            </main>
        </div>
    </div>
    <script src="./JS/motion.js" defer></script>
</body>
</html>
