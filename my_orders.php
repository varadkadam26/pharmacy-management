<?php
require_once __DIR__ . '/db_Config/bootstrap.php';
require_login('./signin.php');
require_once __DIR__ . '/db_Config/config.php';

$username = (string)$_SESSION['username'];
$flash = flash_get();

$stmt = $Connection->prepare(
    'SELECT o.order_id, o.order_date, o.order_status, o.Order_total, COALESCE(p.product_name, "Removed Product") AS product_name
     FROM Orders o
     LEFT JOIN Products p ON o.product_id = p.product_id
     WHERE o.user_name = ?
     ORDER BY o.order_date DESC'
);
$stmt->bind_param('s', $username);
$stmt->execute();
$orders = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
$pxPageTitle = 'My Orders';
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
            <div class="px-container px-enter px-flex-between">
                <div>
                    <span class="px-eyebrow">Account</span>
                    <h1>My orders</h1>
                    <p>Track status updates and review past PharmacyX orders.</p>
                </div>
                <a href="products.php" class="px-btn px-btn-primary px-btn-sm">New Order</a>
            </div>
        </section>

        <section class="px-section px-section--tight">
            <div class="px-container">
                <?php if ($flash): ?>
                    <div class="px-alert <?php echo $flash['type'] === 'success' ? 'px-alert--success' : 'px-alert--error'; ?>">
                        <?php echo e($flash['message']); ?>
                    </div>
                <?php endif; ?>

                <div class="px-table-wrap px-reveal">
                    <table class="px-table">
                        <thead>
                            <tr>
                                <th>Order ID</th>
                                <th>Date</th>
                                <th>Product</th>
                                <th>Status</th>
                                <th>Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($orders)): ?>
                                <?php foreach ($orders as $row):
                                    $st = strtolower((string)$row['order_status']);
                                    $badgeClass = $st === 'pending' ? 'px-badge--pending' : 'px-badge--shipped';
                                ?>
                                    <tr>
                                        <td><strong>#<?php echo (int)$row['order_id']; ?></strong></td>
                                        <td><?php echo e($row['order_date']); ?></td>
                                        <td><?php echo e($row['product_name']); ?></td>
                                        <td><span class="px-badge <?php echo $badgeClass; ?>"><?php echo e($row['order_status']); ?></span></td>
                                        <td><strong>Rs. <?php echo e(number_format((float)$row['Order_total'], 2)); ?></strong></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" style="text-align:center; padding:40px; color:var(--px-muted);">
                                        No orders yet. <a href="products.php" class="px-auth-link">Browse the Apothecary</a> to place your first order.
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    </main>

    <?php include __DIR__ . '/footer.php'; ?>
</body>
</html>
