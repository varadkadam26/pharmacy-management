# Deployment Audit Report — Online Pharmacy Portal (PharmacyX)

**Date:** 2026-12-26  
**Target Environment:** Hostinger PHP Hosting (PHP 8.x, MySQL / MariaDB, Apache / LiteSpeed, phpMyAdmin)  
**Source Repository:** `https://github.com/varadkadam26/pharmacy-management` (working copy: `/home/prem/Prem Projects/pharmacy management`)

---

## 1. Repository Inventory

### PHP Files (19 total)
| File | Role / Purpose | DB Tables Used | Auth Required |
|------|----------------|----------------|---------------|
| `db_Config/config.php` | Database connection | — | — |
| `header.php` | Shared header / nav partial | — | Conditional |
| `footer.php` | Shared footer partial | — | No |
| `index.php` | Homepage with featured products & slider | None (static) | No |
| `aboutUs.php` | About Us page | None | No |
| `faq.php` | FAQ page | None | No |
| `privacyPolicy.php` | Privacy Policy page | None | No |
| `t&c.php` | Terms & Conditions page | None | No |
| `signin.php` | Login for Admin, Manager, Customer | `User_info` | No |
| `register.php` | Customer registration | `User_info` | No |
| `logout.php` | Session logout | — | No |
| `products.php` | Product catalog listing | `Products` | Yes (any logged-in user) |
| `order_product.php` | Step 1 order form | None | **Missing check** |
| `Update_order.php` | Edit most recent order | `Orders` | **Missing check** |
| `paymentpage.php` | Step 2/3 order insert, payment slip upload, order delete | `Products`, `Orders`, `Payment` | **Missing check** |
| `my_orders.php` | Customer order history | `Orders`, `Products` | Yes |
| `my_account.php` | Profile edit, password change, profile pic upload, inbox, account delete | `User_info`, `Messages` | Yes |
| `contact.php` | Contact/prescription message form with attachment | `Messages` | Yes |
| `admin_DB.php` | Admin dashboard: user status/delete, order status, inbox replies | `User_info`, `Orders`, `Payment`, `Messages` | Yes (Admin) |
| `addDelete_Product.php` | Admin product CRUD + image upload | `Products` | Yes (Admin) |
| `manager_DB.php` | Manager dashboard: order overview, revenue sum, Admin CRUD | `Orders`, `User_info` | **Broken redirect/exit** |

### Assets
- **CSS (`CSS/`):** 16 stylesheets (`aboutUs.css`, `addDelete_Product.css`, `admin_DB.css`, `contact.css`, `faq.css`, `index.css`, `manager_DB.css`, `my_account.css`, `my_orders.css`, `order_product.css`, `partials.css`, `privacyPolicy.css`, `products.css`, `register.css`, `signin.css`, `t&c.css`)
- **JS (`JS/`):** 11 scripts (`aboutUs.js`, `addDelete_Product.js`, `admin_DB.js`, `contact.js`, `faq.js`, `index.js`, `manager_DB.js`, `my_account.js`, `partials.js`, `products.js`, `signin.js`)
- **Images (`Images/`):** Static UI assets, `product-icons/`, `Profile_Pics/`, `PaymentSlips/`, `PrescriptionMessage/`, `PrescriptionOrders/`
- **Database (`Database/`):** `PharmacyX_DB.sql` (authoritative phpMyAdmin dump), `db.txt` (older draft schema, inconsistent with code)
- **External Libraries (CDN only):** Google Fonts (`Roboto`), Font Awesome `5.15.1` CDN in `header.php`
- **Composer / Node dependencies:** None

### Required PHP Extensions
- `mysqli` (database connectivity)
- `fileinfo` (MIME validation for uploads via `finfo`)
- `session` (authentication sessions)
- `openssl` or random bytes (CSPRNG `random_bytes()` for CSRF tokens & filenames; built-in PHP 7+/8+)
- `mbstring` (safe UTF-8 string handling)

