<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'message' => 'Method not allowed. Use POST.']);
    exit;
}

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/mailer.php';


$raw = file_get_contents('php://input');
$input = json_decode($raw, true);
if (!is_array($input)) {
    $input = $_POST;
}

$action   = isset($input['action'])   ? trim(strtolower($input['action'])) : '';
$email    = isset($input['email'])    ? trim(strtolower($input['email'])) : '';
$password = isset($input['password']) ? $input['password'] : '';
$currentPassword = isset($input['current_password']) ? $input['current_password'] : '';
$newPassword = isset($input['new_password']) ? $input['new_password'] : '';
$confirmPassword = isset($input['confirm_password']) ? $input['confirm_password'] : '';
$firstName = isset($input['first_name']) ? trim($input['first_name']) : '';
$lastName  = isset($input['last_name'])  ? trim($input['last_name']) : '';
$accountRole = isset($input['account_role']) ? trim(strtolower($input['account_role'])) : 'customer';

if (!in_array($accountRole, ['customer', 'admin'], true)) {
    $accountRole = 'customer';
}

if (!in_array($action, ['signup', 'signin', 'resend', 'update_profile', 'change_password', 'session'], true)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'message' => 'Invalid action. Use "signup" or "signin".']);
    exit;
}

if ($action === 'session') {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    if (empty($_SESSION['user_id'])) {
        http_response_code(401);
        echo json_encode(['ok' => false, 'message' => 'No active session.']);
        exit;
    }

    $sessionUser = $db->prepare('SELECT account_role, account_status FROM users WHERE id = ?');
    $sessionUser->execute([(int) $_SESSION['user_id']]);
    $activeUser = $sessionUser->fetch();
    if (!$activeUser || $activeUser['account_status'] !== 'active') {
        $_SESSION = [];
        session_destroy();
        http_response_code(401);
        echo json_encode(['ok' => false, 'message' => 'This account is unavailable. Please contact an administrator.']);
        exit;
    }

    echo json_encode([
        'ok' => true,
        'user' => [
            'id' => (int) $_SESSION['user_id'],
            'name' => $_SESSION['user_name'],
            'email' => $_SESSION['user_email'],
            'account_role' => $activeUser['account_role'],
        ],
    ]);
    exit;
}

if ($action === 'change_password') {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    if (empty($_SESSION['user_id'])) {
        http_response_code(401);
        echo json_encode(['ok' => false, 'message' => 'You must be signed in to change your password.']);
        exit;
    }

    if ($currentPassword === '' || $newPassword === '' || $confirmPassword === '') {
        http_response_code(400);
        echo json_encode(['ok' => false, 'message' => 'All password fields are required.']);
        exit;
    }

    if (strlen($newPassword) < 6) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'message' => 'New password must be at least 6 characters.']);
        exit;
    }

    if ($newPassword !== $confirmPassword) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'message' => 'New passwords do not match.']);
        exit;
    }

    try {
        $stmt = $db->prepare('SELECT password FROM users WHERE id = ?');
        $stmt->execute([(int) $_SESSION['user_id']]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($currentPassword, $user['password'])) {
            http_response_code(401);
            echo json_encode(['ok' => false, 'message' => 'Current password is incorrect.']);
            exit;
        }

        if (password_verify($newPassword, $user['password'])) {
            http_response_code(400);
            echo json_encode(['ok' => false, 'message' => 'New password must be different from your current password.']);
            exit;
        }

        $stmt = $db->prepare('UPDATE users SET password = ? WHERE id = ?');
        $stmt->execute([password_hash($newPassword, PASSWORD_DEFAULT), (int) $_SESSION['user_id']]);

        echo json_encode(['ok' => true, 'message' => 'Your password has been changed successfully.']);
    } catch (Throwable $e) {
        http_response_code(500);
        echo json_encode(['ok' => false, 'message' => 'Unable to change your password right now.']);
    }
    exit;
}

if ($action === 'update_profile') {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    if (empty($_SESSION['user_id'])) {
        http_response_code(401);
        echo json_encode(['ok' => false, 'message' => 'You must be signed in to update your profile.']);
        exit;
    }

    if ($firstName === '' || $lastName === '') {
        http_response_code(400);
        echo json_encode(['ok' => false, 'message' => 'First name and last name are required.']);
        exit;
    }

    if (strlen($firstName) > 50 || strlen($lastName) > 50) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'message' => 'Names must be 50 characters or fewer.']);
        exit;
    }

    try {
        $stmt = $db->prepare('UPDATE users SET first_name = ?, last_name = ? WHERE id = ?');
        $stmt->execute([$firstName, $lastName, (int) $_SESSION['user_id']]);
        $_SESSION['user_name'] = $firstName . ' ' . $lastName;

        echo json_encode(['ok' => true, 'message' => 'Your profile has been updated.', 'name' => $_SESSION['user_name']]);
    } catch (Throwable $e) {
        http_response_code(500);
        echo json_encode(['ok' => false, 'message' => 'Unable to update your profile right now.']);
    }
    exit;
}

