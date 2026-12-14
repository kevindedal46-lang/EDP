<?php

function stripeSettings(): array
{
    $settingsFile = __DIR__ . '/stripe-secrets.php';
    $settings = is_file($settingsFile) ? require $settingsFile : [];
    return is_array($settings) ? $settings : [];
}

function stripeSecretKey(): string
{
    $settings = stripeSettings();
    $key = $settings['stripe_secret_key'] ?? getenv('STRIPE_SECRET_KEY');
    return is_string($key) ? trim($key) : '';
}

function appBaseUrl(): string
{
    $settings = stripeSettings();
    $configured = $settings['app_base_url'] ?? getenv('APP_BASE_URL');
    if (is_string($configured) && trim($configured) !== '') {
        return rtrim(trim($configured), '/');
    }

    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    return $scheme . '://' . $host . '/EDP';
}
