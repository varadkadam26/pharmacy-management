# Hostinger Deployment Guide — PharmacyX

This guide walks through deploying the PharmacyX / Online Pharmacy Portal on **Hostinger PHP Hosting** using **phpMyAdmin**, **MySQL/MariaDB**, and **Apache/LiteSpeed**.

---

## 1. Recommended Hostinger Settings

- **PHP Version:** PHP **8.2** (also compatible with PHP **8.1** and **8.3**).
  - Change in hPanel → **Advanced** → **PHP Configuration**.
- **Required PHP Extensions** (enable in hPanel → **PHP Configuration** → **PHP Extensions**):
  - `mysqli`
  - `fileinfo`
  - `mbstring`
  - `session` (built-in)
  - `openssl` (built-in)
- **Recommended PHP Options:**
  - `display_errors`: `Off`
  - `log_errors`: `On`
  - `upload_max_filesize`: `8M` (app enforces 2–5 MB per upload category)
  - `post_max_size`: `10M`
  - `max_execution_time`: `60`

---

## 2. Create Database & Import SQL

1. Log in to **Hostinger hPanel** → **Databases** → **MySQL Databases**.
2. Create a new MySQL database, username, and strong password. Record:
   - **Database Name:** e.g. `u123456789_pharmacyx`
   - **Database User:** e.g. `u123456789_admin`
   - **Database Password:** (your generated password)
   - **Database Host:** usually `localhost` (verify in hPanel)
3. Click **Enter phpMyAdmin** next to the newly created database.
4. Confirm the new database is selected in the left sidebar.
5. Open the **Import** tab.
6. Upload **`Database/hostinger_import.sql`** and click **Import**.
7. Verify 6 tables were created:
   - `User_info`
   - `Products`
   - `Orders`
   - `Payment`
   - `Messages`
   - `login_attempts`

---

## 3. Configure Database & Private Uploads (Recommended Outside `public_html`)

Using Hostinger **File Manager** (or SFTP):

1. Navigate to your account home directory **one level above `public_html`** (typically `/home/uXXXXXXXXX/` or `/home/uXXXXXXXXX/domains/yourdomain.com/`).
2. Create two directories:
   - `pharmacyx_config/` (permission `750`)
   - `pharmacyx_private_uploads/` (permission `750`)
3. Copy `production.example.php` into `pharmacyx_config/production.php` (permission `600` or `640`).
4. Edit `pharmacyx_config/production.php` with your **real** Hostinger credentials:

```php
<?php
return [
    'db_host' => 'localhost',
    'db_port' => 3306,
    'db_name' => 'u123456789_YOUR_DB_NAME',
    'db_user' => 'u123456789_YOUR_DB_USER',
    'db_pass' => 'YOUR_STRONG_PASSWORD',
    'private_upload_dir' => '/home/u123456789/pharmacyx_private_uploads',
    'app_env' => 'production',
    'error_log' => '',
];
```

> **Path Note:** `db_Config/config.php` automatically checks `dirname(__DIR__, 2) . '/pharmacyx_config/production.php'`.  
> On Hostinger, if `public_html` is at `/home/u123456789/domains/yourdomain.com/public_html`, then `dirname(__DIR__, 2)` is `/home/u123456789/domains/yourdomain.com`.  
> **Fallback:** If you cannot place files outside `public_html`, put `production.php` at `public_html/db_Config/production.php` (already blocked by both root `.htaccess` and `db_Config/.htaccess`).

---

## 4. Upload Application to `public_html`

Upload the contents of the clean **`deployment_package/`** directory (or zip it, upload to `public_html`, and extract inside `public_html`).

Ensure the hidden file **`.htaccess`** is uploaded! (In Hostinger File Manager, enable **Show Hidden Files**.)

### Do NOT Upload to `public_html`
- `.git/`
- `.DS_Store`
- `Preview/`
- `Database/` (only needed locally for phpMyAdmin import)
- `Images/PaymentSlips/*` (sample PDFs)
- `production.example.php`
- Development markdown docs (`*.md`)

### Recommended Permissions on Hostinger
- Directories: `755` (`750` for `storage/` and `pharmacyx_private_uploads/`)
- PHP/CSS/JS/Image files: `644`
- `production.php`: `600` (or `640` if required by LiteSpeed PHP user)

---

## 5. Post-Upload Hardening

1. **Enable SSL** in hPanel → **Security** → **SSL** (free Let's Encrypt).
2. Uncomment the HTTPS redirect lines in `public_html/.htaccess`.
3. Sign in with `admin01` and **immediately change the password** via **My Profile** (this also auto-upgrades the stored password from legacy plaintext to bcrypt).
4. Repeat for `manager01` / `manager02` or remove unused manager accounts.
5. Delete or deactivate demo customer accounts (`user01`, `user02`, `Nipun12`, `ThimiraT`).
6. Test uploading a payment slip and a contact attachment, and verify they save inside `pharmacyx_private_uploads/` (not publicly accessible via URL).
7. Confirm visiting `/db_Config/config.php`, `/storage/`, `/Images/PaymentSlips/`, and `/.htaccess` returns **403 Forbidden**.

