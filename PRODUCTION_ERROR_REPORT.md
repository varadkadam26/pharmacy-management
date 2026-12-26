# Production Error Report — PharmacyX on Hostinger

**Target URL:** `https://agreeable-palegreen-falcon-06.hostingersite.com/`  
**Reported Error:** `signin.php` returned `"Service temporarily unavailable. Please try again later."` (HTTP 500)  
**Date:** 2026-12-26

---

## 1. Exact Root Cause

The message `"Service temporarily unavailable. Please try again later."` is generated exclusively in `db_Config/config.php` in two places:
1. When database config values (`db_host`, `db_name`, `db_user`) are empty because `production.php` was not found in the searched paths.
2. When `new mysqli(...)` throws a connection exception.

### Finding #1 (Primary Root Cause — Config File Path Mismatch)
`production.php` was placed in the **project root** (`public_html/production.php`), whereas:
- `db_Config/config.php` only searched:
  1. `dirname(__DIR__, 2) . '/pharmacyx_config/production.php'` (outside `public_html`)
  2. `__DIR__ . '/production.php'` (`db_Config/production.php`)
- `includes/email_config.php` had the exact same gap.

As a result, `production.php` was **not loaded**, `db_host`/`db_name`/`db_user` remained empty strings, and `db_Config/config.php` exited with HTTP 500 `"Service temporarily unavailable. Please try again later."` on `signin.php` (and every other DB-backed page).

### Finding #2 (Secondary Issue — PHP 8 Undefined Array Key Warnings)
`production.php` contains both DB keys (`db_*`) and SMTP keys (`smtp_*`). In `db_Config/config.php`, the loop previously evaluated `$config[$key] === ''` for every key in `production.php` without checking `array_key_exists($key, $config)`, which causes PHP 8 warnings for `smtp_*` keys.

### Finding #3 (Resilience — External Upload Directory Fallback)
If `private_upload_dir` (`/home/u761076349/pharmacyx_private_uploads`) does not exist yet or is blocked by Hostinger permissions/`open_basedir`, `private_upload_dir()` now safely falls back to `<app_root>/storage/private_uploads/` (protected by `.htaccess`).

---

## 2. Files Modified
- [db_Config/config.php](file:///home/prem/Prem%20Projects/pharmacy%20management/db_Config/config.php)
  - Added `dirname(__DIR__) . '/production.php'` (`public_html/production.php`) as a supported config path (in addition to `../../pharmacyx_config/production.php` and `db_Config/production.php`).
  - Added `array_key_exists($key, $config)` guard to eliminate PHP 8 undefined key warnings for `smtp_*` keys.
  - Added structured, credential-safe `pharmacyx_log()` logging timestamp, level, file, line, and redacted message to `error_log()` and `storage/logs/app.log` (never logs `db_pass` or `smtp_password`).
- [includes/email_config.php](file:///home/prem/Prem%20Projects/pharmacy%20management/includes/email_config.php)
  - Added `dirname(__DIR__) . '/production.php'` as a supported config path.
- [db_Config/bootstrap.php](file:///home/prem/Prem%20Projects/pharmacy%20management/db_Config/bootstrap.php)
  - Added safe fallback inside `private_upload_dir()` to `storage/private_uploads/<subdir>` if the external directory cannot be created/written.

---

## 3. SMTP Isolation Verification
- `index.php` does **not** load `includes/mailer.php` or `db_Config/config.php`.
- `signin.php` does **not** load `includes/mailer.php` — SMTP failure cannot block the sign-in page, customer login, or admin login.
- `send_email()` in `includes/mailer.php` catches all SMTP/PHPMailer exceptions, logs server-side via `error_log()`, and returns `false` without crashing the calling page.

---

## 4. Security Notes on Root `production.php`
- Root `.htaccess` already blocks direct HTTP requests to `production.php`:
  ```apache
  <FilesMatch "^(production\.php|production\.example\.php|LICENSE)$">
      Require all denied
  </FilesMatch>
  ```
- **Best practice:** When convenient, move `production.php` to `/home/u761076349/pharmacyx_config/production.php` (outside `public_html`), or `public_html/db_Config/production.php`. All three locations now work seamlessly.

---

## 5. Testing Status (Honest Summary)
- **Verified locally:** Exact error trace, config key presence (with passwords redacted), PHP 8 compatibility of the loader fix, SMTP isolation, and `.htaccess` protection of `production.php`.
- **Must be verified live on Hostinger after uploading updated files:**
  1. Upload updated `db_Config/config.php`, `db_Config/bootstrap.php`, and `includes/email_config.php` to `public_html/` on Hostinger (no need to re-edit `production.php`).
  2. Open `https://agreeable-palegreen-falcon-06.hostingersite.com/signin.php` — verify HTTP 200 and login form renders.
  3. Test login, `products.php`, `admin_DB.php`, `manager_DB.php`, `contact.php`, `register.php`.
  4. If any HTTP 500 still appears, check `storage/logs/app.log` in Hostinger File Manager (the exact redacted MySQL error code/reason will be written there).
  5. Test SMTP separately via Hostinger SSH:
     ```bash
     php -r "require 'includes/mailer.php'; var_dump(test_smtp_connection());"
     ```