---

## 2. Critical Security Findings

1. **Plaintext Passwords:** `User_info.password` stores plaintext passwords across all seeded users and `register.php` / `my_account.php` / `manager_DB.php` / `signin.php`.
2. **SQL Injection (Everywhere):** Every single SQL query interpolates `$_POST`, `$_SESSION`, or other variables directly into SQL strings with no prepared statements.
3. **Stored & Reflected XSS:** Almost all database output and session values (`$_SESSION['firstname']`, `product_name`, `message_text`, `response_text`, `$inputValue`, `$errors`, etc.) are echoed directly without `htmlspecialchars()`.
4. **Missing Authorization / Redirect Bugs:**
   - `manager_DB.php` does NOT redirect unauthenticated users; line 15 has a typo `$_SESSION['user-type']` instead of `$_SESSION['user_type']`; missing `exit;` after all `header('Location: ...')` redirects (code continues executing and modifying DB!).
   - `order_product.php`, `Update_order.php`, `paymentpage.php` do not verify `$_SESSION['username']`.
   - `admin_DB.php`, `addDelete_Product.php`, `products.php`, `my_orders.php`, `my_account.php`, `contact.php` lack `exit;` after `header('location: ...')`.
5. **No CSRF Protection:** Zero CSRF tokens on any state-changing POST forms (login, register, order, payment, delete account, admin actions, manager actions, product CRUD).
6. **Unrestricted File Uploads:**
   - `paymentpage.php`, `contact.php`, `my_account.php`, `addDelete_Product.php` accept original filenames directly, no MIME verification, no extension allowlist enforcement on the server, no size limits, no randomized filenames, no error handling.
   - An attacker could upload `.php` webshells into `Images/PaymentSlips/`, `Images/PrescriptionMessage/`, `Images/Profile_Pics/`, or `Images/product-icons/`.
7. **Publicly Exposed Sensitive Uploads:**
   - `Images/PaymentSlips/`, `Images/PrescriptionMessage/`, and `Images/PrescriptionOrders/` are directly web-accessible by predictable filenames.
   - Sample PDFs (`IC-Payment-Receipt-11290_PDF.pdf`, `pidurutalagala-visit-permission-model-letter.pdf`) exist in `Images/PaymentSlips/`.
8. **Hardcoded Local Credentials & Credential Exposure:**
   - `db_Config/config.php` hardcodes `localhost` / `root` / `""` and leaks `mysqli_connect_error()` via `die()`.
   - `README.md` publicly lists Admin, Manager, and Customer demo passwords.
9. **No Session Hardening / No Rate Limiting:**
   - No `HttpOnly`, `SameSite`, or `Secure` cookie flags.
   - No `session_regenerate_id(true)` on login.
   - No brute-force login rate limiting.
10. **Inconsistent Table Name Casing (Linux Fatal Error):**
    - SQL dump defines PascalCase tables: `User_info`, `Orders`, `Payment`, `Products`, `Messages`.
    - Code inconsistently queries lowercase `user_info`, `orders`, `products`, `messages`. On Linux (Hostinger MySQL default `lower_case_table_names=0`), those queries FAIL with `Table doesn't exist`!

---

## 3. Functional Bugs & Broken Paths

1. **Case-Sensitive Asset Paths (Linux 404s):**
   - `header.php`: `href="./js/partials.js"` -> should be `./JS/partials.js`; `src="images/Pharmacy X.png"` -> should be `./Images/Pharmacy X.png`.
   - `footer.php`: `src="./js/partials.js"` -> should be `./JS/partials.js`.
   - `index.php`: `src="images/slide01.jpg"` (and 02, 03) -> `./Images/slide01.jpg`; Windows backslashes `./Images\product-icons\...` -> forward slashes `./Images/product-icons/...`; `./js/index.js` -> `./JS/index.js`.
   - `contact.php`: `./js/contact.js` -> `./JS/contact.js`.
   - `faq.php`: `./js/faq.js` -> `./JS/faq.js`.
   - `manager_DB.php`: `./js/manager_DB.js` -> `./JS/manager_DB.js`.
   - `my_account.php`: `./js/my_account.js` -> `./JS/my_account.js`.
   - `privacyPolicy.php`: `./js/index.js` -> `./JS/index.js`; dead duplicate `<link rel="stylesheet" href="./CSS/privacy-policy.css">`.
   - `addDelete_Product.php`: dead `<link rel="stylesheet" href="../CSS/addDelete_Product.css">`.
