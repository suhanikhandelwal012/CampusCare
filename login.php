<?php
/**
 * File: login.php
 * Purpose: Clean, unified CampusCare Sign In page preserving secure bcrypt verification,
 *          CSRF validation, rate limiting, and automatic role-based redirection.
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

if (!empty($_SESSION['user_id']) && !empty($_SESSION['role'])) {
    redirect(role_dashboard_path($_SESSION['role']));
}

// Local college presentation demo autofill (strictly isolated to localhost; disable DEMO_AUTOFILL_ENABLED before public hosting)
$hostOnly = strtolower(explode(':', (string)($_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? ''))[0]);
$enableDemoAutofill = defined('DEMO_AUTOFILL_ENABLED')
    && DEMO_AUTOFILL_ENABLED === true
    && in_array($hostOnly, ['localhost', '127.0.0.1', '::1'], true);

$demoFile = __DIR__ . '/config/demo_accounts.php';
$demoAccounts = ($enableDemoAutofill && is_file($demoFile)) ? require $demoFile : [];
if (empty($demoAccounts)) {
    $enableDemoAutofill = false;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $email = trim((string)($_POST['email'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $ipAddress = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';

    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
        $error = 'Please enter a valid email address and password.';
    } else {
        $pdo = get_db('auth');

        // SQL: Count recent failed login attempts within lockout window
        $lockStmt = $pdo->prepare(
            'SELECT COUNT(*) FROM Login_Attempts
             WHERE email = ? AND success = 0
               AND attempted_at >= (NOW() - INTERVAL ? MINUTE)'
        );
        $lockStmt->execute([$email, LOGIN_LOCKOUT_MINUTES]);
        $recentFailures = (int)$lockStmt->fetchColumn();

        if ($recentFailures >= MAX_LOGIN_ATTEMPTS) {
            $error = 'Too many failed login attempts. Please wait ' . LOGIN_LOCKOUT_MINUTES . ' minutes before trying again.';
        } else {
            // SQL: Fetch user account by unique email
            $stmt = $pdo->prepare(
                'SELECT user_id, email, password_hash, role, full_name, is_active
                 FROM Users
                 WHERE email = ?
                 LIMIT 1'
            );
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            $loginOk = $user && (int)$user['is_active'] === 1 && password_verify($password, $user['password_hash']);

            // SQL: Record login attempt in Login_Attempts
            $attemptStmt = $pdo->prepare(
                'INSERT INTO Login_Attempts (email, ip_address, success) VALUES (?, ?, ?)'
            );
            $attemptStmt->execute([$email, $ipAddress, $loginOk ? 1 : 0]);

            if ($loginOk) {
                session_regenerate_id(true);
                $_SESSION['user_id'] = (int)$user['user_id'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['full_name'] = $user['full_name'];
                $_SESSION['email'] = $user['email'];
                $_SESSION['last_activity'] = time();

                log_audit($pdo, (int)$user['user_id'], $user['role'], 'LOGIN_SUCCESS', 'Users', $user['user_id'], 'User logged into portal');
                set_flash('success', 'Welcome back, ' . $user['full_name'] . '!');
                redirect(role_dashboard_path($user['role']));
            } else {
                if ($user && (int)$user['is_active'] === 0) {
                    $error = 'Your account is deactivated. Please contact the administrator.';
                } else {
                    $remaining = max(0, MAX_LOGIN_ATTEMPTS - ($recentFailures + 1));
                    $error = 'Invalid email or password. Remaining attempts before lockout: ' . $remaining . '.';
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign In — CampusCare</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= e(base_url('assets/css/style.css')) ?>" rel="stylesheet">
</head>
<body class="login-shell d-flex align-items-center py-5">
<div class="container">
    <div class="row justify-content-center">
        <div class="col-sm-10 col-md-7 col-lg-5 col-xl-4">
            <div class="mb-3">
                <a href="<?= e(base_url('index.php')) ?>" class="text-decoration-none small fw-semibold text-navy">
                    <i class="bi bi-arrow-left me-1"></i>Back to Home
                </a>
            </div>

            <div class="card login-card bg-white">
                <div class="card-body p-4 p-sm-5">
                    <div class="text-center mb-4">
                        <div class="d-inline-flex align-items-center justify-content-center rounded-3 mb-3"
                             style="width: 52px; height: 52px; background-color: var(--cc-navy); color: #5eead4; font-size: 1.5rem;">
                            <i class="bi bi-mortarboard-fill"></i>
                        </div>
                        <div class="fw-bold text-navy fs-4">CampusCare</div>
                        <h1 class="h4 fw-bold mt-2 mb-1">Sign In</h1>
                        <p class="text-muted small mb-0">Enter your email and password.</p>
                    </div>

                    <?php foreach (get_flashes() as $flash): ?>
                        <div class="alert alert-<?= e($flash['type']) ?> small"><?= e($flash['message']) ?></div>
                    <?php endforeach; ?>

                    <?php if ($error !== ''): ?>
                        <div class="alert alert-danger small"><?= e($error) ?></div>
                    <?php endif; ?>

                    <form method="post" action="<?= e(base_url('login.php')) ?>">
                        <?= csrf_field() ?>
                        <div class="mb-3 position-relative" id="emailFieldWrapper">
                            <label for="email" class="form-label small fw-semibold text-navy">Email Address</label>
                            <input type="email"
                                   class="form-control"
                                   id="email"
                                   name="email"
                                   autocomplete="email"
                                   required
                                   value="<?= e($_POST['email'] ?? '') ?>"
                                   placeholder="Enter your email address">
                            <?php if ($enableDemoAutofill): ?>
                                <div class="dropdown-menu w-100 shadow-sm mt-1 py-1" id="demoEmailDropdown" style="max-height: 240px; overflow-y: auto;"></div>
                            <?php endif; ?>
                        </div>

                        <div class="mb-4">
                            <label for="password" class="form-label small fw-semibold text-navy">Password</label>
                            <div class="input-group">
                                <input type="password"
                                       class="form-control"
                                       id="password"
                                       name="password"
                                       autocomplete="current-password"
                                       required
                                       placeholder="Enter your password">
                                <button class="btn btn-outline-secondary"
                                        type="button"
                                        id="togglePassword"
                                        aria-label="Show or hide password">
                                    <i class="bi bi-eye" id="togglePasswordIcon"></i>
                                </button>
                            </div>
                        </div>

                        <button type="submit" class="btn w-100 py-2 fw-semibold text-white" style="background-color: var(--cc-navy);">
                            <i class="bi bi-box-arrow-in-right me-1"></i> Sign In
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.getElementById('togglePassword').addEventListener('click', function () {
    const pwd = document.getElementById('password');
    const icon = document.getElementById('togglePasswordIcon');
    if (pwd.type === 'password') {
        pwd.type = 'text';
        icon.className = 'bi bi-eye-slash';
    } else {
        pwd.type = 'password';
        icon.className = 'bi bi-eye';
    }
});

<?php if ($enableDemoAutofill): ?>
(function () {
    // Local presentation demo accounts (disabled automatically outside localhost)
    const demoAccounts = <?= json_encode($demoAccounts, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    const emailInput = document.getElementById('email');
    const passwordInput = document.getElementById('password');
    const dropdown = document.getElementById('demoEmailDropdown');
    const wrapper = document.getElementById('emailFieldWrapper');
    if (!emailInput || !passwordInput || !dropdown || !wrapper) return;

    let wasAutoFilled = false;

    function selectDemoAccount(acc) {
        emailInput.value = acc.email;
        passwordInput.value = acc.password;
        wasAutoFilled = true;
        dropdown.classList.remove('show');
    }

    function renderDropdown(filterText) {
        const query = (filterText || '').trim().toLowerCase();
        const matches = demoAccounts.filter(function (acc) {
            return query === '' ||
                acc.email.toLowerCase().includes(query) ||
                acc.label.toLowerCase().includes(query);
        });

        dropdown.innerHTML = '';
        if (matches.length === 0) {
            dropdown.classList.remove('show');
            return;
        }

        matches.forEach(function (acc) {
            const item = document.createElement('button');
            item.type = 'button';
            item.className = 'dropdown-item d-flex justify-content-between align-items-center py-2 px-3 small';
            item.setAttribute('data-demo-email', acc.email);

            const emailSpan = document.createElement('span');
            emailSpan.className = 'fw-semibold text-navy';
            emailSpan.textContent = acc.email;

            const roleSpan = document.createElement('span');
            roleSpan.className = 'text-muted ms-2';
            roleSpan.style.fontSize = '0.76rem';
            roleSpan.textContent = acc.label;

            item.appendChild(emailSpan);
            item.appendChild(roleSpan);
            item.addEventListener('click', function () {
                selectDemoAccount(acc);
            });
            dropdown.appendChild(item);
        });

        dropdown.classList.add('show');
    }

    emailInput.addEventListener('focus', function () {
        renderDropdown(emailInput.value);
    });

    emailInput.addEventListener('click', function () {
        renderDropdown(emailInput.value);
    });

    emailInput.addEventListener('input', function () {
        const current = emailInput.value.trim().toLowerCase();
        const exactMatch = demoAccounts.find(function (acc) {
            return acc.email.toLowerCase() === current;
        });

        if (exactMatch) {
            passwordInput.value = exactMatch.password;
            wasAutoFilled = true;
        } else if (wasAutoFilled) {
            passwordInput.value = '';
            wasAutoFilled = false;
        }

        renderDropdown(emailInput.value);
    });

    document.addEventListener('click', function (evt) {
        if (!wrapper.contains(evt.target)) {
            dropdown.classList.remove('show');
        }
    });
})();
<?php endif; ?>
</script>
</body>
</html>
