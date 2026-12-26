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
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Orders</title>
    <link rel="stylesheet" href="./CSS/index.css">
    <link rel="stylesheet" href="./CSS/my_orders.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
    <link rel="icon" type="image/png" sizes="32x32" href="./Images/Pharmacy X Icon.png">
    <link rel="icon" type="image/png" sizes="16x16" href="./Images/Pharmacy X Icon.png">
</head>
<body>
    <?php include __DIR__ . '/header.php'; ?>

    <div class="container1">
        <h2>My Orders</h2>
        <?php if ($flash): ?>
            <p style="text-align:center; margin-bottom:12px; color: <?php echo $flash['type'] === 'success' ? '#0b7a3b' : '#b42318'; ?>;">
                <?php echo e($flash['message']); ?>
            </p>
        <?php endif; ?>

        <div class="table_container">
            <table>
                <tr>
                    <th>Order ID</th>
                    <th>Order Date</th>
                    <th>Product</th>
                    <th>Order Status</th>
                    <th>Order Total</th>
                </tr>
                <?php if (!empty($orders)): ?>
                    <?php foreach ($orders as $row): ?>
                        <tr>
                            <td><?php echo (int)$row['order_id']; ?></td>
                            <td><?php echo e($row['order_date']); ?></td>
                            <td><?php echo e($row['product_name']); ?></td>
                            <td><span class="status"><?php echo e($row['order_status']); ?></span></td>
                            <td>Rs. <?php echo e(number_format((float)$row['Order_total'], 2)); ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="5">No Orders Found</td>
                    </tr>
                <?php endif; ?>
            </table>
        </div>
    </div>

    <?php include __DIR__ . '/footer.php'; ?>
</body>
</html>
