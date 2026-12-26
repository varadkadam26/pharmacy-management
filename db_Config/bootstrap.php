<?php
/**
 * PharmacyX Centralized Security & Session Bootstrap
 * Include at the very top of every page before any output.
 */

if (!defined('PHARMACYX_BOOTSTRAP_LOADED')) {
    define('PHARMACYX_BOOTSTRAP_LOADED', true);

    // Disable public error output; log server-side only
    ini_set('display_errors', '0');
    ini_set('display_startup_errors', '0');
    ini_set('log_errors', '1');

    // Secure session cookie parameters
    if (session_status() === PHP_SESSION_NONE) {
        $isHttps = (
            (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443)
            || (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower($_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https')
        );

        ini_set('session.use_only_cookies', '1');
        ini_set('session.use_strict_mode', '1');

        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'domain' => '',
            'secure' => $isHttps,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);

        session_start();
    }

    // Security response headers (sent only if headers not yet sent)
    if (!headers_sent()) {
        header('X-Frame-Options: SAMEORIGIN');
        header('X-Content-Type-Options: nosniff');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header('X-XSS-Protection: 1; mode=block');
    }

    // Ensure private upload directory constant exists even on non-DB pages
    if (!defined('PRIVATE_UPLOAD_DIR')) {
        define('PRIVATE_UPLOAD_DIR', dirname(__DIR__) . '/storage/private_uploads');
    }

    /**
     * Escape output safely for HTML context.
     */
    function e($value): string
    {
        return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    /**
     * Safe HTTP redirect and immediate script termination.
     */
    function redirect(string $url): void
    {
        header('Location: ' . $url);
        exit();
    }

    /**
     * Flash message helpers (stored in session across redirects).
     */
    function flash_set(string $type, string $message): void
    {
        $_SESSION['_flash'] = ['type' => $type, 'message' => $message];
    }

    function flash_get(): ?array
    {
        if (!isset($_SESSION['_flash']) || !is_array($_SESSION['_flash'])) {
            return null;
        }
        $flash = $_SESSION['_flash'];
        unset($_SESSION['_flash']);
        return $flash;
    }

    /**
     * CSRF Token helpers.
     */
    function csrf_token(): string
    {
        if (empty($_SESSION['_csrf_token'])) {
            $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['_csrf_token'];
    }

    function csrf_field(): string
    {
        return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
    }

    function verify_csrf(): bool
    {
        $submitted = $_POST['csrf_token'] ?? '';
        $stored = $_SESSION['_csrf_token'] ?? '';
        if (!is_string($submitted) || !is_string($stored) || $submitted === '' || $stored === '') {
            return false;
        }
        return hash_equals($stored, $submitted);
    }

    /**
     * Authentication & Role-Based Access Control helpers.
     */
    function require_login(string $redirectTo = './signin.php'): void
    {
        if (empty($_SESSION['username']) || empty($_SESSION['user_type'])) {
            redirect($redirectTo);
        }
    }

    /**
     * @param string|array $allowedRoles
     */
    function require_role($allowedRoles, string $fallback = './index.php'): void
    {
        require_login('./signin.php');
        $roles = is_array($allowedRoles) ? $allowedRoles : [$allowedRoles];
        if (!in_array($_SESSION['user_type'], $roles, true)) {
            redirect($fallback);
        }
    }

    /**
     * Verify password against stored hash.
     * Supports smooth migration from legacy plaintext passwords:
     * if stored value is not a recognized password_hash() string and matches
     * via hash_equals(), it is immediately re-hashed with PASSWORD_DEFAULT.
     */
    function verify_and_upgrade_password(mysqli $conn, string $username, string $plainPassword, string $storedHash): bool
    {
        $info = password_get_info($storedHash);

        if (!empty($info['algo'])) {
            if (!password_verify($plainPassword, $storedHash)) {
                return false;
            }
            if (password_needs_rehash($storedHash, PASSWORD_DEFAULT)) {
                $newHash = password_hash($plainPassword, PASSWORD_DEFAULT);
                $stmt = $conn->prepare('UPDATE User_info SET password = ? WHERE user_name = ?');
                $stmt->bind_param('ss', $newHash, $username);
                $stmt->execute();
                $stmt->close();
            }
            return true;
        }

        // Legacy plaintext migration path
        if (hash_equals($storedHash, $plainPassword)) {
            $newHash = password_hash($plainPassword, PASSWORD_DEFAULT);
            $stmt = $conn->prepare('UPDATE User_info SET password = ? WHERE user_name = ?');
            $stmt->bind_param('ss', $newHash, $username);
            $stmt->execute();
            $stmt->close();
            return true;
        }

        return false;
    }

    /**
     * Client IP extraction.
     */
    function client_ip(): string
    {
        return substr((string)($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'), 0, 45);
    }

    /**
     * Login rate limiting: max 5 failed attempts per 15 minutes per IP or username.
     */
    function is_rate_limited(mysqli $conn, string $ip, string $username, int $maxAttempts = 5, int $windowMinutes = 15): bool
    {
        try {
            $stmt = $conn->prepare(
                'SELECT COUNT(*) AS attempts FROM login_attempts
                 WHERE (ip_address = ? OR user_name = ?)
                 AND attempted_at >= (NOW() - INTERVAL ? MINUTE)'
            );
            $stmt->bind_param('ssi', $ip, $username, $windowMinutes);
            $stmt->execute();
            $row = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            return ((int)($row['attempts'] ?? 0)) >= $maxAttempts;
        } catch (Throwable $e) {
            error_log('[PharmacyX] Rate limit check failed: ' . $e->getMessage());
            return false;
        }
    }

    function record_login_attempt(mysqli $conn, string $ip, string $username): void
    {
        try {
            $stmt = $conn->prepare('INSERT INTO login_attempts (ip_address, user_name) VALUES (?, ?)');
            $stmt->bind_param('ss', $ip, $username);
            $stmt->execute();
            $stmt->close();
        } catch (Throwable $e) {
            error_log('[PharmacyX] Failed to record login attempt: ' . $e->getMessage());
        }
    }

    function clear_login_attempts(mysqli $conn, string $ip, string $username): void
    {
        try {
            $stmt = $conn->prepare('DELETE FROM login_attempts WHERE ip_address = ? OR user_name = ?');
            $stmt->bind_param('ss', $ip, $username);
            $stmt->execute();
            $stmt->close();
        } catch (Throwable $e) {
            error_log('[PharmacyX] Failed to clear login attempts: ' . $e->getMessage());
        }
    }

    /**
     * Resolve and ensure a private upload subdirectory exists.
     */
    function private_upload_dir(string $subdir): string
    {
        $allowed = ['paymentslips', 'prescriptions', 'messages'];
        if (!in_array($subdir, $allowed, true)) {
            throw new InvalidArgumentException('Invalid upload category.');
        }
        $dir = PRIVATE_UPLOAD_DIR . '/' . $subdir;
        if (!is_dir($dir) && !@mkdir($dir, 0750, true)) {
            // Fallback inside protected storage/ directory if external path is blocked by open_basedir/permissions
            $fallback = dirname(__DIR__) . '/storage/private_uploads/' . $subdir;
            if (!is_dir($fallback)) {
                @mkdir($fallback, 0750, true);
            }
            return $fallback;
        }
        return $dir;
    }

    /**
     * Validate and securely move an uploaded file.
     *
     * @param array $file Element from $_FILES
     * @param string $targetDir Absolute destination directory
     * @param string[] $allowedExts Lowercase extensions without dots
     * @param string[] $allowedMimes Exact MIME types allowed
     * @param int $maxBytes Maximum size in bytes
     * @return array{ok:bool, filename:?string, error:?string}
     */
    function secure_upload(array $file, string $targetDir, array $allowedExts, array $allowedMimes, int $maxBytes = 5242880): array
    {
        if (!isset($file['error']) || is_array($file['error'])) {
            return ['ok' => false, 'filename' => null, 'error' => 'Invalid upload parameters.'];
        }

        switch ($file['error']) {
            case UPLOAD_ERR_OK:
                break;
            case UPLOAD_ERR_NO_FILE:
                return ['ok' => false, 'filename' => null, 'error' => 'No file was uploaded.'];
            case UPLOAD_ERR_INI_SIZE:
            case UPLOAD_ERR_FORM_SIZE:
                return ['ok' => false, 'filename' => null, 'error' => 'File exceeds the maximum allowed size.'];
            default:
                return ['ok' => false, 'filename' => null, 'error' => 'File upload failed. Please try again.'];
        }

        if (($file['size'] ?? 0) <= 0 || $file['size'] > $maxBytes) {
            return ['ok' => false, 'filename' => null, 'error' => 'File size must be between 1 byte and ' . round($maxBytes / 1048576, 1) . ' MB.'];
        }

        if (!is_uploaded_file($file['tmp_name'])) {
            return ['ok' => false, 'filename' => null, 'error' => 'Invalid uploaded file.'];
        }

        $originalName = (string)($file['name'] ?? '');
        $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        if ($ext === '' || !in_array($ext, $allowedExts, true)) {
            return ['ok' => false, 'filename' => null, 'error' => 'Allowed file types: ' . implode(', ', $allowedExts) . '.'];
        }

        // Verify real MIME type from file contents
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($file['tmp_name']);
        if ($mime === false || !in_array($mime, $allowedMimes, true)) {
            return ['ok' => false, 'filename' => null, 'error' => 'File content type is not allowed.'];
        }

        // Ensure target directory exists
        if (!is_dir($targetDir) && !mkdir($targetDir, 0750, true)) {
            error_log('[PharmacyX] Could not create upload directory: ' . $targetDir);
            return ['ok' => false, 'filename' => null, 'error' => 'Server storage error.'];
        }

        $safeName = bin2hex(random_bytes(16)) . '.' . $ext;
        $destination = rtrim($targetDir, '/\\') . '/' . $safeName;

        if (!move_uploaded_file($file['tmp_name'], $destination)) {
            error_log('[PharmacyX] move_uploaded_file failed for destination: ' . $destination);
            return ['ok' => false, 'filename' => null, 'error' => 'Failed to save uploaded file.'];
        }

        @chmod($destination, 0640);
        return ['ok' => true, 'filename' => $safeName, 'error' => null];
    }

    /**
     * Destroy the current session securely (cookie + server data).
     */
    function destroy_session_securely(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                (bool)$params['secure'],
                (bool)$params['httponly']
            );
        }
        session_destroy();
    }
}

