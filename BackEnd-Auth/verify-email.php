<?php
require_once __DIR__ . '/db.php';

$token = isset($_GET['token']) ? trim($_GET['token']) : '';
$success = false;
$message = 'This verification link is invalid or has expired.';

if (preg_match('/^[a-f0-9]{64}$/', $token)) {
    $tokenHash = hash('sha256', $token);
  try {
    $stmt = $db->prepare('UPDATE users SET email_verified = 1, verification_token_hash = NULL, verification_expires_at = NULL WHERE verification_token_hash = ? AND verification_expires_at > NOW()');
    $stmt->execute([$tokenHash]);
    if ($stmt->rowCount() === 1) {
      $success = true;
      $message = 'Your email has been verified. You can now sign in to Openbox.';
    }
  } catch (Throwable $error) {
    $message = 'Verification is temporarily unavailable. Please try the link again.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Openbox - Email verification</title>
<link rel="icon" type="image/png" href="../images/favicon.png">
<link rel="stylesheet" href="../FrontEnd/styles.css">
<style>
  body{min-height:100vh;display:grid;place-items:center;padding:24px;}
  .verification-card{width:min(480px,100%);padding:40px 32px;text-align:center;background:var(--surface);border:1px solid var(--line-dim);border-radius:var(--radius);box-shadow:var(--shadow-lg);}
  .verification-card h1{font-size:28px;margin-bottom:12px;}
  .verification-card p{color:var(--line);margin:0 0 24px;}
</style>
</head>
<body>
  <main class="verification-card">
    <h1><?php echo $success ? 'Email verified' : 'Verification failed'; ?></h1>
    <p><?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?></p>
    <a class="btn-primary" href="../index.php">Return to Openbox</a>
  </main>
</body>
</html>
