<?php
/**
 * PharmacyX Centralized SMTP / Email Configuration Loader
 *
 * Resolution priority:
 *   1. Environment variables (SMTP_ENABLED, SMTP_HOST, SMTP_PORT, SMTP_ENCRYPTION,
 *      SMTP_USERNAME, SMTP_PASSWORD, SMTP_FROM_EMAIL, SMTP_FROM_NAME,
 *      ADMIN_NOTIFY_EMAIL, SITE_URL)
 *   2. External config outside public_html: ../../pharmacyx_config/production.php
 *   3. Local protected config: ../db_Config/production.php
 *
 * SECURITY: Never hardcode real SMTP passwords in this file.
 */

if (!function_exists('get_email_config')) {
    function get_email_config(): array
    {
        static $cached = null;
        if ($cached !== null) {
            return $cached;
        }

        $defaults = [
            'smtp_enabled' => false,
            'smtp_host' => '',
            'smtp_port' => 587,
            'smtp_encryption' => 'tls', // 'tls' (STARTTLS on 587) or 'ssl' (SMTPS on 465)
            'smtp_username' => '',
            'smtp_password' => '',
            'smtp_from_email' => '',
            'smtp_from_name' => 'PharmacyX',
            'admin_notify_email' => '',
            'site_url' => '',
            'smtp_timeout' => 15,
        ];

        $fileConfig = [];
        $candidates = [
            dirname(__DIR__, 2) . '/pharmacyx_config/production.php',
            dirname(__DIR__) . '/db_Config/production.php',
            dirname(__DIR__) . '/production.php',
        ];
        foreach ($candidates as $file) {
            if (is_file($file) && is_readable($file)) {
                $loaded = require $file;
                if (is_array($loaded)) {
                    $fileConfig = $loaded;
                    break;
                }
            }
        }

        $envEnabled = getenv('SMTP_ENABLED');
        $enabled = $envEnabled !== false
            ? filter_var($envEnabled, FILTER_VALIDATE_BOOLEAN)
            : (bool)($fileConfig['smtp_enabled'] ?? $defaults['smtp_enabled']);

        $pick = static function (string $envKey, string $cfgKey, $default) use ($fileConfig) {
            $env = getenv($envKey);
            if ($env !== false && $env !== '') {
                return $env;
            }
            if (array_key_exists($cfgKey, $fileConfig) && $fileConfig[$cfgKey] !== '' && $fileConfig[$cfgKey] !== null) {
                return $fileConfig[$cfgKey];
            }
            return $default;
        };

        $cached = [
            'smtp_enabled' => $enabled,
            'smtp_host' => trim((string)$pick('SMTP_HOST', 'smtp_host', $defaults['smtp_host'])),
            'smtp_port' => (int)$pick('SMTP_PORT', 'smtp_port', $defaults['smtp_port']),
            'smtp_encryption' => strtolower(trim((string)$pick('SMTP_ENCRYPTION', 'smtp_encryption', $defaults['smtp_encryption']))),
            'smtp_username' => trim((string)$pick('SMTP_USERNAME', 'smtp_username', $defaults['smtp_username'])),
            'smtp_password' => (string)$pick('SMTP_PASSWORD', 'smtp_password', $defaults['smtp_password']),
            'smtp_from_email' => trim((string)$pick('SMTP_FROM_EMAIL', 'smtp_from_email', $defaults['smtp_from_email'])),
            'smtp_from_name' => trim((string)$pick('SMTP_FROM_NAME', 'smtp_from_name', $defaults['smtp_from_name'])),
            'admin_notify_email' => trim((string)$pick('ADMIN_NOTIFY_EMAIL', 'admin_notify_email', $defaults['admin_notify_email'])),
            'site_url' => rtrim(trim((string)$pick('SITE_URL', 'site_url', $defaults['site_url'])), '/'),
            'smtp_timeout' => (int)$defaults['smtp_timeout'],
        ];

        // Default From email to SMTP username if omitted
        if ($cached['smtp_from_email'] === '' && $cached['smtp_username'] !== '') {
            $cached['smtp_from_email'] = $cached['smtp_username'];
        }
        // Default admin notification recipient to From email if omitted
        if ($cached['admin_notify_email'] === '' && $cached['smtp_from_email'] !== '') {
            $cached['admin_notify_email'] = $cached['smtp_from_email'];
        }

        return $cached;
    }
}

