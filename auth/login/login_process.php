<?php
session_start();
include '../../db.php';

function isAjax(): bool
{
    return strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest';
}

function jsonResponse(bool $success, string $message, array $data = []): void
{
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'success' => $success,
        'message' => $message,
        'data' => $data,
    ]);
    exit();
}

function redirectOrRespond(bool $success, string $message, string $redirect): void
{
    if (isAjax()) {
        jsonResponse($success, $message, ['redirect' => $redirect]);
    }

    header("Location: {$redirect}");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: login.php');
    exit();
}

$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';

if ($email === '' || $password === '') {
    if (isAjax()) {
        jsonResponse(false, 'Please fill in all fields.');
    }

    header('Location: login.php?error=missing_fields');
    exit();
}

$stmt = $conn->prepare(
    "SELECT id AS user_id,
            CONCAT(first_name, ' ', last_name) AS name,
            email,
            account_role AS role,
            password,
            NULL AS temp_password,
            0 AS first_login
     FROM users
     WHERE email = ?
     LIMIT 1"
);

if (!$stmt) {
    if (isAjax()) {
        jsonResponse(false, 'Unable to process your login right now.');
    }

    exit('Unable to process your login right now.');
}

$stmt->bind_param('s', $email);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

$passwordValid = $user && (
    (!empty($user['temp_password']) && password_verify($password, $user['temp_password'])) ||
    password_verify($password, $user['password'])
);

if (!$passwordValid) {
    if (isAjax()) {
        jsonResponse(false, 'Invalid email or password.');
    }

    header('Location: login.php?error=invalid_credentials');
    exit();
}

session_regenerate_id(true);
$_SESSION['user_id'] = $user['user_id'];
$_SESSION['name'] = $user['name'];
$_SESSION['email'] = $user['email'];
$_SESSION['role'] = $user['role'];
$_SESSION['first_login'] = $user['first_login'];

if ((int) $user['first_login'] === 1) {
    redirectOrRespond(true, 'First login - please change your password.', '../change_password/change_password.php?first=1');
}

redirectOrRespond(true, 'Login successful.', "../../{$user['role']}/dashboard_{$user['role']}.php");
