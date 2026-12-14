<?php

declare(strict_types=1);

session_start();
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
    exit;
}

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/google-config.php';

$input = json_decode(file_get_contents('php://input'), true);
$input = is_array($input) ? $input : [];

$credential = is_array($input) ? trim((string) ($input['credential'] ?? '')) : '';
$mode = is_array($input) && ($input['mode'] ?? '') === 'signin' ? 'signin' : 'signup';

if ($credential === '') {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Google credential is required.']);
    exit;
}

try {
    $client = new Google\Client(['client_id' => googleClientId()]);
    $payload = $client->verifyIdToken($credential);

    if (!is_array($payload) || empty($payload['sub']) || empty($payload['email'])) {
        throw new RuntimeException('Invalid Google ID token.');
    }

    if (($payload['email_verified'] ?? false) !== true) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Your Google email must be verified.']);
        exit;
    }

    $googleId = (string) $payload['sub'];
    $email = strtolower(trim((string) $payload['email']));
    $name = trim((string) ($payload['name'] ?? ''));
    if ($name === '') {
        $name = strstr($email, '@', true) ?: 'Google user';
    }

    $stmt = $db->prepare('SELECT id, first_name, last_name, email, account_role, account_status FROM users WHERE email = ? LIMIT 1');
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && $user['account_role'] !== 'customer') {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Use administrator sign-in for this account.']);
        exit;
    }

    if ($user && $user['account_status'] !== 'active') {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'This account is unavailable. Please contact an administrator.']);
        exit;
    }

    if ($mode === 'signup' && $user) {
        http_response_code(409);
        echo json_encode(['success' => false, 'message' => 'This Gmail already has an account. Please use Sign In with Google.']);
        exit;
    }

    if ($mode === 'signin' && !$user) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'No account was found for this Gmail. Please use Create Account with Google.']);
        exit;
    }

    if (!$user) {
        $nameParts = preg_split('/\s+/', $name, 2);
        $firstName = substr(trim($nameParts[0] ?? 'Google'), 0, 50);
        $lastName = substr(trim($nameParts[1] ?? ''), 0, 50);
        if ($lastName === '') {
            $lastName = 'User';
        }

        $stmt = $db->prepare(
            'INSERT INTO users (first_name, last_name, email, password, email_verified, account_role, google_id, registration_method)
             VALUES (?, ?, ?, ?, 1, \'customer\', ?, \'google\')'
        );
        $stmt->execute([
            $firstName,
            $lastName,
            $email,
            password_hash(bin2hex(random_bytes(32)), PASSWORD_DEFAULT),
            $googleId,
        ]);

        $user = [
            'id' => (int) $db->lastInsertId(),
            'first_name' => $firstName,
            'last_name' => $lastName,
            'email' => $email,
            'account_role' => 'customer',
        ];
    } else {
        $stmt = $db->prepare('UPDATE users SET google_id = COALESCE(google_id, ?) WHERE id = ?');
        $stmt->execute([$googleId, (int) $user['id']]);
    }

    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $user['id'];
    $_SESSION['user_name'] = trim($user['first_name'] . ' ' . $user['last_name']);
    $_SESSION['user_email'] = $user['email'];
    $_SESSION['account_role'] = $user['account_role'];

    echo json_encode(['success' => true]);
} catch (Throwable $e) {
    error_log('Google auth failure (' . get_class($e) . '): ' . $e->getMessage());
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Google sign-up could not be completed.']);
}