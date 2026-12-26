<?php
/**
 * PharmacyX Production Configuration Example
 *
 * SETUP INSTRUCTIONS (Hostinger):
 *   1. Copy this file to ONE of these locations:
 *      - RECOMMENDED (outside public_html):
 *          /home/uXXXXXXXXX/pharmacyx_config/production.php
 *      - FALLBACK (inside public_html, blocked by .htaccess):
 *          /home/uXXXXXXXXX/domains/yourdomain.com/public_html/db_Config/production.php
 *   2. Fill in the REAL credentials from Hostinger hPanel -> Databases -> MySQL Databases.
 *   3. NEVER commit the populated production.php to Git or expose it publicly.
 *   4. Set file permissions to 600 (or 640 if required by Hostinger PHP worker).
 */

return [
    // Hostinger MySQL hostname (usually 'localhost' on Hostinger shared hosting,
    // or the exact MySQL host shown in hPanel -> Databases)
    'db_host' => 'localhost',

    // Hostinger database port (default 3306)
    'db_port' => 3306,

    // Full Hostinger database name (e.g., 'u123456789_pharmacyx')
    'db_name' => 'YOUR_HOSTINGER_DB_NAME',

    // Full Hostinger MySQL username (e.g., 'u123456789_admin')
    'db_user' => 'YOUR_HOSTINGER_DB_USER',

    // Strong MySQL password set in Hostinger hPanel
    'db_pass' => 'YOUR_HOSTINGER_DB_PASSWORD',

    // Private directory for sensitive uploads (prescriptions, payment slips, contact attachments).
    // RECOMMENDED: Set to a directory OUTSIDE public_html, e.g.:
    //   '/home/u123456789/pharmacyx_private_uploads'
    // Leave empty ('') to default to '<app_root>/storage/private_uploads' (protected by .htaccess).
    'private_upload_dir' => '',

    // Set to 'production' in live environments (hides all PHP errors from visitors)
    'app_env' => 'production',

    // Optional path to PHP error log file. Leave empty to use server default.
    'error_log' => '',

    // ------------------------------------------------------------------------
    // SMTP Email Configuration (Hostinger Email OR Gmail App Password)
    // ------------------------------------------------------------------------
    'smtp_enabled' => false,
    'smtp_host' => 'smtp.hostinger.com', // or 'smtp.gmail.com'
    'smtp_port' => 465,                  // 465 (ssl) or 587 (tls)
    'smtp_encryption' => 'ssl',          // 'ssl' or 'tls'
    'smtp_username' => 'YOUR_SMTP_EMAIL',
    'smtp_password' => 'YOUR_SMTP_PASSWORD_OR_APP_PASSWORD',
    'smtp_from_email' => 'YOUR_SMTP_EMAIL',
    'smtp_from_name' => 'PharmacyX',
    'admin_notify_email' => 'YOUR_ADMIN_EMAIL',
    'site_url' => 'https://YOUR_DOMAIN.COM',
];

