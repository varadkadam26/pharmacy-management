<?php
/**
 * Centralized Database Configuration Loader (Hostinger-compatible)
 *
 * Resolution priority:
 *   1. Environment variables (DB_HOST, DB_PORT, DB_NAME, DB_USER, DB_PASS, PRIVATE_UPLOAD_DIR)
 *   2. External config outside public_html: ../../pharmacyx_config/production.php
 *   3. Local protected config: ./production.php
 *
 * No credentials are hardcoded in this file.
 */

if (!defined('PHARMACYX_CONFIG_LOADED')) {
    define('PHARMACYX_CONFIG_LOADED', true);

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
    ];

    foreach ($candidateFiles as $file) {
        if (is_file($file) && is_readable($file)) {
            $loaded = require $file;
            if (is_array($loaded)) {
                foreach ($loaded as $key => $value) {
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

    // Resolve private uploads directory
    $privateDir = !empty($config['private_upload_dir'])
        ? rtrim((string)$config['private_upload_dir'], '/\\')
        : dirname(__DIR__) . '/storage/private_uploads';
    if (!defined('PRIVATE_UPLOAD_DIR')) {
        define('PRIVATE_UPLOAD_DIR', $privateDir);
    }

    // Validate required DB configuration before attempting connection
    if ($config['db_host'] === '' || $config['db_name'] === '' || $config['db_user'] === '') {
        error_log('[PharmacyX] Database configuration missing. Create production.php from production.example.php.');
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
        error_log('[PharmacyX] Database connection failed: ' . $e->getMessage());
        http_response_code(500);
        exit('Service temporarily unavailable. Please try again later.');
    }
}
