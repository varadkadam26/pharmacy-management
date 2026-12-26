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

$stmt = $Connection->prepare('SELECT product_id, product_name, product_description, price, image_url FROM Products WHERE product_id = ? LIMIT 1');
$stmt->bind_param('i', $product_id);
$stmt->execute();
$product = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$product) {
    redirect('./products.php');
}

$img = basename((string)($product['image_url'] ?? ''));
$imagePath = $img !== '' ? './Images/product-icons/' . rawurlencode($img) : './Images/Pharmacy X Icon.png';
$pxPageTitle = 'Order Details';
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
                <span class="px-eyebrow">Step 1 of 2</span>
                <h1>Delivery details</h1>
                <p>Enter your recipient and address details to reserve your order.</p>
            </div>
        </section>

        <section class="px-section px-section--tight">
            <div class="px-container" style="max-width:960px;">
                <div class="px-split" style="grid-template-columns: 1.3fr 0.7fr; align-items:start; gap:32px;">
                    <div class="px-card px-reveal">
                        <form action="./paymentpage.php" method="POST">
                            <?php echo csrf_field(); ?>
                            <input type="hidden" id="product_id" name="product_id" value="<?php echo (int)$product['product_id']; ?>">

                            <div class="px-form-grid">
                                <div class="px-field">
                                    <label for="username">First Name</label>
                                    <input type="text" id="username" class="px-input" name="firstname" placeholder="First name" required>
                                </div>
                                <div class="px-field">
                                    <label for="fullname">Last Name</label>
                                    <input type="text" id="fullname" class="px-input" name="Lastname" placeholder="Last name" required>
                                </div>
                            </div>

                            <div class="px-field">
                                <label for="street">Street Address</label>
                                <input type="text" id="street" class="px-input" name="street" placeholder="House no. and street" required>
                            </div>

                            <div class="px-form-grid">
                                <div class="px-field">
                                    <label for="City">City</label>
                                    <input type="text" id="City" class="px-input" name="city" placeholder="City" required>
                                </div>
                                <div class="px-field">
                                    <label for="postal-code">Postal Code</label>
                                    <input type="text" id="postal-code" class="px-input" name="postal_code" placeholder="Postal code" required>
                                </div>
                            </div>

                            <div class="px-field" style="max-width:180px;">
                                <label for="quantity">Quantity</label>
                                <input type="number" id="quantity" class="px-input" name="quantity" min="1" max="1000" value="1" required>
                            </div>

                            <button type="submit" id="place-order-btn" name="placeorder" class="px-btn px-btn-primary px-btn-block px-mt-2">
                                Continue to Payment
                            </button>
                        </form>
                    </div>

                    <aside class="px-card px-reveal px-reveal-delay-1" style="background:var(--px-ivory-deep);">
                        <span class="px-eyebrow">Selected Item</span>
                        <div style="background:var(--px-surface); border:1px solid var(--px-border); border-radius:4px; padding:20px; margin:16px 0; text-align:center;">
                            <img src="<?php echo e($imagePath); ?>" alt="<?php echo e($product['product_name']); ?>" style="height:120px; margin:0 auto; object-fit:contain;">
                        </div>
                        <h3 class="px-h3"><?php echo e($product['product_name']); ?></h3>
                        <p class="px-text-sm px-text-muted px-mt-1"><?php echo e($product['product_description']); ?></p>
                        <div style="margin-top:18px; padding-top:14px; border-top:1px solid var(--px-border-strong); display:flex; justify-content:space-between; align-items:center;">
                            <span class="px-text-sm px-text-muted">Unit Price</span>
                            <strong style="color:var(--px-forest);">Rs. <?php echo e(number_format((float)$product['price'], 2)); ?></strong>
                        </div>
                    </aside>
                </div>
            </div>
        </section>
    </main>

    <?php include __DIR__ . '/footer.php'; ?>
</body>
</html>
