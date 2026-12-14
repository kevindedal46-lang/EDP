<?php
const SMTP_HOST = 'smtp-relay.brevo.com';
const SMTP_PORT = 587;
const SMTP_USERNAME = 'b61cb5001@smtp-brevo.com';
const SMTP_PASSWORD = 'xsmtpsib-1bf1446f92dc49329b3fa73a314623d9be03d1ebf61f3e51f8648673d5f270b8-kCiF15C8Q00TFDL9';
const MAIL_FROM = 'kevindedal46@gmail.com';
const MAIL_FROM_NAME = 'Openbox';
if (!defined('APP_BASE_URL')) {
	$host = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
	$isLocal = str_starts_with($host, 'localhost') || str_starts_with($host, '127.0.0.1');
	$configuredBaseUrl = $isLocal ? 'http://localhost/EDP' : getenv('APP_BASE_URL');
	if (!is_string($configuredBaseUrl) || trim($configuredBaseUrl) === '') {
		$configuredBaseUrl = 'https://openbox.kesug.com';
	}
	define('APP_BASE_URL', rtrim(trim($configuredBaseUrl), '/'));
}
