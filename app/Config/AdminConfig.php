<?php

namespace App\Config;

/**
 * Admin & Website Mail Configuration
 * Loads defaults, .env overrides, and runtime settings saved via the Admin Portal.
 */
class AdminConfig
{
    private static ?array $envCache = null;

    /**
     * Parse .env file if present in ROOT_PATH.
     */
    public static function env(string $key, ?string $default = null): ?string
    {
        if (self::$envCache === null) {
            self::$envCache = [];
            $root = defined('ROOT_PATH') ? ROOT_PATH : dirname(__DIR__, 2);
            $envFile = $root . '/.env';
            if (is_file($envFile)) {
                $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
                if (is_array($lines)) {
                    foreach ($lines as $line) {
                        $line = trim($line);
                        if ($line === '' || str_starts_with($line, '#') || strpos($line, '=') === false) {
                            continue;
                        }
                        [$k, $v] = explode('=', $line, 2);
                        $k = trim($k);
                        $v = trim($v);
                        if (
                            (str_starts_with($v, '"') && str_ends_with($v, '"')) ||
                            (str_starts_with($v, "'") && str_ends_with($v, "'"))
                        ) {
                            $v = substr($v, 1, -1);
                        }
                        self::$envCache[$k] = $v;
                    }
                }
            }
        }

        if (array_key_exists($key, self::$envCache)) {
            return self::$envCache[$key];
        }

        $val = getenv($key);
        return $val !== false ? $val : $default;
    }

    /**
     * Path to persistent admin settings JSON file.
     */
    public static function settingsPath(): string
    {
        $root = defined('ROOT_PATH') ? ROOT_PATH : dirname(__DIR__, 2);
        return $root . '/storage/logs/admin_settings.json';
    }

    /**
     * Load merged admin & mail configuration.
     */
    public static function getAll(): array
    {
        $defaults = [
            'admin_name'      => self::env('ADMIN_NAME', 'Avenora Admin') ?: 'Avenora Admin',
            'admin_email'     => self::env('ADMIN_EMAIL', 'admin@thelankannomad.com') ?: 'admin@thelankannomad.com',
            'password_hash'   => self::env('ADMIN_PASSWORD_HASH', '') ?: password_hash(self::env('ADMIN_PASSWORD', 'Admin@2026!') ?: 'Admin@2026!', PASSWORD_DEFAULT),
            'mail_driver'     => self::env('MAIL_DRIVER', 'mail') ?: 'mail',
            'mail_from_email' => self::env('MAIL_FROM_EMAIL', 'info@thelankannomad.com') ?: 'info@thelankannomad.com',
            'mail_from_name'  => self::env('MAIL_FROM_NAME', 'The Lankan Nomad') ?: 'The Lankan Nomad',
            'mail_reply_to'   => self::env('MAIL_REPLY_TO', 'info@thelankannomad.com') ?: 'info@thelankannomad.com',
            'smtp_host'       => self::env('SMTP_HOST', '') ?: '',
            'smtp_port'       => (int) (self::env('SMTP_PORT', '587') ?: 587),
            'smtp_username'   => self::env('SMTP_USERNAME', '') ?: '',
            'smtp_password'   => self::env('SMTP_PASSWORD', '') ?: '',
            'smtp_encryption' => self::env('SMTP_ENCRYPTION', 'tls') ?: 'tls',
            'imap_host'       => self::env('IMAP_HOST', '') ?: '',
            'imap_port'       => (int) (self::env('IMAP_PORT', '993') ?: 993),
            'imap_username'   => self::env('IMAP_USERNAME', '') ?: '',
            'imap_password'   => self::env('IMAP_PASSWORD', '') ?: '',
            'imap_encryption' => self::env('IMAP_ENCRYPTION', 'ssl') ?: 'ssl',
        ];

        $path = self::settingsPath();
        if (is_file($path)) {
            $raw = @file_get_contents($path);
            $saved = $raw ? json_decode($raw, true) : null;
            if (is_array($saved)) {
                foreach ($saved as $k => $v) {
                    if ($v !== null && $v !== '') {
                        $defaults[$k] = $v;
                    } elseif (in_array($k, ['smtp_host', 'smtp_username', 'smtp_password', 'smtp_encryption', 'imap_host', 'imap_username', 'imap_password', 'imap_encryption'], true)) {
                        $defaults[$k] = $v;
                    }
                }
            }
        }

        return $defaults;
    }

    /**
     * Save runtime admin/mail settings to storage/logs/admin_settings.json.
     */
    public static function saveSettings(array $updates): bool
    {
        $path = self::settingsPath();
        $dir = dirname($path);
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }

        $existing = [];
        if (is_file($path)) {
            $raw = @file_get_contents($path);
            $decoded = $raw ? json_decode($raw, true) : null;
            if (is_array($decoded)) {
                $existing = $decoded;
            }
        }

        $merged = array_merge($existing, $updates);
        return @file_put_contents(
            $path,
            json_encode($merged, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE),
            LOCK_EX
        ) !== false;
    }
}
