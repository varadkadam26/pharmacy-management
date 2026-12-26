<?php
require_once __DIR__ . '/db_Config/bootstrap.php';
require_login('./signin.php');
require_once __DIR__ . '/db_Config/config.php';
require_once __DIR__ . '/includes/mailer.php';

$username = (string)$_SESSION['username'];
$message = '';
$messageType = 'info';
$total_price = 0.0;
$product_id = 0;
$order_id = 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !verify_csrf()) {
    $message = 'Invalid security token. Please refresh and try again.';
    $messageType = 'error';
} elseif (isset($_POST['placeorder'])) {
    $product_id = (int)($_POST['product_id'] ?? 0);
    $firstName = trim((string)($_POST['firstname'] ?? ''));
    $lastName = trim((string)($_POST['Lastname'] ?? ''));
    $fullname = trim($firstName . ' ' . $lastName);
    $street = trim((string)($_POST['street'] ?? ''));
    $city = trim((string)($_POST['city'] ?? ''));
    $postal_code = trim((string)($_POST['postal_code'] ?? ''));
    $quantity = max(1, min(1000, (int)($_POST['quantity'] ?? 1)));
    $order_type = 'General';

    $stmt = $Connection->prepare('SELECT product_name, price FROM Products WHERE product_id = ? LIMIT 1');
    $stmt->bind_param('i', $product_id);
    $stmt->execute();
    $product = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$product) {
        flash_set('error', 'Selected product does not exist.');
        redirect('./products.php');
    }

    $total_price = (float)$product['price'] * $quantity;

    $insert = $Connection->prepare(
        'INSERT INTO Orders (user_name, order_type, qty, receiver_name, street, city, postal_code, product_id, Order_total)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $insert->bind_param('ssissssid', $username, $order_type, $quantity, $fullname, $street, $city, $postal_code, $product_id, $total_price);

    if ($insert->execute()) {
        $order_id = (int)$insert->insert_id;
        $uStmt = $Connection->prepare('SELECT email, first_name FROM User_info WHERE user_name = ? LIMIT 1');
        $uStmt->bind_param('s', $username);
        $uStmt->execute();
        $uRow = $uStmt->get_result()->fetch_assoc();
        $uStmt->close();
        if ($uRow && !empty($uRow['email'])) {
            send_order_confirmation_email($uRow['email'], $uRow['first_name'], $order_id, (string)$product['product_name'], $quantity, $total_price);
        }
        send_admin_order_notification($order_id, $username, (string)$product['product_name'], $quantity, $total_price);
        $message = 'Order placed successfully! Please upload your payment slip below.';
        $messageType = 'success';
    } else {
        $message = 'Failed to place order. Please try again.';
        $messageType = 'error';
    }
    $insert->close();
} elseif (isset($_POST['Updateandorder'])) {
    $order_id = (int)($_POST['order_id'] ?? 0);
    $product_id = (int)($_POST['product_id'] ?? 0);
    $fullname = trim(trim((string)($_POST['firstname'] ?? '')) . ' ' . trim((string)($_POST['Lastname'] ?? '')));
    $street = trim((string)($_POST['street'] ?? ''));
    $city = trim((string)($_POST['city'] ?? ''));
    $postal_code = trim((string)($_POST['postal_code'] ?? ''));
    $quantity = max(1, min(1000, (int)($_POST['quantity'] ?? 1)));

    $stmt = $Connection->prepare('SELECT product_name, price FROM Products WHERE product_id = ? LIMIT 1');
    $stmt->bind_param('i', $product_id);
    $stmt->execute();
    $product = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($product) {
        $total_price = (float)$product['price'] * $quantity;

        $update = $Connection->prepare(
            'UPDATE Orders
             SET qty = ?, receiver_name = ?, street = ?, city = ?, postal_code = ?, Order_total = ?
             WHERE order_id = ? AND user_name = ?'
        );
        $update->bind_param('issssdis', $quantity, $fullname, $street, $city, $postal_code, $total_price, $order_id, $username);
        if ($update->execute()) {
            $message = 'Order updated successfully!';
            $messageType = 'success';
        } else {
            $message = 'Failed to update order.';
            $messageType = 'error';
        }
        $update->close();
    } else {
        $message = 'Product not found.';
        $messageType = 'error';
    }
} elseif (isset($_POST['Submit_payment'])) {
    $paid_amount = (float)($_POST['deposited_amount'] ?? 0);
    $bank = trim((string)($_POST['bank'] ?? ''));
    $payment_remark = trim((string)($_POST['payment_remark'] ?? ''));
    $order_id = (int)($_POST['order_id'] ?? 0);

    if ($order_id > 0) {
        $stmt = $Connection->prepare('SELECT order_id, Order_total FROM Orders WHERE order_id = ? AND user_name = ? LIMIT 1');
        $stmt->bind_param('is', $order_id, $username);
    } else {
        $stmt = $Connection->prepare('SELECT order_id, Order_total FROM Orders WHERE user_name = ? ORDER BY order_id DESC LIMIT 1');
        $stmt->bind_param('s', $username);
    }
    $stmt->execute();
    $order = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$order) {
        $message = 'No matching order found for payment.';
        $messageType = 'error';
    } elseif ($paid_amount <= 0 || $bank === '') {
        $message = 'Please enter a valid deposited amount and bank name.';
        $messageType = 'error';
        $total_price = (float)$order['Order_total'];
    } else {
        $targetDir = private_upload_dir('paymentslips');
        $upload = secure_upload(
            $_FILES['payment_slip'] ?? [],
            $targetDir,
            ['pdf', 'jpg', 'jpeg', 'png'],
            ['application/pdf', 'image/jpeg', 'image/png'],
            5242880
        );

        if (!$upload['ok']) {
            $message = $upload['error'] ?? 'Payment slip upload failed.';
            $messageType = 'error';
            $total_price = (float)$order['Order_total'];
            $order_id = (int)$order['order_id'];
        } else {
            $orderIdVal = (int)$order['order_id'];
            $receiptName = (string)$upload['filename'];

            $insert = $Connection->prepare(
                'INSERT INTO Payment (order_id, amount, bank, remark, receipt_url)
                 VALUES (?, ?, ?, ?, ?)'
            );
            $insert->bind_param('idsss', $orderIdVal, $paid_amount, $bank, $payment_remark, $receiptName);

            if ($insert->execute()) {
                $insert->close();
                flash_set('success', 'Payment submitted successfully!');
                redirect('./my_orders.php');
            } else {
                $insert->close();
                $message = 'Failed to save payment record.';
                $messageType = 'error';
                $total_price = (float)$order['Order_total'];
            }
        }
    }
} elseif (isset($_POST['Delete_order'])) {
    $order_id = (int)($_POST['order_id'] ?? 0);

    if ($order_id > 0) {
        $del = $Connection->prepare('DELETE FROM Orders WHERE order_id = ? AND user_name = ? LIMIT 1');
        $del->bind_param('is', $order_id, $username);
    } else {
        $stmt = $Connection->prepare('SELECT order_id FROM Orders WHERE user_name = ? ORDER BY order_id DESC LIMIT 1');
        $stmt->bind_param('s', $username);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if (!$row) {
            flash_set('error', 'No order found to delete.');
            redirect('./my_orders.php');
        }
        $latestId = (int)$row['order_id'];
        $del = $Connection->prepare('DELETE FROM Orders WHERE order_id = ? AND user_name = ? LIMIT 1');
        $del->bind_param('is', $latestId, $username);
    }

    if ($del->execute() && $del->affected_rows > 0) {
        $del->close();
        flash_set('success', 'Order deleted successfully.');
        redirect('./products.php');
    } else {
        $del->close();
        $message = 'Failed to delete order.';
        $messageType = 'error';
    }
} else {
    // Load the user's most recent order for convenience if visited directly
    $stmt = $Connection->prepare('SELECT order_id, product_id, Order_total FROM Orders WHERE user_name = ? ORDER BY order_id DESC LIMIT 1');
    $stmt->bind_param('s', $username);
    $stmt->execute();
    $latest = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if ($latest) {
        $order_id = (int)$latest['order_id'];
        $product_id = (int)$latest['product_id'];
        $total_price = (float)$latest['Order_total'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment</title>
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
        <?php if ($message !== ''): ?>
            <p style="text-align:center; padding:8px; color: <?php echo $messageType === 'error' ? '#b42318' : '#0b7a3b'; ?>;">
                <?php echo e($message); ?>
            </p>
        <?php endif; ?>

        <form action="paymentpage.php" method="POST" enctype="multipart/form-data">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="order_id" value="<?php echo $order_id; ?>">
            <hr>

            <div class="step">
                <h3>Step 2</h3>
                <label for="calculated-amount">Calculated Amount (Rs.)</label>
                <input type="text" id="calculated-amount" name="calculated_amount" value="<?php echo e(number_format($total_price, 2, '.', '')); ?>" readonly>
            </div>

            <hr>

            <div class="step">
                <h3>Step 3</h3>
                <label for="deposited-amount">Deposited Amount</label>
                <input type="number" step="0.01" min="0.01" id="deposited-amount" name="deposited_amount" required>

                <label for="bank">Bank</label>
                <input type="text" id="bank" name="bank" required>

                <label for="payment-slip">Add Your Payment Slip (PDF, JPG, PNG — max 5 MB)</label>
                <input type="file" id="payment-slip" name="payment_slip" accept=".pdf,.jpg,.jpeg,.png" required>

                <label for="payment-remark">Payment Remark</label>
                <textarea id="payment-remark" name="payment_remark" placeholder="Type your comments" required></textarea>

                <button type="submit" name="Submit_payment" id="place-order-btn">Proceed Payment</button>
            </div>
        </form>
        <br>

        <?php if ($order_id > 0): ?>
            <form action="paymentpage.php" method="POST" onsubmit="return confirm('Delete this order?');">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="order_id" value="<?php echo $order_id; ?>">
                <button type="submit" name="Delete_order" id="delete-order-btn">Delete Order</button>
            </form>
            <br>
            <form action="Update_order.php" method="POST">
                <?php echo csrf_field(); ?>
                <input type="hidden" id="product_id" name="product_id" value="<?php echo $product_id; ?>">
                <button type="submit" name="Edit_order" id="Edit_order">Edit Order</button>
            </form>
        <?php endif; ?>
    </div>

    <?php include __DIR__ . '/footer.php'; ?>
</body>
</html>
