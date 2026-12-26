<?php
require_once __DIR__ . '/db_Config/bootstrap.php';
$pxPageTitle = 'Terms & Conditions';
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
                <span class="px-eyebrow">Legal</span>
                <h1>Terms &amp; Conditions</h1>
                <p>Please read these terms carefully before placing orders or using PharmacyX services.</p>
            </div>
        </section>

        <section class="px-section">
            <div class="px-container">
                <article class="px-prose px-reveal">
                    <h3>1. Acceptance of Terms</h3>
                    <p>By creating an account or ordering from PharmacyX, you agree to be bound by these Terms and Conditions and our Privacy Policy.</p>

                    <h3>2. Account Responsibility</h3>
                    <p>You are responsible for providing accurate registration details and maintaining the confidentiality of your login credentials. PharmacyX reserves the right to deactivate accounts that violate these terms.</p>

                    <h3>3. Ordering &amp; Prescriptions</h3>
                    <p>Orders are subject to product availability. Uploaded prescriptions are reviewed by our authorized team before confirmation and pricing.</p>

                    <h3>4. Payments</h3>
                    <p>Displayed prices may change without prior notice. Orders paid via bank transfer require a valid payment slip uploaded through the payment step.</p>

                    <h3>5. Cancellations &amp; Returns</h3>
                    <p>Orders may be edited or canceled before dispatch. For health and safety reasons, prescription medications are non-returnable; damaged or incorrect deliveries may be reviewed within 7 days.</p>

                    <h3>6. Contact Information</h3>
                    <p>For questions regarding these terms, reach out via our <a href="contact.php" class="px-auth-link">Contact page</a>.</p>
                </article>
            </div>
        </section>
    </main>

    <?php include __DIR__ . '/footer.php'; ?>
</body>
</html>
