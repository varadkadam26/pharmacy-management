<?php
require_once __DIR__ . '/db_Config/bootstrap.php';
require_login('./signin.php');
require_once __DIR__ . '/db_Config/config.php';
require_once __DIR__ . '/includes/mailer.php';

$error = '';
$flash = flash_get();

if (isset($_POST['submitBtn'])) {
    if (!verify_csrf()) {
        $error = 'Invalid security token. Please refresh and try again.';
    } else {
        $user_name = (string)$_SESSION['username'];
        $name = trim((string)($_POST['F_name'] ?? ''));
        $email = trim((string)($_POST['email'] ?? ''));
        $contact_no = trim((string)($_POST['contact'] ?? ''));
        $message_text = trim((string)($_POST['msg'] ?? ''));
        $upload_name = null;

        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $contact_no === '' || $message_text === '') {
            $error = 'Please fill in all required fields with a valid email address.';
        } else {
            if (isset($_FILES['cntactFile']) && $_FILES['cntactFile']['error'] !== UPLOAD_ERR_NO_FILE) {
                $upload = secure_upload(
                    $_FILES['cntactFile'],
                    private_upload_dir('messages'),
                    ['jpg', 'jpeg', 'png', 'pdf'],
                    ['image/jpeg', 'image/png', 'application/pdf'],
                    5242880
                );
                if (!$upload['ok']) {
                    $error = $upload['error'] ?? 'File upload failed.';
                } else {
                    $upload_name = $upload['filename'];
                }
            }

            if ($error === '') {
                $stmt = $Connection->prepare(
                    'INSERT INTO Messages (user_name, name, message_text, contact_no, email, Uploads_url)
                     VALUES (?, ?, ?, ?, ?, ?)'
                );
                $stmt->bind_param('ssssss', $user_name, $name, $message_text, $contact_no, $email, $upload_name);
                if ($stmt->execute()) {
                    $msgId = (int)$stmt->insert_id;
                    $stmt->close();
                    send_prescription_submission_email($email, $name, $msgId, $upload_name !== null);
                    flash_set('success', 'Message received (Ref #' . $msgId . '). Our team will reply in your Inbox shortly.');
                    redirect('./contact.php');
                } else {
                    $stmt->close();
                    $error = 'Failed to send message. Please try again.';
                }
            }
        }
    }
}
$pxPageTitle = 'Prescriptions & Contact';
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
                <span class="px-eyebrow">Direct Support</span>
                <h1>Prescriptions &amp; inquiries</h1>
                <p>Send a message or securely attach a prescription. All uploads are kept strictly private.</p>
            </div>
        </section>

        <section class="px-section px-section--tight">
            <div class="px-container">
                <?php if ($flash): ?>
                    <div class="px-alert <?php echo $flash['type'] === 'success' ? 'px-alert--success' : 'px-alert--error'; ?>"><?php echo e($flash['message']); ?></div>
                <?php endif; ?>
                <?php if ($error !== ''): ?>
                    <div class="px-alert px-alert--error"><?php echo e($error); ?></div>
                <?php endif; ?>

                <div class="px-split" style="grid-template-columns: 1.25fr 0.75fr; align-items:start; gap:36px;">
                    <div class="px-card px-reveal">
                        <form action="contact.php" name="detailForm" method="POST" enctype="multipart/form-data">
                            <?php echo csrf_field(); ?>
                            <div class="px-form-grid">
                                <div class="px-field">
                                    <label>Full Name</label>
                                    <input type="text" class="px-input" name="F_name" placeholder="Your name" required>
                                </div>
                                <div class="px-field">
                                    <label>Email Address</label>
                                    <input type="email" class="px-input" name="email" placeholder="you@example.com" required>
                                </div>
                            </div>

                            <div class="px-field">
                                <label>Phone Number</label>
                                <input type="text" class="px-input" name="contact" placeholder="+94 7X XXX XXXX" required>
                            </div>

                            <div class="px-field">
                                <label>Prescription / Attachment (Optional)</label>
                                <div class="px-dropzone">
                                    <input type="file" name="cntactFile" accept=".jpg,.jpeg,.png,.pdf">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                                    <div class="px-dropzone-title">Drag &amp; drop prescription, or click to select</div>
                                    <div class="px-dropzone-hint">JPG, PNG, or PDF &middot; Maximum 5 MB &middot; Stored privately</div>
                                    <div class="px-dropzone-file"></div>
                                </div>
                            </div>

                            <div class="px-field">
                                <label>Message</label>
                                <textarea class="px-textarea" name="msg" placeholder="Tell us how we can help..." required></textarea>
                            </div>

                            <button type="submit" name="submitBtn" class="px-btn px-btn-primary px-btn-block">Send Securely</button>
                        </form>
                    </div>

                    <aside class="px-reveal px-reveal-delay-1" style="display:flex; flex-direction:column; gap:20px;">
                        <div class="px-split-media" style="aspect-ratio:16/10;">
                            <img src="./Images/contact-us-img.jpg" alt="PharmacyX Support" loading="lazy">
                        </div>
                        <div class="px-card" style="background:var(--px-ivory-deep);">
                            <span class="px-eyebrow">PharmacyX Pvt. Ltd.</span>
                            <div class="px-mt-2" style="display:flex; flex-direction:column; gap:10px; font-size:14px;">
                                <p><strong>Address</strong><br><span class="px-text-muted">162/2, Havelock Road, Colombo 05</span></p>
                                <p><strong>Email</strong><br><a href="mailto:pharmacyX@gmail.com" class="px-auth-link">pharmacyX@gmail.com</a></p>
                                <p><strong>Phone</strong><br><span class="px-text-muted">+94 70 153 6490</span></p>
                            </div>
                        </div>
                    </aside>
                </div>
            </div>
        </section>
    </main>

    <?php include __DIR__ . '/footer.php'; ?>
</body>
</html>
