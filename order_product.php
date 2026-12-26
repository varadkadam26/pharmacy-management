<?php
require_once __DIR__ . '/db_Config/bootstrap.php';
require_login('./signin.php');
require_once __DIR__ . '/db_Config/config.php';

if (!isset($_POST['buynowbtn']) || !verify_csrf()) {
    redirect('./products.php');
}

$product_id = (int)($_POST['prdct_id'] ?? 0);
if ($product_id <= 0) {
    redirect('./products.php');
}

$stmt = $Connection->prepare('SELECT product_id, product_name, price FROM Products WHERE product_id = ? LIMIT 1');
$stmt->bind_param('i', $product_id);
$stmt->execute();
$product = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$product) {
    redirect('./products.php');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Now</title>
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
        <h2>Place Your Order</h2>
        <p style="text-align:center; margin-bottom:12px;">
            Product: <strong><?php echo e($product['product_name']); ?></strong> (Rs. <?php echo e(number_format((float)$product['price'], 2)); ?>)
        </p>
        <form action="./paymentpage.php" method="POST">
            <?php echo csrf_field(); ?>
            <div class="step">
                <h3>Step 1</h3>
                <label for="username">First Name</label>
                <input type="text" id="username" name="firstname" placeholder="Enter Your First Name" required>

                <label for="fullname">Last Name</label>
                <input type="text" id="fullname" name="Lastname" placeholder="Enter Your Last Name" required>

                <label for="street">Address</label>
                <input type="text" id="street" name="street" placeholder="Street" required>
                <input type="text" id="City" name="city" placeholder="City" required>

                <label for="postal-code">Postal Code</label>
                <input type="text" id="postal-code" name="postal_code" placeholder="Enter Your Postal Code" required>

                <label for="quantity">Quantity</label>
                <input type="number" id="quantity" name="quantity" min="1" max="1000" value="1" required>

                <br>
                <input type="hidden" id="product_id" name="product_id" value="<?php echo (int)$product['product_id']; ?>">
                <button type="submit" id="place-order-btn" name="placeorder">Place My Order</button>
            </div>
        </form>
    </div>

    <?php include __DIR__ . '/footer.php'; ?>
</body>
</html>
