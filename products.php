<?php
require_once __DIR__ . '/db_Config/bootstrap.php';
require_login('./signin.php');
require_once __DIR__ . '/db_Config/config.php';

$stmt = $Connection->prepare('SELECT product_id, product_name, product_description, price, stock_quantity, image_url FROM Products ORDER BY product_id ASC');
$stmt->execute();
$products = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Products</title>
    <link rel="stylesheet" href="./CSS/index.css">
    <link rel="stylesheet" href="./CSS/products.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
    <link rel="icon" type="image/png" sizes="32x32" href="./Images/Pharmacy X Icon.png">
    <link rel="icon" type="image/png" sizes="16x16" href="./Images/Pharmacy X Icon.png">
</head>
<body>
    <?php include __DIR__ . '/header.php'; ?>

    <div class="main-image-container">
        <div class="main-heading-container">
            <h1 class="main-heading">Quick, Easy, and Affordable <br> Healthcare Solutions.</h1>
            <a href="#prducts"><button class="main-heading-button" type="button">Shop Now</button></a>
        </div>

        <div id="image-container">
            <img src="./Images/product-image-slider-1.jpg" alt="PharmacyX Products" id="main-image">
        </div>
    </div>

    <div class="products-section-container">
        <div class="products-heading-container">
            <div class="product-heading" id="prducts">Products</div>
        </div>
        <div class="product-content-container">
            <?php if (empty($products)): ?>
                <p style="text-align:center; width:100%;">No products available at the moment.</p>
            <?php else: ?>
                <?php foreach ($products as $row):
                    $img = basename((string)($row['image_url'] ?? ''));
                    $imagePath = $img !== '' ? './Images/product-icons/' . rawurlencode($img) : './Images/Pharmacy X Icon.png';
                ?>
                    <div class="products-container">
                        <div class="product-image-container">
                            <img src="<?php echo e($imagePath); ?>" alt="<?php echo e($row['product_name']); ?>" class="item-image">
                        </div>
                        <div class="product-details-container">
                            <p class="item-name"><?php echo e($row['product_name']); ?></p>
                            <p class="product-discription"><?php echo e($row['product_description']); ?></p>
                            <p class="item-price">Rs. <?php echo e(number_format((float)$row['price'], 2)); ?></p>
                            <form action="./order_product.php" method="POST">
                                <?php echo csrf_field(); ?>
                                <input type="hidden" name="prdct_id" value="<?php echo (int)$row['product_id']; ?>">
                                <button class="item-buynow-button" name="buynowbtn" type="submit">Buy Now</button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <?php include __DIR__ . '/footer.php'; ?>
    <script src="./JS/products.js"></script>
</body>
</html>
