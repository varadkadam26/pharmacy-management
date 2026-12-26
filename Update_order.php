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
$pxPageTitle = 'Update Order';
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
                <span class="px-eyebrow">Edit Order #<?php echo $order_id; ?></span>
                <h1>Update delivery details</h1>
                <p>Revise your address or quantity and proceed back to payment.</p>
            </div>
        </section>

        <section class="px-section px-section--tight">
            <div class="px-container" style="max-width:680px;">
                <div class="px-card px-reveal">
                    <form action="./paymentpage.php" method="POST">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="order_id" value="<?php echo $order_id; ?>">
                        <input type="hidden" id="product_id" name="product_id" value="<?php echo $product_id; ?>">

                        <div class="px-form-grid">
                            <div class="px-field">
                                <label for="username">First Name</label>
                                <input type="text" id="username" class="px-input" name="firstname" value="<?php echo e($firstName); ?>" required>
                            </div>
                            <div class="px-field">
                                <label for="fullname">Last Name</label>
                                <input type="text" id="fullname" class="px-input" name="Lastname" value="<?php echo e($lastName); ?>" required>
                            </div>
                        </div>

                        <div class="px-field">
                            <label for="street">Street Address</label>
                            <input type="text" id="street" class="px-input" name="street" value="<?php echo e($street); ?>" required>
                        </div>

                        <div class="px-form-grid">
                            <div class="px-field">
                                <label for="City">City</label>
                                <input type="text" id="City" class="px-input" name="city" value="<?php echo e($city); ?>" required>
                            </div>
                            <div class="px-field">
                                <label for="postal-code">Postal Code</label>
                                <input type="text" id="postal-code" class="px-input" name="postal_code" value="<?php echo e($postal_code); ?>" required>
                            </div>
                        </div>

                        <div class="px-field" style="max-width:180px;">
                            <label for="quantity">Quantity</label>
                            <input type="number" id="quantity" class="px-input" name="quantity" min="1" max="1000" value="<?php echo $quantity; ?>" required>
                        </div>

                        <button type="submit" id="place-order-btn" name="Updateandorder" class="px-btn px-btn-primary px-btn-block px-mt-2">
                            Update &amp; Proceed to Payment
                        </button>
                    </form>
                </div>
            </div>
        </section>
    </main>

    <?php include __DIR__ . '/footer.php'; ?>
</body>
</html>
