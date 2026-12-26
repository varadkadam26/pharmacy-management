<?php
require_once __DIR__ . '/db_Config/bootstrap.php';
$pxPageTitle = 'About Us';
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
                <span class="px-eyebrow">Our Philosophy</span>
                <h1>Quietly dependable healthcare, built around people.</h1>
                <p>PharmacyX brings everyday essentials and private prescription support together in one modern, trustworthy online space.</p>
            </div>
        </section>

        <section class="px-section">
            <div class="px-container px-split">
                <div class="px-split-media px-reveal">
                    <img src="./Images/AboutUs.png" alt="About PharmacyX" loading="lazy">
                </div>
                <div class="px-reveal px-reveal-delay-1">
                    <span class="px-eyebrow">Founded 2024</span>
                    <h2 class="px-h2 px-mt-1">Accessible care without the noise.</h2>
                    <p class="px-lead px-mt-2">
                        PharmacyX is committed to providing accessible, clearly priced healthcare solutions tailored to everyday life. We prioritize privacy, clarity, and responsive customer support at every step of your order.
                    </p>
                    <p class="px-mt-2 px-text-muted">
                        From our dispensary at Havelock Road, Colombo 05, our team reviews orders, verifies submitted bank slips, and coordinates prompt dispatch right to your doorstep.
                    </p>
                    <div style="display:flex; flex-wrap:wrap; gap:12px; margin-top:28px;">
                        <a href="products.php" class="px-btn px-btn-primary">Browse Apothecary</a>
                        <a href="contact.php" class="px-btn px-btn-outline">Contact Support</a>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <?php include __DIR__ . '/footer.php'; ?>
</body>
</html>
