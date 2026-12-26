<?php
require_once __DIR__ . '/db_Config/bootstrap.php';
$pxPageTitle = 'Frequently Asked Questions';
$faqs = [
    ['What services does PharmacyX provide?', 'We offer over-the-counter medicines, wellness essentials, private prescription review, and home delivery coordination.'],
    ['How do I place an order?', 'Create an account or sign in, browse the Apothecary catalog, select your product and quantity, then upload your bank transfer slip to complete the order.'],
    ['How long does it take to process a prescription?', 'Most prescriptions and orders are reviewed and processed within 1–2 business days.'],
    ['Can I pay directly by card online?', 'Currently orders are settled via bank deposit or transfer, with your payment slip uploaded privately at checkout for verification.'],
    ['Is my personal and prescription information secure?', 'Yes. Prescriptions and payment receipts are stored in protected private directories and served only to authorized account holders and pharmacy staff.'],
    ['Can I view my order history?', 'Yes. Sign in and open My Orders from your account menu to view status updates and order totals.'],
    ['Can I edit or cancel an order?', 'Orders can be edited or removed before verification through the payment page or by contacting our support team.'],
    ['Can I return medication?', 'Due to health and safety regulations, prescription medications cannot be returned. Damaged or incorrect items may be reviewed by our team within 7 days.'],
];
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
                <span class="px-eyebrow">Support</span>
                <h1>Frequently asked questions</h1>
                <p>Clear answers on ordering, private prescription uploads, and deliveries. Still have a question? <a href="contact.php" class="px-auth-link">Contact our team</a>.</p>
            </div>
        </section>

        <section class="px-section">
            <div class="px-container" style="max-width:860px;">
                <div class="px-faq-list px-reveal">
                    <?php foreach ($faqs as $f): ?>
                        <div class="px-faq-item">
                            <button type="button" class="px-faq-trigger" aria-expanded="false">
                                <span><?php echo htmlspecialchars($f[0], ENT_QUOTES, 'UTF-8'); ?></span>
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                            </button>
                            <div class="px-faq-panel">
                                <div class="px-faq-panel-inner">
                                    <?php echo htmlspecialchars($f[1], ENT_QUOTES, 'UTF-8'); ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>
    </main>

    <?php include __DIR__ . '/footer.php'; ?>
</body>
</html>
