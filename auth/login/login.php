<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Openbox - Login</title>
    <link rel="icon" type="image/png" href="../../images/favicon.png">
    <link rel="stylesheet" href="../../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.26.24/dist/sweetalert2.all.min.js"></script>
</head>
<body>
    <div class="auth-container">
        <div class="auth-stack">
            <aside class="login-notification-panel" aria-label="Login notifications">
                <h2>Login activity</h2>
                <div id="login-notifications" class="login-notifications" role="status" aria-live="polite">
                    <p>Ready to login.</p>
                </div>
            </aside>

            <div class="auth-box" id="login-panel">
            <div class="auth-logo">
                <i class="fas fa-university"></i>
                <h1>Campus Cashless</h1>
                <p>Login to your account</p>
            </div>

            <form id="login-form" method="POST" action="login_process.php" novalidate>
                <div class="form-group">
                    <label>Email Address</label>
                    <input type="email" id="login-email" name="email" class="form-control" placeholder="Enter your email" required>
                </div>

                <div class="form-group">
                    <label>Password</label>
                    <input type="password" id="login-password" name="password" class="form-control" placeholder="Enter your password" required aria-describedby="password-hint">
                    <small id="password-hint" class="field-hint" hidden>Password must be at least 8 characters.</small>
                </div>

                <fieldset class="validation-mode" hidden aria-hidden="true">
                    <legend>Validation demonstration</legend>
                    <label><input type="radio" name="validation_mode" value="async" checked> Asynchronous (responsive)</label>
                    <label><input type="radio" name="validation_mode" value="sync"> Synchronous (freezes for 3 seconds)</label>
                </fieldset>

                <div class="form-options">
                    <label class="remember-me">
                        <input type="checkbox" name="remember"> Remember me
                    </label>
                    <a href="../forgot_password/forgot_password.php" class="forgot-link">Forgot Password?</a>
                </div>

                <button type="button" class="btn btn-primary" id="login-btn">
                    <i class="fas fa-sign-in-alt"></i> Login
                </button>
            </form>

            <div class="auth-footer">
                Don't have an account? <a href="../signup/signup.php">Create Account</a>
            </div>
            </div>
        </div>
    </div>

    <script src="../../assets/js/main.js"></script>
    <script>
    const form = document.getElementById('login-form');
    const panel = document.getElementById('login-panel');
    const button = document.getElementById('login-btn');
    const emailInput = document.getElementById('login-email');
    const passwordInput = document.getElementById('login-password');
    const passwordHint = document.getElementById('password-hint');
    const notificationArea = document.getElementById('login-notifications');

    // A small Observer/Subscriber notification center for login events.
    const notificationCenter = {
        subscribers: {},
        subscribe(eventName, handler) {
            (this.subscribers[eventName] ??= []).push(handler);
        },
        publish(eventName, detail = {}) {
            (this.subscribers[eventName] || []).forEach(handler => handler(detail));
        }
    };

    function notify(message, type = 'info') {
        const entry = document.createElement('p');
        entry.className = `login-note ${type}`;
        entry.textContent = message;
        notificationArea.prepend(entry);
        while (notificationArea.children.length > 4) notificationArea.lastElementChild.remove();
    }

    function showProcessingAnimation(mode) {
        document.querySelector('.login-processing')?.remove();
        const indicator = document.createElement('div');
        indicator.className = `login-processing ${mode}`;
        indicator.setAttribute('role', 'status');
        indicator.innerHTML = mode === 'sync'
            ? '<span class="processing-icon"></span><span>Working... the page is temporarily paused.</span>'
            : '<span class="processing-icon"></span><span>Checking in the background...</span>';
        notificationArea.prepend(indicator);
    }

    function stopProcessingAnimation() {
        document.querySelector('.login-processing')?.remove();
    }

    notificationCenter.subscribe('login:attempt', detail => {
        notify(`Validating credentials for ${detail.email}...`, 'info');
    });
    notificationCenter.subscribe('login:attempt', detail => {
        console.log('[login:attempt] Login event received', detail);
    });
    notificationCenter.subscribe('login:attempt', detail => {
        panel.dataset.lastLoginAttempt = detail.timestamp;
        console.log('[login:attempt] Audit status:', detail.status, 'at', detail.timestamp);
    });
    notificationCenter.subscribe('login:success', detail => notify(detail.message || 'Login successful.', 'success'));
    notificationCenter.subscribe('login:failed', detail => notify(detail.message || 'Login failed.', 'error'));

    // Event propagation demonstration: capture -> button -> bubble.
    panel.addEventListener('click', event => {
        if (!button.contains(event.target)) return;
        notify('Container capture listener ran first.', 'info');
    }, true);
    panel.addEventListener('click', event => {
        if (!button.contains(event.target)) return;
        notify('Container bubble listener ran after the button.', 'info');
    });

    passwordInput.addEventListener('focus', () => passwordHint.hidden = false);
    passwordInput.addEventListener('blur', () => passwordHint.hidden = true);
    passwordInput.addEventListener('keydown', event => {
        if (event.key === 'Enter') {
            event.preventDefault();
            notify('Enter key detected; submitting the login form.', 'info');
            handleLogin(event);
        }
    });

    function pauseForThreeSeconds() {
        const end = Date.now() + 3000;
        while (Date.now() < end) { /* Intentionally blocks the UI for the synchronous demo. */ }
    }

    function sendLogin(data, originalText) {
        const xhr = new XMLHttpRequest();
        xhr.open('POST', 'login_process.php', true);
        xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
        xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');

        xhr.onreadystatechange = function() {
            if (xhr.readyState === 4) {
                stopProcessingAnimation();
                button.innerHTML = originalText;
                button.disabled = false;
                if (xhr.status === 200) {
                    try {
                        const response = JSON.parse(xhr.responseText);
                        if (response.success) {
                            notificationCenter.publish('login:success', { message: response.message });
                            showToast(response.message || 'Login successful! Redirecting...', 'success');
                            setTimeout(() => {
                                window.location.href = response.data.redirect;
                            }, 1000);
                        } else {
                            notificationCenter.publish('login:failed', { message: response.message });
                            showToast(response.message, 'error');
                        }
                    } catch(e) {
                        console.error('Parse error:', e);
                        notificationCenter.publish('login:failed', { message: 'The server returned an invalid response.' });
                    }
                } else {
                    notificationCenter.publish('login:failed', { message: 'Unable to contact the login server.' });
                }
            }
        };
        xhr.send(data);
    }

    function handleLogin(event) {
        event.preventDefault();
        if (!emailInput.value.trim() || !passwordInput.value) {
            notificationCenter.publish('login:failed', { message: 'Please fill in both email and password.' });
            return;
        }

        notificationCenter.publish('login:attempt', {
            email: emailInput.value.trim(),
            timestamp: new Date().toISOString(),
            status: 'validation_started'
        });
        const originalText = button.innerHTML;
        button.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Logging in...';
        button.disabled = true;

        const formData = new FormData(form);
        const data = new URLSearchParams(formData).toString();
        const mode = form.querySelector('input[name="validation_mode"]:checked').value;

        if (mode === 'sync') {
            notify('Synchronous validation: the page will freeze for 3 seconds.', 'info');
            showProcessingAnimation('sync');
            pauseForThreeSeconds();
            sendLogin(data, originalText);
        } else {
            notify('Asynchronous validation: you can still type while the request is queued.', 'info');
            showProcessingAnimation('async');
            setTimeout(() => sendLogin(data, originalText), 800);
        }
    }

    // The Login button is the event source. Enter submits the form through the same handler.
    button.addEventListener('click', handleLogin);
    form.addEventListener('submit', handleLogin);
    </script>
</body>
</html>
