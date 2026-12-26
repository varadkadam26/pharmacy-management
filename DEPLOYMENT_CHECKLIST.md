# Deployment Checklist — PharmacyX (Hostinger)

Use this checklist before and after uploading to Hostinger.

## Pre-Deployment Checklist
- [x] Complete repository audit (`DEPLOYMENT_AUDIT.md`)
- [x] Hostinger-compatible SQL dump created (`Database/hostinger_import.sql`)
- [x] Zero dates (`0000-00-00`) normalized to `NULL` in `Products.expire_date`
- [x] `utf8mb4_unicode_ci` encoding set for MySQL 8 / MariaDB compatibility
- [x] Centralized DB config created (`db_Config/config.php`) with no hardcoded credentials
- [x] `production.example.php` created with Hostinger instructions
- [x] `db_Config/bootstrap.php` created with secure sessions, CSRF, `e()`, RBAC, rate limiting, `secure_upload()`
- [x] All SQL queries converted to `mysqli` prepared statements
- [x] All PHP pages escape dynamic output with `e()`
- [x] `password_hash()` / `password_verify()` + auto-upgrade path for legacy accounts implemented
- [x] Private download endpoint (`download.php`) implemented with role/ownership checks
- [x] Root and subdirectory `.htaccess` files created for Apache/LiteSpeed
- [x] Case-sensitive asset paths (`./Images/`, `./JS/`) and Windows backslashes fixed
- [x] Demo credentials removed from `README.md`
- [ ] **Manual:** Create MySQL database and user in Hostinger hPanel
- [ ] **Manual:** Import `Database/hostinger_import.sql` via phpMyAdmin
- [ ] **Manual:** Create `production.php` with real Hostinger credentials (outside `public_html`)
- [ ] **Manual:** Create `pharmacyx_private_uploads/` directory (outside `public_html`)

## Post-Deployment Verification (Run on Live Hostinger Server)

> **Note:** `php` CLI was not installed in the build workspace, so runtime PHP/MySQL tests below MUST be executed after uploading to Hostinger (or on a local PHP 8.2 + MySQL environment).

1. [ ] Homepage (`index.php`) loads with slider, images, CSS, and zero 404s in browser DevTools
2. [ ] Database connection succeeds (no HTTP 500 error)
3. [ ] Customer registration (`register.php`) validates fields and hashes password in `User_info`
4. [ ] Customer login (`signin.php`) works and regenerates session ID
5. [ ] Invalid login fails gracefully and triggers rate limit after 5 attempts
6. [ ] Admin login redirects to `admin_DB.php`
7. [ ] Manager login redirects to `manager_DB.php`
8. [ ] Product listing (`products.php`) renders all seeded products and images
9. [ ] Admin product add / edit / delete (`addDelete_Product.php`) works with valid image upload
10. [ ] Executable file upload (e.g., `.php` renamed to `.jpg` or `.php`) is rejected
11. [ ] Order creation (`order_product.php` → `paymentpage.php`) calculates `Order_total` correctly
12. [ ] Order edit (`Update_order.php`) updates quantity and recalculates `Order_total`
13. [ ] Payment slip upload saves to private folder and is NOT accessible by direct URL
14. [ ] Contact form attachment upload saves to private folder and downloads via `download.php`
15. [ ] Admin marks order as Shipped and replies to inbox message
16. [ ] Unauthorized customer access to `admin_DB.php`, `manager_DB.php`, `addDelete_Product.php` redirects away
17. [ ] Unauthorized direct access to `/db_Config/`, `/storage/`, `/Images/PaymentSlips/`, `/Images/PrescriptionMessage/`, `/Images/PrescriptionOrders/` returns 403
18. [ ] Logout (`logout.php`) clears session and cookie; Back button does not expose dashboard
19. [ ] Mobile responsiveness checked on Chrome DevTools
20. [ ] Hostinger PHP error log checked — zero PHP warnings, notices, or fatal errors
21. [ ] All seeded demo passwords rotated and test accounts removed/deactivated
22. [ ] SSL enabled and HTTPS redirect uncommented in `.htaccess`

