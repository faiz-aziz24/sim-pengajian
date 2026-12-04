<?php
/**
 * SIM-Pengajian macOS XAMPP local bootstrap.
 * Shared by HTTP and CLI. Local file MUST remain outside document root.
 */
$file = __DIR__ . '/local.mac.json';
if (is_file($file)) {
    $contents = file_get_contents($file);
    $config = json_decode($contents, true);
    if (!is_array($config) || json_last_error() !== JSON_ERROR_NONE) {
        throw new RuntimeException('Konfigurasi macOS JSON tidak valid: ' . $file);
    }
    $allowedKeys = [
        'APP_ENV', 'APP_DEBUG', 'FORCE_HTTPS',
        'DB_DSN', 'DB_USER', 'DB_PASSWORD',
        'COOKIE_VALIDATION_KEY', 'FRONTEND_COOKIE_KEY', 'QR_SIGNING_KEY',
    ];
    foreach ($allowedKeys as $key) {
        if ((getenv($key) === false || getenv($key) === '') && array_key_exists($key, $config)) {
            putenv($key . '=' . (string)$config[$key]);
        }
    }
}
