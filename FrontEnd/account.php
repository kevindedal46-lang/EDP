<?php
session_start();
if (empty($_SESSION['user_id'])) {
    header('Location: ../index.php');
    exit;
}

$userName = $_SESSION['user_name'] ?? 'Customer';
$userEmail = $_SESSION['user_email'] ?? '';
$accountRole = $_SESSION['account_role'] ?? 'customer';
$nameParts = preg_split('/\s+/', trim($userName), 2);
$firstName = $nameParts[0] ?? $userName;
$lastName = $nameParts[1] ?? '';
$initials = strtoupper(substr($firstName, 0, 1) . substr($lastName, 0, 1));
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Openbox - My Account</title>
<link rel="icon" type="image/png" href="../images/favicon.png">
<link rel="stylesheet" href="styles.css">
<style>
.account-page{min-height:calc(100vh - 68px);padding:64px 0 88px;background:var(--blueprint);}
.account-shell{max-width:1120px;margin:0 auto;padding:0 28px;}
.account-heading{padding-bottom:28px;border-bottom:1px solid var(--line-dim);}
.account-heading .label{font:500 11px 'Inter',sans-serif;letter-spacing:.12em;text-transform:uppercase;color:var(--accent);}
.account-heading h1{margin-top:10px;font-size:clamp(30px,4vw,44px);}
.account-heading p{margin:8px 0 0;color:var(--line);font-size:16px;}
.account-grid{display:grid;grid-template-columns:minmax(0,1fr) 260px;gap:48px;margin-top:40px;}
.account-form{max-width:680px;padding:8px 28px 24px;border:1px solid var(--line-dim);border-radius:var(--radius);background:var(--surface);box-shadow:var(--shadow-sm);}
.account-row{display:grid;grid-template-columns:150px minmax(0,1fr);align-items:start;gap:22px;padding:18px 0;border-bottom:1px solid var(--line-dim);}
.account-row label{padding-top:12px;color:var(--paper);font-size:14px;font-weight:600;}
.account-row input:not([type="checkbox"]):not([type="radio"]){width:100%;min-height:48px;padding:12px 14px;border:1px solid var(--line-dim);border-radius:var(--radius-sm);background:var(--blueprint);color:var(--paper);font:15px 'Inter',sans-serif;transition:border-color var(--ease-ui),box-shadow var(--ease-ui),background-color var(--ease-ui);}
.account-row input:not([type="checkbox"]):not([type="radio"])[readonly]{background:var(--blueprint-deep);color:var(--line);}
.account-row input:focus-visible{outline:2px solid var(--accent);outline-offset:2px;border-color:var(--accent);background:var(--surface);}
.account-row small{grid-column:2;color:var(--line);font-size:13px;margin-top:-10px;}
.account-role{display:inline-flex;align-items:center;min-height:36px;margin-top:4px;padding:0 12px;border:1px solid var(--accent-border);border-radius:var(--radius-pill);background:var(--accent-wash);color:var(--accent);font-size:13px;font-weight:600;text-transform:capitalize;}
.account-actions{padding-top:28px;text-align:right;}
.account-save{min-height:48px;border:1px solid var(--accent);border-radius:var(--radius-sm);padding:12px 24px;background:var(--accent);color:var(--white);font:600 13px 'Inter',sans-serif;cursor:pointer;transition:background-color var(--ease-ui),border-color var(--ease-ui),box-shadow var(--ease-ui),transform var(--ease-ui);}
.account-save:hover{background:var(--accent-dim);border-color:var(--accent-dim);box-shadow:var(--accent-shadow-hover);transform:translateY(-1px);}
.account-save:focus-visible,.account-password-toggle:focus-visible{outline:2px solid var(--accent);outline-offset:3px;}
.account-save:active{background:var(--accent-dim);box-shadow:none;transform:translateY(0);}
.account-save:disabled{opacity:.65;cursor:wait;box-shadow:none;transform:none;}
.account-save.is-loading{display:inline-flex;align-items:center;gap:9px;}
.account-save.is-loading::before{content:"";width:13px;height:13px;border:2px solid rgba(255,255,255,.45);border-top-color:#fff;border-radius:50%;animation:account-spin .7s linear infinite;}
@keyframes account-spin{to{transform:rotate(360deg);}}
.profile-message{min-height:24px;margin:14px 0 0;font-size:13px;line-height:1.5;}
.profile-message.success{color:var(--ok);}
.profile-message.error{color:var(--error);}
.password-section{display:none;}
.password-section h2{font-size:24px;}
.password-section p{margin:8px 0 12px;color:var(--line);font-size:14px;}
.account-password-control{position:relative;width:100%;}
.account-row .account-password-control input{padding-right:58px;}
.account-password-toggle{position:absolute;z-index:1;top:50%;right:4px;width:44px;height:44px;transform:translateY(-50%);display:flex;align-items:center;justify-content:center;border:0;border-radius:var(--radius-sm);background:transparent;color:var(--line);padding:0;cursor:pointer;transition:background-color var(--ease-ui),color var(--ease-ui);}
.account-password-toggle:hover{color:var(--accent);}
.account-password-toggle:active{background:var(--accent-wash);}
.account-password-toggle svg{width:17px;height:17px;fill:none;stroke:currentColor;stroke-width:1.6;stroke-linecap:round;stroke-linejoin:round;}
.password-message{min-height:24px;margin:14px 0 0;font-size:13px;line-height:1.5;}
.password-message.success{color:var(--ok);}
.password-message.error{color:var(--error);}
.account-avatar-panel{align-self:start;padding:32px 24px;text-align:center;border:1px solid var(--line-dim);border-radius:var(--radius);background:var(--surface);box-shadow:var(--shadow-sm);}
.account-avatar{width:112px;height:112px;margin:0 auto 20px;display:grid;place-items:center;border-radius:50%;background:var(--accent-soft);border:1px solid var(--accent-border);color:var(--accent);font:600 34px 'Poppins',sans-serif;}
.account-avatar-panel h2{font-size:18px;}
.account-avatar-panel p{margin:6px 0 0;color:var(--line);font-size:13px;overflow-wrap:anywhere;}
.account-back{display:inline-flex;align-items:center;justify-content:center;min-height:44px;margin:12px 2px 0;padding:0 10px;border-radius:var(--radius-sm);color:var(--accent);font-size:13px;font-weight:600;text-decoration:none;transition:background-color var(--ease-ui),color var(--ease-ui);}
.account-back:hover{background:var(--accent-wash);text-decoration:underline;text-underline-offset:3px;}
.account-back:focus-visible{outline:2px solid var(--accent);outline-offset:2px;}
@media (max-width:700px){.account-page{padding:40px 0 64px}.account-shell{padding:0 20px}.account-grid{grid-template-columns:1fr;gap:24px;margin-top:28px}.account-form{padding:4px 18px 20px}.account-avatar-panel{padding:28px 20px}.account-row{grid-template-columns:1fr;gap:6px}.account-row label{padding-top:0}.account-row small{grid-column:auto;margin-top:0}.account-actions{text-align:left}}
@media (prefers-reduced-motion:reduce){.account-save,.account-row input,.account-password-toggle,.account-back{transition:none}.account-save.is-loading::before{animation:none}}
</style>
</head>
<body>
<nav class="top">
  <div class="wrap">
    <?php $storeNavBase = '../'; $storeNavActive = ''; require __DIR__ . '/store-nav-links.php'; ?>
    <div class="auth">
      <a href="cart.php" class="nav-cart" aria-label="View cart" title="View cart"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 4h2l2.4 11.2a2 2 0 0 0 2 1.6h7.8a2 2 0 0 0 1.9-1.4L21 8H6"/><circle cx="10" cy="20" r="1.2"/><circle cx="18" cy="20" r="1.2"/></svg></a>
      <button class="auth-trigger logged-in" id="accountButton" type="button" aria-haspopup="menu" aria-expanded="false"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 20c0-4 3.6-7 8-7s8 3 8 7"/></svg><?php echo htmlspecialchars($userName, ENT_QUOTES, 'UTF-8'); ?></button>
      <div class="user-menu" id="accountMenu" role="menu"><a href="account.php" class="user-menu-link" role="menuitem">My Account</a><a href="orders.php" class="user-menu-link" role="menuitem">Order history</a><a href="password.php" class="user-menu-link" role="menuitem">Password</a><a href="../BackEnd-Auth/logout.php" class="user-menu-link" role="menuitem">Log out</a></div>
    </div>
  </div>
</nav>
<main class="account-page">
  <div class="account-shell">
    <header class="account-heading"><span class="label">Account</span><h1>My Account</h1><p>Manage and protect your Openbox account.</p></header>
    <div class="account-grid">
      <form id="profileForm" class="account-form">
        <div class="account-row"><label for="firstName">First name</label><input id="firstName" type="text" value="<?php echo htmlspecialchars($firstName, ENT_QUOTES, 'UTF-8'); ?>" autocomplete="given-name"></div>
        <div class="account-row"><label for="lastName">Last name</label><input id="lastName" type="text" value="<?php echo htmlspecialchars($lastName, ENT_QUOTES, 'UTF-8'); ?>" autocomplete="family-name"></div>
        <div class="account-row"><label for="email">Email</label><input id="email" type="email" value="<?php echo htmlspecialchars($userEmail, ENT_QUOTES, 'UTF-8'); ?>" readonly><small>Your email is used for sign-in and order updates.</small></div>
        <div class="account-row"><label>Account type</label><span class="account-role"><?php echo htmlspecialchars($accountRole, ENT_QUOTES, 'UTF-8'); ?></span></div>
        <div class="account-actions"><button class="account-save" type="submit">Save changes</button><p id="profileMessage" class="profile-message" role="status" aria-live="polite"></p></div>
      </form>
      <section class="password-section" aria-labelledby="password-heading">
        <h2 id="password-heading">Change password</h2>
        <p>Use a password with at least 6 characters.</p>
        <form id="passwordForm" class="account-form">
          <div class="account-row"><label for="currentPassword">Current password</label><div class="account-password-control"><input id="currentPassword" name="current_password" type="password" autocomplete="current-password" required><button type="button" class="account-password-toggle" aria-label="Show password" aria-pressed="false"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2.5 12s3.5-6 9.5-6 9.5 6 9.5 6-3.5 6-9.5 6-9.5-6-9.5-6Z"/><circle cx="12" cy="12" r="2.5"/></svg></button></div></div>
          <div class="account-row"><label for="newPassword">New password</label><div class="account-password-control"><input id="newPassword" name="new_password" type="password" minlength="6" autocomplete="new-password" required><button type="button" class="account-password-toggle" aria-label="Show password" aria-pressed="false"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2.5 12s3.5-6 9.5-6 9.5 6 9.5 6-3.5 6-9.5 6-9.5-6-9.5-6Z"/><circle cx="12" cy="12" r="2.5"/></svg></button></div></div>
          <div class="account-row"><label for="confirmPassword">Confirm password</label><div class="account-password-control"><input id="confirmPassword" name="confirm_password" type="password" minlength="6" autocomplete="new-password" required><button type="button" class="account-password-toggle" aria-label="Show password" aria-pressed="false"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2.5 12s3.5-6 9.5-6 9.5 6 9.5 6-3.5 6-9.5 6-9.5-6-9.5-6Z"/><circle cx="12" cy="12" r="2.5"/></svg></button></div></div>
          <div class="account-actions"><button class="account-save" type="submit">Update password</button></div>
          <p id="passwordMessage" class="password-message" role="status" aria-live="polite"></p>
        </form>
      </section>
      <aside class="account-avatar-panel"><div class="account-avatar" aria-hidden="true"><?php echo htmlspecialchars($initials, ENT_QUOTES, 'UTF-8'); ?></div><h2><?php echo htmlspecialchars($userName, ENT_QUOTES, 'UTF-8'); ?></h2><p><?php echo htmlspecialchars($userEmail, ENT_QUOTES, 'UTF-8'); ?></p><a class="account-back" href="orders.php">View order history</a><br><a class="account-back" href="shop.php">Continue shopping</a></aside>
    </div>
  </div>
</main>
<script>
var accountButton = document.getElementById('accountButton');
var accountMenu = document.getElementById('accountMenu');
accountButton.addEventListener('click', function(event) {
  event.stopPropagation();
  accountMenu.classList.toggle('open');
  accountButton.setAttribute('aria-expanded', accountMenu.classList.contains('open') ? 'true' : 'false');
});
document.addEventListener('click', function() {
  accountMenu.classList.remove('open');
  accountButton.setAttribute('aria-expanded', 'false');
});

document.querySelectorAll('.account-password-toggle').forEach(function(toggle) {
  toggle.addEventListener('click', function() {
    var passwordInput = toggle.parentElement.querySelector('input');
    var showing = passwordInput.type === 'text';
    passwordInput.type = showing ? 'password' : 'text';
    toggle.setAttribute('aria-label', showing ? 'Show password' : 'Hide password');
    toggle.setAttribute('aria-pressed', showing ? 'false' : 'true');
  });
});

document.getElementById('profileForm').addEventListener('submit', function(event) {
  event.preventDefault();

  var form = event.currentTarget;
  var message = document.getElementById('profileMessage');
  var submitButton = form.querySelector('button[type="submit"]');
  var firstName = document.getElementById('firstName').value.trim();
  var lastName = document.getElementById('lastName').value.trim();

  message.textContent = '';
  message.className = 'profile-message';
  if (!firstName || !lastName) {
    message.textContent = 'First name and last name are required.';
    message.classList.add('error');
    return;
  }

  submitButton.disabled = true;
  submitButton.classList.add('is-loading');
  submitButton.setAttribute('aria-busy', 'true');
  submitButton.textContent = 'Saving...';
  var loadingStartedAt = Date.now();
  fetch('../BackEnd-Auth/auth.php', {
    method: 'POST',
    headers: {'Content-Type': 'application/json'},
    body: JSON.stringify({action: 'update_profile', first_name: firstName, last_name: lastName})
  })
    .then(function(response) { return response.json(); })
    .then(function(data) {
      message.textContent = data.message || 'Unable to update your profile.';
      message.classList.add(data.ok ? 'success' : 'error');
      if (data.ok) {
        document.querySelector('.auth-trigger').lastChild.textContent = data.name;
      }
    })
    .catch(function() {
      message.textContent = 'Network error. Please try again.';
      message.classList.add('error');
    })
    .finally(function() {
      var restoreButton = function() {
        submitButton.disabled = false;
        submitButton.classList.remove('is-loading');
        submitButton.removeAttribute('aria-busy');
        submitButton.textContent = 'Save changes';
      };
      var remainingLoadingTime = Math.max(0, 1500 - (Date.now() - loadingStartedAt));
      setTimeout(restoreButton, remainingLoadingTime);
    });
});

document.getElementById('passwordForm').addEventListener('submit', function(event) {
  event.preventDefault();

  var form = event.currentTarget;
  var message = document.getElementById('passwordMessage');
  var submitButton = form.querySelector('button[type="submit"]');
  var newPassword = document.getElementById('newPassword').value;
  var confirmPassword = document.getElementById('confirmPassword').value;

  message.textContent = '';
  message.className = 'password-message';

  if (newPassword.length < 6) {
    message.textContent = 'New password must be at least 6 characters.';
    message.classList.add('error');
    return;
  }
  if (newPassword !== confirmPassword) {
    message.textContent = 'New passwords do not match.';
    message.classList.add('error');
    return;
  }

  submitButton.disabled = true;
  submitButton.classList.add('is-loading');
  submitButton.setAttribute('aria-busy', 'true');
  submitButton.textContent = 'Updating...';
  var loadingStartedAt = Date.now();
  fetch('../BackEnd-Auth/auth.php', {
    method: 'POST',
    headers: {'Content-Type': 'application/json'},
    body: JSON.stringify({
      action: 'change_password',
      current_password: document.getElementById('currentPassword').value,
      new_password: newPassword,
      confirm_password: confirmPassword
    })
  })
    .then(function(response) { return response.json(); })
    .then(function(data) {
      message.textContent = data.message || 'Unable to change your password.';
      message.classList.add(data.ok ? 'success' : 'error');
      if (data.ok) form.reset();
    })
    .catch(function() {
      message.textContent = 'Network error. Please try again.';
      message.classList.add('error');
    })
    .finally(function() {
      var restoreButton = function() {
        submitButton.disabled = false;
        submitButton.classList.remove('is-loading');
        submitButton.removeAttribute('aria-busy');
        submitButton.textContent = 'Update password';
      };
      var remainingLoadingTime = Math.max(0, 1500 - (Date.now() - loadingStartedAt));
      setTimeout(restoreButton, remainingLoadingTime);
    });
});
</script>
</body>
</html>