if ($email === '' || $password === '') {
    http_response_code(400);
    echo json_encode(['ok' => false, 'message' => 'Email and password are required.']);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'message' => 'Please enter a valid email address.']);
    exit;
}

if (strlen($password) < 6) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'message' => 'Password must be at least 6 characters.']);
    exit;
}

try {
    if ($action === 'resend') {
        $stmt = $db->prepare('SELECT id, first_name, last_name, password, email_verified FROM users WHERE email = ?');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password'])) {
            http_response_code(401);
            echo json_encode(['ok' => false, 'message' => 'The email or password is incorrect.']);
            exit;
        }
        if ((int) $user['email_verified']) {
            echo json_encode(['ok' => false, 'message' => 'This email is already verified. You can sign in.']);
            exit;
        }

        $verificationToken = bin2hex(random_bytes(32));
        $verificationTokenHash = hash('sha256', $verificationToken);
        $verificationExpiresAt = date('Y-m-d H:i:s', time() + 86400);
        $verificationUrl = rtrim(APP_BASE_URL, '/')
            . '/BackEnd-Auth/verify-email.php?token=' . urlencode($verificationToken);

        $stmt = $db->prepare('UPDATE users SET verification_token_hash = ?, verification_expires_at = ? WHERE id = ?');
        $stmt->execute([$verificationTokenHash, $verificationExpiresAt, $user['id']]);
        sendVerificationEmail($email, $user['first_name'] . ' ' . $user['last_name'], $verificationUrl);

        echo json_encode(['ok' => true, 'message' => 'A new verification email has been sent.']);
        exit;
    }

    if ($action === 'signup') {
        $accountRole = 'customer';
        if ($firstName === '' || $lastName === '') {
            http_response_code(400);
            echo json_encode(['ok' => false, 'message' => 'First name and last name are required to create an account.']);
            exit;
        }

        // Check if email already exists
        $stmt = $db->prepare('SELECT id FROM users WHERE email = ?');
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            http_response_code(409);
            echo json_encode(['ok' => false, 'message' => 'An account with that email already exists.']);
            exit;
        }

        $hash = password_hash($password, PASSWORD_DEFAULT);
        $verificationToken = bin2hex(random_bytes(32));
        $verificationTokenHash = hash('sha256', $verificationToken);
        $verificationExpiresAt = date('Y-m-d H:i:s', time() + 86400);

        $verificationUrl = rtrim(APP_BASE_URL, '/')
            . '/BackEnd-Auth/verify-email.php?token=' . urlencode($verificationToken);

        $stmt = $db->prepare('INSERT INTO users (first_name, last_name, email, password, email_verified, verification_token_hash, verification_expires_at, account_role) VALUES (?, ?, ?, ?, 0, ?, ?, ?)');
        $stmt->execute([$firstName, $lastName, $email, $hash, $verificationTokenHash, $verificationExpiresAt, $accountRole]);
        sendVerificationEmail($email, $firstName . ' ' . $lastName, $verificationUrl);

        $userId = (int) $db->lastInsertId();

        echo json_encode([
            'ok' => true,
            'message' => 'Account created. Check your email to verify your account before signing in.',
            'user' => [
                'id'    => $userId,
                'name'  => $firstName . ' ' . $lastName,
                'first_name' => $firstName,
                'last_name' => $lastName,
                'email' => $email,
                'account_role' => $accountRole,
            ],
        ]);
        exit;
    }

   
    $stmt = $db->prepare('SELECT id, first_name, last_name, email, password, email_verified, account_role, account_status FROM users WHERE email = ?');
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password'])) {
        http_response_code(401);
        echo json_encode(['ok' => false, 'message' => 'Invalid email or password.']);
        exit;
    }

    if ($user['account_status'] !== 'active') {
        http_response_code(403);
        echo json_encode(['ok' => false, 'message' => 'This account is unavailable. Please contact an administrator.']);
        exit;
    }

    if (!(int) $user['email_verified']) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'message' => 'Please verify your email address before signing in.']);
        exit;
    }

    if ($accountRole === 'admin' && $user['account_role'] !== 'admin') {
        http_response_code(403);
        echo json_encode(['ok' => false, 'message' => 'This account does not have administrator access.']);
        exit;
    }
    if ($accountRole !== 'admin' && $user['account_role'] === 'admin') {
        http_response_code(403);
        echo json_encode(['ok' => false, 'message' => 'Use administrator sign-in for this account.']);
        exit;
    }

    // Optional: start a simple session
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $_SESSION['user_id'] = (int) $user['id'];
    $_SESSION['user_name'] = $user['first_name'] . ' ' . $user['last_name'];
    $_SESSION['user_email'] = $user['email'];
    $_SESSION['account_role'] = $user['account_role'];

    echo json_encode([
        'ok' => true,
        'message' => 'Signed in successfully.',
        'user' => [
            'id'    => (int) $user['id'],
            'name'  => $user['first_name'] . ' ' . $user['last_name'],
            'first_name' => $user['first_name'],
            'last_name' => $user['last_name'],
            'email' => $user['email'],
            'account_role' => $user['account_role'],
        ],
    ]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'message' => 'Server error. Please try again.']);
}
