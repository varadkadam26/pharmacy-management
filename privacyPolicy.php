<?php
require_once __DIR__ . '/db_Config/bootstrap.php';
$pxPageTitle = 'Privacy Policy';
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
                <h1>Privacy Policy</h1>
                <p>How PharmacyX collects, protects, and handles your personal and prescription information.</p>
            </div>
        </section>

        <section class="px-section">
            <div class="px-container">
                <article class="px-prose px-reveal">
                    <p><strong>PharmacyX</strong> is committed to protecting the privacy of our customers and users. This policy explains what information we collect, why we collect it, and how we safeguard it.</p>

                    <h3>1. Information We Collect</h3>
                    <p>We collect account details (name, username, email, phone number), order delivery addresses, payment confirmation slips, and prescription documents you choose to upload for review.</p>

                    <h3>2. How We Use Your Information</h3>
                    <p>Information is used solely to process your orders, verify bank transfer slips, review submitted prescriptions, provide customer support, and send essential order or account notifications.</p>

                    <h3>3. Document Privacy &amp; Storage</h3>
                    <p>Sensitive documents including prescriptions and payment receipts are stored in protected private directories, blocked from direct public access, and served exclusively through authenticated authorization checks.</p>

                    <h3>4. Data Security</h3>
                    <p>Passwords are stored using modern cryptographic hashing, database queries use parameterized prepared statements, and sessions are configured with secure HTTP-only cookies.</p>

                    <h3>5. Your Rights</h3>
                    <p>You may update your profile details, change your password, or request account deletion directly from your <strong>My Profile</strong> page at any time.</p>

                    <h3>6. Contact</h3>
                    <p>Questions about this Privacy Policy can be directed to <a href="mailto:pharmacyX@gmail.com" class="px-auth-link">pharmacyX@gmail.com</a> or via our <a href="contact.php" class="px-auth-link">Contact page</a>.</p>
                </article>
            </div>
        </section>
    </main>

    <?php include __DIR__ . '/footer.php'; ?>
</body>
</html>
