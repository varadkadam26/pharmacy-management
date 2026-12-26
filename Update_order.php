<?php
require_once __DIR__ . '/db_Config/bootstrap.php';
require_login('./signin.php');
require_once __DIR__ . '/db_Config/config.php';

if (!isset($_POST['Edit_order']) || !verify_csrf()) {
    redirect('./my_orders.php');
}

$username = (string)$_SESSION['username'];
$product_id = (int)($_POST['product_id'] ?? 0);

$stmt = $Connection->prepare(
    'SELECT order_id, product_id, receiver_name, street, city, postal_code, qty
     FROM Orders
     WHERE user_name = ?
     ORDER BY order_id DESC
     LIMIT 1'
);
$stmt->bind_param('s', $username);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$order) {
    flash_set('error', 'No orders found to edit.');
    redirect('./my_orders.php');
}

$order_id = (int)$order['order_id'];
$product_id = (int)($order['product_id'] ?: $product_id);
$nameParts = explode(' ', trim((string)($order['receiver_name'] ?? '')), 2);
$firstName = $nameParts[0] ?? '';
$lastName = $nameParts[1] ?? '';
$street = (string)($order['street'] ?? '');
$city = (string)($order['city'] ?? '');
$postal_code = (string)($order['postal_code'] ?? '');
$quantity = max(1, (int)($order['qty'] ?? 1));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Update Order</title>
    <link rel="stylesheet" href="./CSS/index.css">
    <link rel="stylesheet" href="./CSS/order_product.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
    <link rel="icon" type="image/png" sizes="32x32" href="./Images/Pharmacy X Icon.png">
    <link rel="icon" type="image/png" sizes="16x16" href="./Images/Pharmacy X Icon.png">
</head>
<body>
    <?php include __DIR__ . '/header.php'; ?>

    <div class="container">
        <h2>Update Your Order</h2>
        <form action="./paymentpage.php" method="POST">
            <?php echo csrf_field(); ?>
            <div class="step">
                <label for="username">First Name</label>
                <input type="text" id="username" name="firstname" placeholder="First Name" value="<?php echo e($firstName); ?>" required>

                <label for="fullname">Last Name</label>
                <input type="text" id="fullname" name="Lastname" placeholder="Last Name" value="<?php echo e($lastName); ?>" required>

                <label for="street">Address</label>
                <input type="text" id="street" name="street" placeholder="Street" value="<?php echo e($street); ?>" required>
                <input type="text" id="City" name="city" placeholder="City" value="<?php echo e($city); ?>" required>

                <label for="postal-code">Postal Code</label>
                <input type="text" id="postal-code" name="postal_code" placeholder="Enter Your Postal Code" value="<?php echo e($postal_code); ?>" required>

                <label for="quantity">Quantity</label>
                <input type="number" id="quantity" name="quantity" min="1" max="1000" value="<?php echo $quantity; ?>" required>

                <br>
                <input type="hidden" name="order_id" value="<?php echo $order_id; ?>">
                <input type="hidden" id="product_id" name="product_id" value="<?php echo $product_id; ?>">
                <button type="submit" id="place-order-btn" name="Updateandorder">Update And Proceed to Payment</button>
            </div>
        </form>
    </div>

    <?php include __DIR__ . '/footer.php'; ?>
</body>
</html>
