<?php
/**
 * Centralized Database Configuration Loader (Hostinger-compatible)
 *
 * Resolution priority:
 *   1. Environment variables (DB_HOST, DB_PORT, DB_NAME, DB_USER, DB_PASS, PRIVATE_UPLOAD_DIR)
 *   2. External config outside public_html: ../../pharmacyx_config/production.php
 *   3. Protected subdirectory config:        ./production.php (db_Config/production.php)
 *   4. Root config (blocked by .htaccess):   ../production.php (public_html/production.php)
 *
 * No credentials are hardcoded or logged in this file.
 */

if (!defined('PHARMACYX_CONFIG_LOADED')) {
    define('PHARMACYX_CONFIG_LOADED', true);

    /**
     * Structured, credential-safe production logger.
     */
    if (!function_exists('pharmacyx_log')) {
        function pharmacyx_log(string $level, string $message, ?string $file = null, ?int $line = null): void
        {
            $ts = gmdate('Y-m-d\TH:i:s\Z');
            $loc = $file !== null ? (' ' . basename($file) . ($line !== null ? ':' . $line : '')) : '';
            $entry = "[{$ts}] [{$level}]{$loc} {$message}";

            error_log('[PharmacyX] ' . $entry);

            $logDir = dirname(__DIR__) . '/storage/logs';
            if (is_dir($logDir) || @mkdir($logDir, 0750, true)) {
                @file_put_contents($logDir . '/app.log', $entry . PHP_EOL, FILE_APPEND | LOCK_EX);
            }
        }
    }

    $config = [
        'db_host' => getenv('DB_HOST') ?: '',
        'db_port' => (int)(getenv('DB_PORT') ?: 3306),
        'db_name' => getenv('DB_NAME') ?: '',
        'db_user' => getenv('DB_USER') ?: '',
        'db_pass' => getenv('DB_PASS') !== false ? getenv('DB_PASS') : '',
        'private_upload_dir' => getenv('PRIVATE_UPLOAD_DIR') ?: '',
        'app_env' => getenv('APP_ENV') ?: 'production',
        'error_log' => getenv('APP_ERROR_LOG') ?: '',
    ];

    $candidateFiles = [
        dirname(__DIR__, 2) . '/pharmacyx_config/production.php',
        __DIR__ . '/production.php',
        dirname(__DIR__) . '/production.php',
    ];

    $loadedFrom = null;
    foreach ($candidateFiles as $file) {
        if (is_file($file) && is_readable($file)) {
            $loaded = require $file;
            if (is_array($loaded)) {
                $loadedFrom = $file;
                foreach ($loaded as $key => $value) {
                    if (!array_key_exists($key, $config)) {
                        // Ignore non-DB keys (e.g. smtp_*) without PHP 8 undefined key warnings
                        continue;
                    }
                    if ($config[$key] === '' || $key === 'db_pass' || $key === 'app_env' || $key === 'error_log') {
                        $config[$key] = $value;
                    }
                }
                break;
            }
        }
    }

    // Error handling defaults (never leak errors in production)
    ini_set('display_errors', '0');
    ini_set('display_startup_errors', '0');
    ini_set('log_errors', '1');
    if (!empty($config['error_log'])) {
        ini_set('error_log', (string)$config['error_log']);
    }

    // Resolve private uploads directory (fallback safely if external path not writable)
    $defaultPrivateDir = dirname(__DIR__) . '/storage/private_uploads';
    $privateDir = !empty($config['private_upload_dir'])
        ? rtrim((string)$config['private_upload_dir'], '/\\')
        : $defaultPrivateDir;
    if (!defined('PRIVATE_UPLOAD_DIR')) {
        define('PRIVATE_UPLOAD_DIR', $privateDir);
    }

    // Validate required DB configuration before attempting connection
    if ($config['db_host'] === '' || $config['db_name'] === '' || $config['db_user'] === '') {
        pharmacyx_log(
            'ERROR',
            'Database configuration missing. Checked candidate paths: '
                . implode(', ', array_map('basename', $candidateFiles))
                . ' (loaded=' . ($loadedFrom !== null ? 'yes' : 'none') . ')',
            __FILE__,
            __LINE__
        );
        http_response_code(500);
        exit('Service temporarily unavailable. Please try again later.');
    }

    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

    try {
        $Connection = new mysqli(
            (string)$config['db_host'],
            (string)$config['db_user'],
            (string)$config['db_pass'],
            (string)$config['db_name'],
            (int)($config['db_port'] ?: 3306)
        );
        $Connection->set_charset('utf8mb4');
    } catch (Throwable $e) {
        pharmacyx_log(
            'DB_ERROR',
            'Connection failed (host=' . (string)$config['db_host']
                . ', db=' . (string)$config['db_name']
                . ', code=' . $e->getCode() . '): ' . $e->getMessage(),
            $e->getFile(),
            $e->getLine()
        );
        http_response_code(500);
        exit('Service temporarily unavailable. Please try again later.');
    }
}
