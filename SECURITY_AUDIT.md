# Security Audit & Remediation Summary — PharmacyX

**Target Environment:** Hostinger PHP Hosting (PHP 8.1/8.2/8.3, MySQL/MariaDB, Apache/LiteSpeed)  
**Date:** 2026-12-26

---

## Summary of Findings & Implemented Fixes

| # | Vulnerability / Risk | Severity | Remediation Implemented |
|---|----------------------|----------|-------------------------|
| 1 | Plaintext password storage & comparison | **Critical** | `password_hash(..., PASSWORD_DEFAULT)` for all new registrations, password changes, and admin creation. `verify_and_upgrade_password()` in `db_Config/bootstrap.php` seamlessly upgrades legacy plaintext demo passwords to bcrypt on first login using `hash_equals()`. |
| 2 | SQL Injection across all DB queries | **Critical** | Eliminated 100% of raw `mysqli_query()` string interpolation. All user-controlled inputs now use `mysqli` prepared statements (`prepare` / `bind_param`). |
| 3 | Stored & Reflected Cross-Site Scripting (XSS) | **High** | Added `e()` (`htmlspecialchars(..., ENT_QUOTES \| ENT_SUBSTITUTE, 'UTF-8')`) across every template rendering DB or session data. |
| 4 | Missing Authorization / Broken Redirects | **Critical** | Added `require_login()` / `require_role()` with immediate `exit()` across `admin_DB.php`, `manager_DB.php`, `addDelete_Product.php`, `products.php`, `order_product.php`, `Update_order.php`, `paymentpage.php`, `my_orders.php`, `my_account.php`, `contact.php`, `download.php`. Fixed `manager_DB.php` typo (`$_SESSION['user-type']` -> `user_type`) and missing unauthenticated redirect. |
| 5 | Missing CSRF Protection | **High** | Implemented CSPRNG-backed `csrf_token()`, `csrf_field()`, and `verify_csrf()` (`hash_equals`). Applied to every state-changing POST form. |
| 6 | Unrestricted File Uploads (RCE risk) | **Critical** | Built `secure_upload()` validating PHP upload error codes, size limits, extension allowlist, real content MIME type via `finfo`, `is_uploaded_file()`, and randomized `bin2hex(random_bytes(16))` filenames with `0640` permissions. |
| 7 | Publicly Accessible Sensitive Documents | **High** | New payment slips and contact/prescription attachments are stored in `PRIVATE_UPLOAD_DIR` (outside `public_html` when configured, or `storage/private_uploads/`). Direct HTTP access to `storage/` and legacy `Images/PaymentSlips/`, `Images/PrescriptionMessage/`, `Images/PrescriptionOrders/` is denied by `.htaccess`. Authorized downloads are served only through `download.php` with ownership/role verification and path-traversal protection (`realpath` check). |
| 8 | Hardcoded Credentials & Error Leakage | **High** | Removed `localhost` / `root` / `""` from `db_Config/config.php`. Added `production.example.php` and support for env vars + config outside `public_html`. Disabled `display_errors`; errors are logged server-side only. |
| 9 | Weak Session Handling | **Medium** | Enforced `session.use_only_cookies`, `session.use_strict_mode`, `HttpOnly`, `SameSite=Lax`, and `Secure` (on HTTPS). Added `session_regenerate_id(true)` on login and full cookie+session destruction in `destroy_session_securely()`. |
| 10 | Brute-Force Login Attacks | **Medium** | Added `login_attempts` table and rate limiting (5 failed attempts per 15 minutes per IP or username). |
| 11 | Public Demo Credentials in README | **Medium** | Removed plaintext Admin/Manager/Customer passwords from `README.md`. |
| 12 | Missing Security Headers & Directory Listing | **Medium** | Added `X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy`, `X-XSS-Protection`, `Options -Indexes`, and `.htaccess` protections for `.sql`, `.md`, `.log`, `.env`, config files, and script execution inside `Images/`. |
| 13 | Case-Sensitive Table & Asset Paths on Linux | **High** | Standardized all SQL table references to PascalCase (`User_info`, `Orders`, `Payment`, `Products`, `Messages`) and fixed all lowercase `./js/`, `images/`, and Windows backslash (`\`) paths. |

---

## Remaining Manual Security Actions (Owner)

1. **Rotate / Disable Demo Accounts:** After importing `Database/hostinger_import.sql`, immediately log in and change passwords for `admin01`, `manager01`, `manager02`, and delete or deactivate test customer accounts (`user01`, `user02`, `Nipun12`, `ThimiraT`).
2. **Remove Sample Documents:** Do NOT upload sample PDFs from `Images/PaymentSlips/` (`IC-Payment-Receipt-11290_PDF.pdf`, `pidurutalagala-visit-permission-model-letter.pdf`) or personal test images to production.
3. **Enable HTTPS Redirect:** Once Hostinger SSL is active on your domain, uncomment the HTTPS redirect block in `.htaccess`.
4. **Place Config & Private Uploads Outside `public_html`:** Store `production.php` and `pharmacyx_private_uploads/` in `/home/uXXXXXXXXX/` outside the web root.
5. **Confirm PHP Error Log Location:** Periodically review Hostinger's PHP error log in hPanel to monitor runtime issues without exposing them to visitors.

