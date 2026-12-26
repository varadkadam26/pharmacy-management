<?php
require_once __DIR__ . '/db_Config/bootstrap.php';
require_role('Admin', './index.php');
require_once __DIR__ . '/db_Config/config.php';

$flash = flash_get();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        flash_set('error', 'Invalid security token. Please refresh and try again.');
        redirect('./addDelete_Product.php');
    }

    // Add product
    if (isset($_POST['submitbtn'])) {
        $product_name = trim((string)($_POST['product_name'] ?? ''));
        $price = (float)($_POST['price'] ?? 0);
        $expire_date_raw = trim((string)($_POST['expire_date'] ?? ''));
        $expire_date = $expire_date_raw !== '' ? $expire_date_raw : null;
        $quantity = max(0, (int)($_POST['quantity'] ?? 0));
        $description = trim((string)($_POST['description'] ?? ''));
        $img_url = null;

        if ($product_name === '' || $price < 0) {
            flash_set('error', 'Please enter a valid product name and price.');
            redirect('./addDelete_Product.php');
        }

        if (isset($_FILES['prdct_IMAGE']) && $_FILES['prdct_IMAGE']['error'] !== UPLOAD_ERR_NO_FILE) {
            $upload = secure_upload(
                $_FILES['prdct_IMAGE'],
                __DIR__ . '/Images/product-icons',
                ['jpg', 'jpeg', 'png', 'webp'],
                ['image/jpeg', 'image/png', 'image/webp'],
                3145728
            );
            if (!$upload['ok']) {
                flash_set('error', $upload['error'] ?? 'Product image upload failed.');
                redirect('./addDelete_Product.php');
            }
            $img_url = $upload['filename'];
        }

        $stmt = $Connection->prepare(
            'INSERT INTO Products (product_name, product_description, price, stock_quantity, image_url, expire_date)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $stmt->bind_param('ssdiss', $product_name, $description, $price, $quantity, $img_url, $expire_date);
        if ($stmt->execute()) {
            flash_set('success', 'Product added successfully.');
        } else {
            flash_set('error', 'Failed to add product.');
        }
        $stmt->close();
        redirect('./addDelete_Product.php');
    }

    // Delete product
    if (isset($_POST['deletprdct'])) {
        $product_id = (int)($_POST['product_id'] ?? 0);
        if ($product_id > 0) {
            $stmt = $Connection->prepare('DELETE FROM Products WHERE product_id = ?');
            $stmt->bind_param('i', $product_id);
            if ($stmt->execute()) {
                flash_set('success', 'Product deleted successfully.');
            } else {
                flash_set('error', 'Failed to delete product.');
            }
            $stmt->close();
        }
        redirect('./addDelete_Product.php');
    }

    // Edit product
    if (isset($_POST['editprdct'])) {
        $product_id = (int)($_POST['product_id'] ?? 0);
        $qty = max(0, (int)($_POST['qtyedit'] ?? 0));
        $price = max(0, (float)($_POST['Priceedt'] ?? 0));
        if ($product_id > 0) {
            $stmt = $Connection->prepare('UPDATE Products SET stock_quantity = ?, price = ? WHERE product_id = ?');
            $stmt->bind_param('idi', $qty, $price, $product_id);
            if ($stmt->execute()) {
                flash_set('success', 'Product updated successfully.');
            } else {
                flash_set('error', 'Failed to update product.');
            }
            $stmt->close();
        }
        redirect('./addDelete_Product.php');
    }
}

$products = $Connection->query('SELECT product_id, product_name, stock_quantity, price FROM Products ORDER BY product_id ASC')->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Products</title>
    <link rel="stylesheet" href="./CSS/index.css">
    <link rel="stylesheet" href="./CSS/addDelete_Product.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
    <link rel="icon" type="image/png" sizes="32x32" href="./Images/Pharmacy X Icon.png">
    <link rel="icon" type="image/png" sizes="16x16" href="./Images/Pharmacy X Icon.png">
</head>
<body>
    <?php include __DIR__ . '/header.php'; ?>

    <?php if ($flash): ?>
        <p style="text-align:center; padding:8px; color: <?php echo $flash['type'] === 'success' ? '#0b7a3b' : '#b42318'; ?>;">
            <?php echo e($flash['message']); ?>
        </p>
    <?php endif; ?>

    <div class="product-form">
        <h2>Product Add</h2>
        <div class="add-product-form">
            <div class="add-product-form-container">
                <form action="addDelete_Product.php" method="POST" enctype="multipart/form-data">
                    <?php echo csrf_field(); ?>
                    <div class="add-porduct-row">
                        <input type="text" class="add-products-inputs product-name" placeholder="Product Name" name="product_name" onkeyup="checkProductDetails();" required>
                        <input type="number" step="0.01" min="0" class="add-products-inputs product-name-input product-price" placeholder="Price" name="price" onkeyup="checkProductDetails();" required>
                    </div>
                    <div class="add-product-row">
                        <input type="date" class="add-products-inputs" placeholder="Expire Date" name="expire_date">
                        <input type="number" min="0" class="add-products-inputs" placeholder="Quantity" name="quantity" required>
                    </div>
                    <div class="add-product row">
                        <input type="file" class="add-product-inputs choose-file-input" name="prdct_IMAGE" accept=".jpg,.jpeg,.png,.webp">
                    </div>
                    <div class="add-product-row description_box">
                        <textarea name="description" placeholder="Description" cols="55" rows="4"></textarea>
                    </div>
                    <div class="error-content"></div>
                    <div class="submit-button-container">
                        <button class="submit-button" name="submitbtn" type="submit">Submit</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="product-container">
        <div class="product-heading">
            <h2 class="product-list-heading">Products</h2>
        </div>

        <div class="products-list-container">
            <table>
                <tr>
                    <th>Product ID</th>
                    <th>Product Name</th>
                    <th>Quantity</th>
                    <th>Price</th>
                    <th>Edit</th>
                    <th>Delete</th>
                </tr>
                <?php if (!empty($products)): ?>
                    <?php foreach ($products as $row):
                        $pID = (int)$row['product_id'];
                        $formId = 'prod-form-' . $pID;
                    ?>
                        <tr>
                            <td><?php echo $pID; ?></td>
                            <td><?php echo e($row['product_name']); ?></td>
                            <td>
                                <form id="<?php echo $formId; ?>" action="addDelete_Product.php" method="POST">
                                    <?php echo csrf_field(); ?>
                                    <input type="hidden" name="product_id" value="<?php echo $pID; ?>">
                                    <input type="number" value="<?php echo (int)$row['stock_quantity']; ?>" min="0" name="qtyedit">
                                </form>
                            </td>
                            <td><input type="number" step="0.01" min="0" value="<?php echo e($row['price']); ?>" name="Priceedt" form="<?php echo $formId; ?>"></td>
                            <td><button type="submit" form="<?php echo $formId; ?>" name="editprdct" class="edit-product-button">Edit</button></td>
                            <td><button type="submit" form="<?php echo $formId; ?>" name="deletprdct" class="delete-product-button" onclick="return confirm('Delete this product?');">Delete</button></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="6">No products found</td></tr>
                <?php endif; ?>
            </table>
        </div>
    </div>

    <?php include __DIR__ . '/footer.php'; ?>
    <script src="./JS/addDelete_Product.js"></script>
</body>
</html>
