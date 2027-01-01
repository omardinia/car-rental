<?php
/**
 * Admin Login Page
 *
 * Handles staff authentication. If already logged in, redirects to dashboard.
 * On POST, validates CSRF and credentials, then starts a secure session.
 * Now includes password visibility toggle.
 */

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/auth.php';

// If user is already logged in, redirect to admin home (or the requested page)
if (isLoggedIn()) {
    $redirect = $_GET['redirect'] ?? 'index.php';
    redirect($redirect);
}

$error = '';
$username = '';

// Process login form submission
if (isPost()) {
    // Verify CSRF token
    csrfCheck();

    $username = trim(post('username', ''));
    $password = post('password', '');

    if ($username === '' || $password === '') {
        $error = 'Please enter both username/email and password.';
    } else {
        // Attempt authentication
        if (login($username, $password)) {
            // Successful login – redirect to intended page (or dashboard)
            $redirect = $_GET['redirect'] ?? 'index.php';
            redirect($redirect);
        } else {
            $error = 'Invalid username/email or password, or your account is inactive.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login — <?php echo e(setting('company_name', 'Car Rental Management')); ?></title>
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Oxygen, Ubuntu, sans-serif;
            background: #0f172a; /* fallback */
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            padding: 1rem;
            position: relative;
        }
        /* Cinematic background image */
        body::before {
            content: '';
            position: fixed;
            top: 0; left: 0; right: 0; bottom: 0;
            background: url('<?php echo APP_URL; ?>/public/assets/images/login-bg.jpg') center/cover no-repeat;
            z-index: -1;
        }
        /* Dark overlay for readability */
        .overlay {
            position: fixed;
            top: 0; left: 0; right: 0; bottom: 0;
            background: linear-gradient(135deg, rgba(15,23,42,0.9) 0%, rgba(30,41,59,0.8) 100%);
            z-index: 0;
        }
        .login-container {
            position: relative;
            z-index: 1;
            background: #FFFFFF;
            padding: 2.5rem;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(23, 32, 42, 0.08);
            border: 1px solid #D9E0E7;
            width: 100%;
            max-width: 400px;
        }
        h1 {
            font-size: 1.5rem;
            margin-bottom: 0.5rem;
            color: #17202A;
            text-align: center;
        }
        .subtitle {
            text-align: center;
            color: #64748B;
            margin-bottom: 1.5rem;
            font-size: 0.9rem;
        }
        .error {
            background: rgba(220, 38, 38, 0.1);
            color: #DC2626;
            padding: 0.75rem 1rem;
            border-radius: 6px;
            margin-bottom: 1rem;
            font-size: 0.9rem;
            border: 1px solid #DC2626;
        }
        label {
            display: block;
            margin-bottom: 0.25rem;
            font-weight: 600;
            color: #17202A;
        }
        .input-wrapper {
            position: relative;
            margin-bottom: 1.25rem;
        }
        .input-wrapper input {
            width: 100%;
            padding: 0.75rem 2.5rem 0.75rem 0.75rem; /* extra right padding for icon */
            border: 1px solid #D9E0E7;
            border-radius: 8px;
            font-size: 1rem;
            transition: border-color 0.2s;
            background: #FFFFFF;
            color: #17202A;
        }
        .input-wrapper input:focus {
            outline: none;
            border-color: #0F766E;
            box-shadow: 0 0 0 3px rgba(15, 118, 110, 0.12);
        }
        .toggle-password {
            position: absolute;
            top: 50%;
            right: 0.75rem;
            transform: translateY(-50%);
            background: none;
            border: none;
            cursor: pointer;
            padding: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #64748B;
            transition: color 0.2s;
        }
        .toggle-password:hover {
            color: #17202A;
        }
        .toggle-password svg {
            width: 1.2rem;
            height: 1.2rem;
            stroke: currentColor;
            fill: none;
            stroke-width: 2;
            stroke-linecap: round;
            stroke-linejoin: round;
        }
        button[type="submit"] {
            width: 100%;
            padding: 0.75rem;
            background: #0F766E;
            color: #fff;
            border: none;
            border-radius: 8px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.2s;
        }
        button[type="submit"]:hover {
            background: #115E59;
        }
        .back-link {
            text-align: center;
            margin-top: 1rem;
            font-size: 0.85rem;
        }
        .back-link a {
            color: #0F766E;
            text-decoration: none;
        }
    </style>
</head>
<body>
    <div class="overlay"></div>
    <div class="login-container">
        <h1>Admin Login</h1>
        <p class="subtitle"><?php echo e(setting('company_name', 'Car Rental Management')); ?></p>

        <?php if ($error): ?>
            <div class="error"><?php echo e($error); ?></div>
        <?php endif; ?>

        <form method="POST" action="" novalidate>
            <?php echo csrfField(); ?>

            <label for="username">Username or Email</label>
            <div class="input-wrapper">
                <input type="text" id="username" name="username"
                       value="<?php echo e($username); ?>"
                       placeholder="admin or admin@carrental.local"
                       autocomplete="username"
                       required autofocus>
            </div>

            <label for="password">Password</label>
            <div class="input-wrapper">
                <input type="password" id="password" name="password"
                       placeholder="••••••••"
                       autocomplete="current-password"
                       required>
                <button type="button" class="toggle-password" onclick="togglePasswordVisibility()" aria-label="Toggle password visibility">
                    <!-- Eye icon -->
                    <svg id="eyeIcon" viewBox="0 0 24 24">
                        <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                        <circle cx="12" cy="12" r="3"/>
                    </svg>
                </button>
            </div>

            <button type="submit">Sign In</button>
        </form>

        <div class="back-link">
            <a href="<?php echo e(APP_URL); ?>/public/index.php">← Back to website</a>
        </div>
    </div>

    <script>
    function togglePasswordVisibility() {
        const pw = document.getElementById('password');
        const eye = document.getElementById('eyeIcon');
        if (pw.type === 'password') {
            pw.type = 'text';
            
            eye.innerHTML = `
                <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/>
                <line x1="1" y1="1" x2="23" y2="23"/>
            `;
        } else {
            pw.type = 'password';
            
            eye.innerHTML = `
                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                <circle cx="12" cy="12" r="3"/>
            `;
        }
    }
    </script>
</body>
</html>