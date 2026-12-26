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
                    flash_set('success', 'Message sent successfully!');
                    redirect('./contact.php');
                } else {
                    $stmt->close();
                    $error = 'Failed to send message. Please try again.';
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact Us</title>
    <link rel="stylesheet" href="./CSS/index.css">
    <link rel="stylesheet" href="./CSS/contact.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
    <link rel="icon" type="image/png" sizes="32x32" href="./Images/Pharmacy X Icon.png">
    <link rel="icon" type="image/png" sizes="16x16" href="./Images/Pharmacy X Icon.png">
</head>
<body>
    <?php include __DIR__ . '/header.php'; ?>

    <div class="contact_title">
        <h1>Contact Us</h1>
    </div>

    <?php if ($flash): ?>
        <p style="text-align:center; padding:8px; color: <?php echo $flash['type'] === 'success' ? '#0b7a3b' : '#b42318'; ?>;">
            <?php echo e($flash['message']); ?>
        </p>
    <?php endif; ?>
    <?php if ($error !== ''): ?>
        <p style="text-align:center; padding:8px; color: #b42318;"><?php echo e($error); ?></p>
    <?php endif; ?>

    <div class="contact_content">
        <div class="contact_img">
            <img src="./Images/contact-us-img.jpg" alt="Contact PharmacyX">
        </div>

        <div class="contact_form_container">
            <form action="contact.php" name="detailForm" method="POST" enctype="multipart/form-data">
                <?php echo csrf_field(); ?>
                <div class="contact-form">
                    <div class="account-edit">
                        <div class="input-container">
                            <label>Name</label>
                            <input type="text" name="F_name" class="F_name" required>
                        </div>
                        <div class="input-container">
                            <label>Email</label>
                            <input type="email" name="email" class="email" required>
                        </div>
                    </div>
                    <div class="account-edit">
                        <div class="input-container">
                            <label>Phone Number</label>
                            <input type="text" name="contact" class="contact" required>
                        </div>
                        <div class="input-container">
                            <label>Attachment / Prescription (JPG, PNG, PDF — max 5 MB)</label>
                            <input type="file" name="cntactFile" accept=".jpg,.jpeg,.png,.pdf">
                        </div>
                    </div>
                    <div class="account-edit">
                        <div class="input-container">
                            <label>Message</label>
                            <textarea rows="5" name="msg" class="msg" required></textarea>
                        </div>
                    </div>
                    <div class="submit-button-container">
                        <button type="submit" name="submitBtn" class="submit-button">Submit</button>
                    </div>
                </div>
            </form>
        </div>

        <div class="contact-details">
            <h3><b>PharmacyX (Pvt) Limited</b></h3><br>
            <p>We’re here to help! Whether you have a question or need assistance,<br>
                feel free to get in touch with us through any of the methods below.</p><br><br>
            <p><b>Address :</b> 162/2, Havelock Road, Colombo 05</p><br>
            <p><b>Email :</b> <a href="mailto:pharmacyX@gmail.com">pharmacyX@gmail.com</a></p><br>
            <p><b>Phone :</b> +94 70 153 6490</p><br>
            <div class="contact-icon">
                <a href="https://www.facebook.com/public/PharmacyX/"><img src="./Images/facebook-icon.png" class="facebook" alt="Facebook"></a>
                <a href="https://web.whatsapp.com/PharmacyX/"><img src="./Images/whatsapp-icon.jpg" class="whatsapp" alt="Whatsapp"></a>
                <a href="https://lk.linkedin.com/in/PharmacyX"><img src="./Images/linkedin-logo.png" class="linkedin" alt="Linkedin"></a>
            </div>
        </div>
    </div>

    <script src="./JS/contact.js"></script>
    <?php include __DIR__ . '/footer.php'; ?>
</body>
</html>
