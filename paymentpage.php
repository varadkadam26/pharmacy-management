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
        $message = 'Order #' . $order_id . ' placed successfully. Please upload your bank transfer slip below.';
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

    $stmt = $Connection->prepare('SELECT price FROM Products WHERE product_id = ? LIMIT 1');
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
            $message = 'Order updated successfully.';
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
                flash_set('success', 'Payment slip submitted securely! We will verify it shortly.');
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
        flash_set('success', 'Order removed successfully.');
        redirect('./products.php');
    } else {
        $del->close();
        $message = 'Failed to delete order.';
        $messageType = 'error';
    }
} else {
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
$pxPageTitle = 'Payment Submission';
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
                <span class="px-eyebrow">Step 2 of 2</span>
                <h1>Complete payment</h1>
                <p>Upload your bank deposit slip privately. All slips are protected from public access.</p>
            </div>
        </section>

        <section class="px-section px-section--tight">
            <div class="px-container" style="max-width:720px;">
                <?php if ($message !== ''): ?>
                    <div class="px-alert <?php echo $messageType === 'error' ? 'px-alert--error' : 'px-alert--success'; ?>">
                        <?php echo e($message); ?>
                    </div>
                <?php endif; ?>

                <div class="px-card px-reveal">
                    <div style="display:flex; justify-content:space-between; align-items:center; padding-bottom:20px; margin-bottom:24px; border-bottom:1px solid var(--px-border); flex-wrap:wrap; gap:12px;">
                        <div>
                            <span class="px-text-sm px-text-muted">Order Reference</span>
                            <div class="px-h3"><?php echo $order_id > 0 ? '#' . $order_id : '—'; ?></div>
                        </div>
                        <div style="text-align:right;">
                            <span class="px-text-sm px-text-muted">Amount Due</span>
                            <div class="px-serif" style="font-size:2rem; line-height:1.1; color:var(--px-forest);">
                                Rs. <?php echo e(number_format($total_price, 2)); ?>
                            </div>
                        </div>
                    </div>

                    <form action="paymentpage.php" method="POST" enctype="multipart/form-data">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="order_id" value="<?php echo $order_id; ?>">

                        <div class="px-form-grid">
                            <div class="px-field">
                                <label for="deposited-amount">Deposited Amount (Rs.)</label>
                                <input type="number" step="0.01" min="0.01" id="deposited-amount" class="px-input" name="deposited_amount" value="<?php echo $total_price > 0 ? e(number_format($total_price, 2, '.', '')) : ''; ?>" required>
                            </div>
                            <div class="px-field">
                                <label for="bank">Bank Name</label>
                                <input type="text" id="bank" class="px-input" name="bank" placeholder="e.g. BOC, Commercial Bank" required>
                            </div>
                        </div>

                        <div class="px-field">
                            <label for="payment-slip">Payment Slip (Private Upload)</label>
                            <div class="px-dropzone">
                                <input type="file" id="payment-slip" name="payment_slip" accept=".pdf,.jpg,.jpeg,.png" required>
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                                <div class="px-dropzone-title">Drop your payment slip here, or click to browse</div>
                                <div class="px-dropzone-hint">PDF, JPG, or PNG &middot; Maximum 5 MB</div>
                                <div class="px-dropzone-file"></div>
                            </div>
                        </div>

                        <div class="px-field">
                            <label for="payment-remark">Payment Remark</label>
                            <textarea id="payment-remark" class="px-textarea" name="payment_remark" placeholder="Reference number or notes for verification" required style="min-height:92px;"></textarea>
                        </div>

                        <button type="submit" name="Submit_payment" class="px-btn px-btn-primary px-btn-block px-mt-1">
                            Submit Payment Slip
                        </button>
                    </form>

                    <?php if ($order_id > 0): ?>
                        <div style="display:flex; flex-wrap:wrap; gap:12px; margin-top:20px; padding-top:20px; border-top:1px solid var(--px-border);">
                            <form action="Update_order.php" method="POST" style="flex:1;">
                                <?php echo csrf_field(); ?>
                                <input type="hidden" name="product_id" value="<?php echo $product_id; ?>">
                                <button type="submit" name="Edit_order" class="px-btn px-btn-outline px-btn-block px-btn-sm">Edit Order</button>
                            </form>
                            <form action="paymentpage.php" method="POST" style="flex:1;" onsubmit="return confirm('Delete this order?');">
                                <?php echo csrf_field(); ?>
                                <input type="hidden" name="order_id" value="<?php echo $order_id; ?>">
                                <button type="submit" name="Delete_order" class="px-btn px-btn-danger px-btn-block px-btn-sm">Delete Order</button>
                            </form>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </section>
    </main>

    <?php include __DIR__ . '/footer.php'; ?>
</body>
</html>
