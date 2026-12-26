# SMTP Email Configuration Guide — PharmacyX

## Overview
PharmacyX includes a centralized mailer (`includes/email_config.php` + `includes/mailer.php`) that:
- Automatically uses **PHPMailer** if installed (`vendor/autoload.php` or `includes/PHPMailer/src/PHPMailer.php`).
- Falls back cleanly to a built-in authenticated PHP **STARTTLS/SSL SMTP** client (`stream_socket_client`) so email works on Hostinger even without Composer.
- Sends responsive **HTML emails with plain-text fallback**.
- Logs errors server-side via `error_log()` without ever exposing SMTP credentials or errors to visitors.

## Notifications Implemented
1. **Customer Registration** (`register.php` → `send_registration_email`)
2. **Password Reset** (`forgot_password.php` / `reset_password.php` → `send_password_reset_email`)
3. **Order Confirmation** (`paymentpage.php` → `send_order_confirmation_email`)
4. **Admin Order Notification** (`paymentpage.php` → `send_admin_order_notification`)
5. **Order Status Update** (`admin_DB.php` → `send_order_status_email`)
6. **Prescription / Contact Submission** (`contact.php` → `send_prescription_submission_email`, notifies customer + admin)

---

## Option A — Hostinger Email SMTP Settings
```php
'smtp_enabled' => true,
'smtp_host' => 'smtp.hostinger.com',
'smtp_port' => 465, // or 587 with 'tls'
'smtp_encryption' => 'ssl', // 'ssl' for 465, 'tls' for 587
'smtp_username' => 'noreply@yourdomain.com',
'smtp_password' => 'YOUR_HOSTINGER_EMAIL_PASSWORD',
'smtp_from_email' => 'noreply@yourdomain.com',
'smtp_from_name' => 'PharmacyX',
'admin_notify_email' => 'admin@yourdomain.com',
'site_url' => 'https://yourdomain.com',
```

## Option B — Gmail SMTP (App Password)
1. Enable **2-Step Verification** on the Google account.
2. Generate an **App Password** (16 characters, spaces removed).
3. Add to your **private** `pharmacyx_config/production.php` (outside `public_html` — NEVER commit to Git!):

```php
'smtp_enabled' => true,
'smtp_host' => 'smtp.gmail.com',
'smtp_port' => 587, // STARTTLS (or 465 with 'ssl')
'smtp_encryption' => 'tls',
'smtp_username' => 'your-sender@gmail.com',
'smtp_password' => 'YOUR_16_CHAR_APP_PASSWORD',
'smtp_from_email' => 'your-sender@gmail.com',
'smtp_from_name' => 'PharmacyX',
'admin_notify_email' => 'your-admin@gmail.com',
'site_url' => 'https://yourdomain.com',
```

> **Security Reminder:** Never hardcode an App Password in Git or share it in chat/screenshots. If an App Password was shared, revoke and regenerate it at https://myaccount.google.com/apppasswords.

---

## Testing SMTP Connection on Hostinger
From Hostinger SSH (or a temporary authenticated CLI script — never leave a public test script online):
```bash
php -r "require 'includes/mailer.php'; var_dump(test_smtp_connection());"
```
Expected output:
```
array(2) {
  ["ok"]=> bool(true)
  ["message"]=> string(44) "SMTP connection and authentication succeeded."
}
```

## Installing PHPMailer (Optional)
If you prefer PHPMailer explicitly via Composer:
```bash
composer require phpmailer/phpmailer
```
`includes/mailer.php` detects `vendor/autoload.php` automatically with no code changes required.

