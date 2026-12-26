<?php
require_once __DIR__ . '/db_Config/bootstrap.php';
require_login('./signin.php');
require_once __DIR__ . '/db_Config/config.php';

$stmt = $Connection->prepare('SELECT product_id, product_name, product_description, price, stock_quantity, image_url FROM Products ORDER BY product_id ASC');
$stmt->execute();
$products = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
$pxPageTitle = 'Apothecary';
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
                <span class="px-eyebrow">Apothecary Catalog</span>
                <h1>Healthcare essentials, clearly curated.</h1>
                <p>Browse available products below. Need a prescription item fulfilled? <a href="contact.php" class="px-auth-link">Upload your prescription</a>.</p>
            </div>
        </section>

        <section class="px-section px-section--tight">
            <div class="px-container">
                <div class="px-toolbar">
                    <div class="px-search-box">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                        <input type="search" id="px-product-search" placeholder="Search medicines, vitamins, devices..." aria-label="Search products">
                    </div>

                    <div class="px-chip-row" role="tablist" aria-label="Filter by availability">
                        <button type="button" class="px-chip is-active" data-filter-stock="all">All (<?php echo count($products); ?>)</button>
                        <button type="button" class="px-chip" data-filter-stock="in">In Stock</button>
                        <button type="button" class="px-chip" data-filter-stock="low">Low Stock</button>
                    </div>
                </div>

                <?php if (empty($products)): ?>
                    <div class="px-card" style="text-align:center;">
                        <p class="px-text-muted">No products are currently listed.</p>
                    </div>
                <?php else: ?>
                    <div class="px-product-grid">
                        <?php foreach ($products as $idx => $row):
                            $qty = (int)$row['stock_quantity'];
                            $stockKey = $qty <= 0 ? 'out' : ($qty <= 15 ? 'low' : 'in');
                            $stockLabel = $qty <= 0 ? 'Out of stock' : ($qty <= 15 ? 'Low stock' : 'In stock');
                            $dotClass = $qty <= 0 ? 'is-out' : ($qty <= 15 ? 'is-low' : '');
                            $img = basename((string)($row['image_url'] ?? ''));
                            $imagePath = $img !== '' ? './Images/product-icons/' . rawurlencode($img) : './Images/Pharmacy X Icon.png';
                        ?>
                            <article class="px-product-card px-reveal px-reveal-delay-<?php echo ($idx % 3) + 1; ?>"
                                     data-product-card
                                     data-stock="<?php echo $stockKey; ?>"
                                     data-search="<?php echo e($row['product_name'] . ' ' . $row['product_description']); ?>">
                                <div class="px-product-media">
                                    <span class="px-stock-dot <?php echo $dotClass; ?>"><?php echo $stockLabel; ?></span>
                                    <img src="<?php echo e($imagePath); ?>" alt="<?php echo e($row['product_name']); ?>" loading="lazy">
                                </div>
                                <div class="px-product-body">
                                    <h3 class="px-product-name"><?php echo e($row['product_name']); ?></h3>
                                    <p class="px-product-desc"><?php echo e($row['product_description']); ?></p>
                                    <div class="px-product-footer">
                                        <span class="px-product-price">Rs. <?php echo e(number_format((float)$row['price'], 2)); ?></span>
                                        <form action="./order_product.php" method="POST">
                                            <?php echo csrf_field(); ?>
                                            <input type="hidden" name="prdct_id" value="<?php echo (int)$row['product_id']; ?>">
                                            <button class="px-btn px-btn-primary px-btn-sm" name="buynowbtn" type="submit" <?php echo $qty <= 0 ? 'disabled' : ''; ?>>
                                                <?php echo $qty <= 0 ? 'Unavailable' : 'Order'; ?>
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                    <p id="px-no-results" class="px-text-muted px-mt-4" style="display:none; text-align:center;">No matching products found.</p>
                <?php endif; ?>
            </div>
        </section>
    </main>

    <?php include __DIR__ . '/footer.php'; ?>
</body>
</html>
