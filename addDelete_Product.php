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
        flash_set($stmt->execute() ? 'success' : 'error', $stmt->affected_rows > 0 ? 'Product added successfully.' : 'Failed to add product.');
        $stmt->close();
        redirect('./addDelete_Product.php');
    }

    if (isset($_POST['deletprdct'])) {
        $product_id = (int)($_POST['product_id'] ?? 0);
        if ($product_id > 0) {
            $stmt = $Connection->prepare('DELETE FROM Products WHERE product_id = ?');
            $stmt->bind_param('i', $product_id);
            flash_set($stmt->execute() ? 'success' : 'error', 'Product deleted.');
            $stmt->close();
        }
        redirect('./addDelete_Product.php');
    }

    if (isset($_POST['editprdct'])) {
        $product_id = (int)($_POST['product_id'] ?? 0);
        $qty = max(0, (int)($_POST['qtyedit'] ?? 0));
        $price = max(0, (float)($_POST['Priceedt'] ?? 0));
        if ($product_id > 0) {
            $stmt = $Connection->prepare('UPDATE Products SET stock_quantity = ?, price = ? WHERE product_id = ?');
            $stmt->bind_param('idi', $qty, $price, $product_id);
            flash_set($stmt->execute() ? 'success' : 'error', 'Product updated.');
            $stmt->close();
        }
        redirect('./addDelete_Product.php');
    }
}

$products = $Connection->query('SELECT product_id, product_name, stock_quantity, price, image_url FROM Products ORDER BY product_id ASC')->fetch_all(MYSQLI_ASSOC);
$pxPageTitle = 'Manage Products';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php include __DIR__ . '/includes/ui_head.php'; ?>
</head>
<body>
    <div class="px-drawer-backdrop" id="px-side-backdrop"></div>
    <div class="px-dash">
        <aside class="px-sidebar" id="px-sidebar">
            <a href="index.php" class="px-sidebar-brand">
                <img src="./Images/Pharmacy X.png" alt="PharmacyX">
            </a>
            <div class="px-sidebar-role">Admin Console</div>
            <nav class="px-sidebar-nav">
                <a href="admin_DB.php">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg>
                    Overview
                </a>
                <a href="addDelete_Product.php" class="is-active">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="m7.5 4.27 9 5.15"/><path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/></svg>
                    Products
                </a>
                <a href="index.php">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/></svg>
                    Storefront
                </a>
                <a href="logout.php" onclick="return confirm('Sign out now?')">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                    Sign Out
                </a>
            </nav>
            <div class="px-sidebar-foot">
                Signed in as <strong><?php echo e($_SESSION['username']); ?></strong>
            </div>
        </aside>

        <div class="px-dash-main">
            <header class="px-dash-topbar">
                <div style="display:flex; align-items:center; gap:12px;">
                    <button type="button" class="px-sidebar-toggle" data-sidebar-toggle aria-label="Toggle sidebar">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><line x1="3" y1="7" x2="21" y2="7"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="17" x2="21" y2="17"/></svg>
                    </button>
                    <h1 class="px-dash-title">Product Inventory</h1>
                </div>
                <a href="admin_DB.php" class="px-btn px-btn-outline px-btn-sm">&larr; Back</a>
            </header>

            <main class="px-dash-content">
                <?php if ($flash): ?>
                    <div class="px-alert <?php echo $flash['type'] === 'success' ? 'px-alert--success' : 'px-alert--error'; ?>"><?php echo e($flash['message']); ?></div>
                <?php endif; ?>

                <section class="px-card px-enter">
                    <h3 class="px-h3 px-mb-2">Add New Product</h3>
                    <form action="addDelete_Product.php" method="POST" enctype="multipart/form-data">
                        <?php echo csrf_field(); ?>
                        <div class="px-form-grid">
                            <div class="px-field"><label>Product Name</label><input type="text" class="px-input" name="product_name" required></div>
                            <div class="px-field"><label>Price (Rs.)</label><input type="number" step="0.01" min="0" class="px-input" name="price" required></div>
                        </div>
                        <div class="px-form-grid">
                            <div class="px-field"><label>Stock Quantity</label><input type="number" min="0" class="px-input" name="quantity" required></div>
                            <div class="px-field"><label>Expiry Date (Optional)</label><input type="date" class="px-input" name="expire_date"></div>
                        </div>
                        <div class="px-field">
                            <label>Product Image</label>
                            <div class="px-dropzone" style="padding:18px;">
                                <input type="file" name="prdct_IMAGE" accept=".jpg,.jpeg,.png,.webp">
                                <div class="px-dropzone-title">Drop product image here, or click to upload</div>
                                <div class="px-dropzone-hint">JPG, PNG, or WebP &middot; Max 3 MB</div>
                                <div class="px-dropzone-file"></div>
                            </div>
                        </div>
                        <div class="px-field"><label>Description</label><textarea class="px-textarea" name="description" style="min-height:84px;"></textarea></div>
                        <button class="px-btn px-btn-primary px-btn-sm" name="submitbtn" type="submit">Add Product</button>
                    </form>
                </section>

                <section class="px-reveal">
                    <h2 class="px-h2 px-mb-2">Current Inventory (<?php echo count($products); ?>)</h2>
                    <div class="px-table-wrap">
                        <table class="px-table">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Product</th>
                                    <th>Stock</th>
                                    <th>Price (Rs.)</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($products)): ?>
                                    <?php foreach ($products as $row):
                                        $pID = (int)$row['product_id'];
                                        $formId = 'prod-form-' . $pID;
                                    ?>
                                        <tr>
                                            <td><strong>#<?php echo $pID; ?></strong></td>
                                            <td><?php echo e($row['product_name']); ?></td>
                                            <td>
                                                <form id="<?php echo $formId; ?>" action="addDelete_Product.php" method="POST">
                                                    <?php echo csrf_field(); ?>
                                                    <input type="hidden" name="product_id" value="<?php echo $pID; ?>">
                                                    <input class="px-input" style="max-width:100px; min-height:38px;" type="number" value="<?php echo (int)$row['stock_quantity']; ?>" min="0" name="qtyedit">
                                                </form>
                                            </td>
                                            <td>
                                                <input class="px-input" style="max-width:120px; min-height:38px;" type="number" step="0.01" min="0" value="<?php echo e($row['price']); ?>" name="Priceedt" form="<?php echo $formId; ?>">
                                            </td>
                                            <td>
                                                <div style="display:flex; gap:8px;">
                                                    <button type="submit" form="<?php echo $formId; ?>" name="editprdct" class="px-btn px-btn-outline px-btn-sm">Save</button>
                                                    <button type="submit" form="<?php echo $formId; ?>" name="deletprdct" class="px-btn px-btn-danger px-btn-sm" onclick="return confirm('Delete this product?');">Delete</button>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr><td colspan="5" style="text-align:center; padding:32px; color:var(--px-muted);">No products found.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </section>
            </main>
        </div>
    </div>
    <script src="./JS/motion.js" defer></script>
</body>
</html>
