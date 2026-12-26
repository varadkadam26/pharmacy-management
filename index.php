<?php
require_once __DIR__ . '/db_Config/bootstrap.php';
$pxPageTitle = 'Modern Digital Pharmacy';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php include __DIR__ . '/includes/ui_head.php'; ?>
</head>
<body>
    <?php include __DIR__ . '/header.php'; ?>

    <main>
        <!-- Editorial Hero -->
        <section class="px-hero">
            <div class="px-container px-hero-grid">
                <div class="px-hero-copy px-enter">
                    <span class="px-eyebrow px-eyebrow--light">Online Pharmacy &amp; Care</span>
                    <h1 class="px-h1 px-hero-title">
                        Thoughtful care for <em>everyday</em> wellbeing.
                    </h1>
                    <p class="px-hero-desc">
                        Order trusted essentials, submit prescriptions through a private encrypted workflow, and track every delivery from a calm, dependable digital pharmacy.
                    </p>
                    <div class="px-hero-ctas">
                        <a href="products.php" class="px-btn px-btn-ivory">
                            Explore Apothecary
                            <svg class="px-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
                        </a>
                        <a href="contact.php" class="px-btn px-btn-outline-light">Upload Prescription</a>
                    </div>
                    <div class="px-hero-meta">
                        <div>
                            <div class="px-hero-stat-num">1–2d</div>
                            <div class="px-hero-stat-label">Typical Dispatch</div>
                        </div>
                        <div>
                            <div class="px-hero-stat-num">Private</div>
                            <div class="px-hero-stat-label">Encrypted Uploads</div>
                        </div>
                        <div>
                            <div class="px-hero-stat-num">Direct</div>
                            <div class="px-hero-stat-label">Pharmacist Support</div>
                        </div>
                    </div>
                </div>

                <div class="px-hero-visual px-enter">
                    <div class="px-hero-frame">
                        <img src="./Images/product-image-slider-1.jpg" alt="PharmacyX curated healthcare essentials" data-parallax="0.06">
                    </div>
                    <div class="px-hero-caption">
                        <span>PharmacyX Dispensary</span>
                        <span>Colombo 05</span>
                    </div>
                </div>
            </div>
        </section>

        <!-- Categories Band -->
        <section class="px-section">
            <div class="px-container">
                <div class="px-section-head px-reveal">
                    <div>
                        <span class="px-eyebrow">Departments</span>
                        <h2 class="px-h2">Curated by everyday need</h2>
                    </div>
                    <a href="products.php" class="px-btn px-btn-outline px-btn-sm">
                        View All Products
                        <svg class="px-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
                    </a>
                </div>

                <div class="px-cat-grid px-reveal">
                    <a href="products.php" class="px-cat-item">
                        <span class="px-cat-num">01</span>
                        <div>
                            <div class="px-cat-title">Vitamins</div>
                            <p class="px-cat-desc">Daily nutritional support for balance and immunity.</p>
                        </div>
                    </a>
                    <a href="products.php" class="px-cat-item">
                        <span class="px-cat-num">02</span>
                        <div>
                            <div class="px-cat-title">Pain Relief</div>
                            <p class="px-cat-desc">Dependable over-the-counter options for comfort.</p>
                        </div>
                    </a>
                    <a href="products.php" class="px-cat-item">
                        <span class="px-cat-num">03</span>
                        <div>
                            <div class="px-cat-title">Monitoring</div>
                            <p class="px-cat-desc">Home healthcare instruments for clear daily tracking.</p>
                        </div>
                    </a>
                    <a href="contact.php" class="px-cat-item">
                        <span class="px-cat-num">04</span>
                        <div>
                            <div class="px-cat-title">Prescriptions</div>
                            <p class="px-cat-desc">Private document submission reviewed by our team.</p>
                        </div>
                    </a>
                </div>
            </div>
        </section>

        <!-- Featured Essentials -->
        <section class="px-section px-section--surface">
            <div class="px-container">
                <div class="px-section-head px-reveal">
                    <div>
                        <span class="px-eyebrow px-eyebrow--brass">Selected Shelf</span>
                        <h2 class="px-h2">Featured essentials</h2>
                    </div>
                    <a href="products.php" class="px-btn px-btn-primary px-btn-sm">Shop Apothecary</a>
                </div>

                <div class="px-product-grid">
                    <?php
                    $featured = [
                        ['name' => 'Paracetamol 500mg', 'desc' => 'Effective everyday relief for headaches and fever.', 'price' => '150.00', 'img' => 'Pharmacy-Isometric-Icons-2.png'],
                        ['name' => 'Vitamin C Tablets', 'desc' => 'Daily 1000mg immune support tablets.', 'price' => '200.00', 'img' => 'Pharmacy-Isometric-Icons-9.png'],
                        ['name' => 'Blood Pressure Monitor', 'desc' => 'Easy-to-read home monitoring instrument.', 'price' => '2,500.00', 'img' => 'Pharmacy-Isometric-Icons-5.png'],
                        ['name' => 'Insulin Syringe', 'desc' => 'Disposable syringes designed for fine accuracy.', 'price' => '50.00', 'img' => 'Pharmacy-Isometric-Icons-4.png'],
                    ];
                    foreach ($featured as $idx => $item):
                    ?>
                        <article class="px-product-card px-reveal px-reveal-delay-<?php echo ($idx % 3) + 1; ?>">
                            <div class="px-product-media">
                                <span class="px-stock-dot">Available</span>
                                <img src="./Images/product-icons/<?php echo htmlspecialchars($item['img'], ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($item['name'], ENT_QUOTES, 'UTF-8'); ?>" loading="lazy">
                            </div>
                            <div class="px-product-body">
                                <h3 class="px-product-name"><?php echo htmlspecialchars($item['name'], ENT_QUOTES, 'UTF-8'); ?></h3>
                                <p class="px-product-desc"><?php echo htmlspecialchars($item['desc'], ENT_QUOTES, 'UTF-8'); ?></p>
                                <div class="px-product-footer">
                                    <span class="px-product-price">Rs. <?php echo htmlspecialchars($item['price'], ENT_QUOTES, 'UTF-8'); ?></span>
                                    <a href="products.php" class="px-btn px-btn-outline px-btn-sm">View</a>
                                </div>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>

        <!-- Editorial Split: Private Prescription Service -->
        <section class="px-section px-section--sage">
            <div class="px-container px-split">
                <div class="px-split-media px-reveal">
                    <img src="./Images/contact-us-img.jpg" alt="Private prescription review" loading="lazy">
                </div>
                <div class="px-reveal px-reveal-delay-1">
                    <span class="px-eyebrow">Private Review</span>
                    <h2 class="px-h2 px-mt-1">Upload prescriptions with <em>complete</em> privacy.</h2>
                    <p class="px-lead px-mt-2">
                        Every uploaded prescription and payment slip is stored outside public directories and accessible only to you and our authorized pharmacy staff.
                    </p>
                    <div style="display:flex; flex-wrap:wrap; gap:12px; margin-top:28px;">
                        <a href="contact.php" class="px-btn px-btn-primary">Submit Prescription</a>
                        <a href="faq.php" class="px-btn px-btn-outline">Read How It Works</a>
                    </div>
                </div>
            </div>
        </section>

        <!-- Trust Pillars -->
        <section class="px-section">
            <div class="px-container">
                <div class="px-trust-grid px-reveal">
                    <div class="px-trust-item">
                        <svg class="px-trust-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></svg>
                        <h3>Protected Documents</h3>
                        <p>Prescriptions and bank receipts are served strictly through authorized, private download checks.</p>
                    </div>
                    <div class="px-trust-item">
                        <svg class="px-trust-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                        <h3>Prompt Processing</h3>
                        <p>Most orders and prescription inquiries are reviewed and prepared within 1 to 2 business days.</p>
                    </div>
                    <div class="px-trust-item">
                        <svg class="px-trust-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="16" rx="2"/><path d="m3 8 9 6 9-6"/></svg>
                        <h3>Order Updates</h3>
                        <p>Receive clear status notifications when your order is confirmed, reviewed, or dispatched.</p>
                    </div>
                    <div class="px-trust-item">
                        <svg class="px-trust-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                        <h3>Direct Support</h3>
                        <p>Message our team directly from your account for dosage questions, stock checks, or order edits.</p>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <?php include __DIR__ . '/footer.php'; ?>
</body>
</html>