2. **Database Schema & Import Issues (`Database/PharmacyX_DB.sql`):**
   - `Products.expire_date` contains invalid zero dates `'0000-00-00'` (breaks MySQL 8 / strict `NO_ZERO_DATE`).
   - `Payment` references `order_id`, `Orders` references `user_name` and `product_id`, `Messages` references `user_name`, all created before constraints via `ALTER TABLE` — acceptable when ordered cleanly, better with explicit `CREATE TABLE` order + `utf8mb4_unicode_ci`.
   - `Orders` foreign key lacks `ON DELETE` handling; deleting a user in `admin_DB.php` or `my_account.php` fails if the user has orders (FK constraint error).
   - `Products` delete fails if referenced by `Orders`.
   - Missing `login_attempts` table for rate limiting.
3. **Output Before `header()` Redirects:**
   - Multiple files (`register.php`, `paymentpage.php`, `contact.php`, `addDelete_Product.php`) `echo "<script>alert(...)</script>";` immediately before calling `header('Location: ...')`, which causes `headers already sent` warnings and breaks redirects in PHP.
4. **Logic Bugs:**
   - `my_account.php`: `if($_POST['newPwd'] == $_POST['cnfmPwd']) $newpassword = $_POST['newPwd']; { ... }` — missing opening brace means password gets updated to empty string even when new/confirm passwords don't match!
   - `my_account.php`: `confirmDelete()` JS does not actually `return confirm(...)`, so clicking Delete always submits.
   - `manager_DB.php`: Error echo references undefined `$sql` and uses `>` instead of `.` (`"Error: " . $sql . "<br>" > $Connection->error`).
   - `Update_order.php`: Duplicate `value=` attribute on quantity input (`value="1" value="..."`); `explode(" ", $fullname)` breaks when receiver name has only one word (undefined array key 1).
   - `paymentpage.php`: `Updateandorder` does not update `Order_total` in the database; `Submit_payment` adds spaces around `$bank` (`' $bank '`); `total_price` is undefined when page is loaded without `placeorder` / `Updateandorder` POST.
   - `header.php` & `footer.php` emit full `<!DOCTYPE html><html><head><body>` wrappers inside pages that already have them (invalid nested HTML).
   - `contact.php` button has `onclick="alert('Message sent successfully')"` firing before form submission.
   - `my_account.php` Save Changes button has `onclick="alert('Successfully changed')"` firing before form submission.
   - `register.php` creates duplicate alerts / doesn't validate email format or password length server-side.
   - `my_orders.php` / `order_product.php`: `order_product.php` expects `$_POST['prdct_id']` without checking login or validating product exists.
   - `JS/partials.js`: `window.onclick` closes dropdown when clicking the `<h3>` child or caret icon inside `.user_profile` or `img`.
   - `addDelete_Product.php` line 32: default `$img_url = "test.jpg"` does not exist in `Images/product-icons/`.
5. **Sensitive Files & Dev Clutter:**
   - `.DS_Store` files across root and subdirectories.
   - `Preview/` screenshots (only used by `README.md`).
   - `Database/db.txt` (outdated schema draft).
   - `Images/PaymentSlips/IC-Payment-Receipt-11290_PDF.pdf` and `pidurutalagala-visit-permission-model-letter.pdf` (sample PDF documents in public web root).

