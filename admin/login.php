<?php
// Load the session and database helpers before producing page output.
require_once __DIR__ . '/admin_helpers.php';

$error = '';
$username = '';

// Send signed-in users to the dashboard.
if (!empty($_SESSION['admin_id'])) {
    admin_redirect('admin/admin_index.php');
}

// Verify the account when the login form is submitted.
if (is_post()) {
    $usernameInput = $_POST['username'] ?? '';
    $passwordInput = $_POST['password'] ?? '';
    $token = $_POST['csrf_token'] ?? '';

    $username = is_string($usernameInput) ? trim($usernameInput) : '';
    $password = is_string($passwordInput) ? $passwordInput : '';

    if (!is_string($token) || !hash_equals(admin_csrf_token(), $token)) {
        $error = 'This form expired. Please try again.';
    } elseif ($username === '' || $password === '') {
        $error = 'Please enter your username and password.';
    } else {
        try {
            $stmt = db()->prepare('SELECT id, username, password_hash, position FROM admins WHERE username = ? LIMIT 1');
            $stmt->execute(array($username));
            $admin = $stmt->fetch();

            if ($admin && password_verify($password, $admin['password_hash'])) {
                session_regenerate_id(true);
                $_SESSION['admin_id'] = (int) $admin['id'];
                $_SESSION['admin_name'] = $admin['username'];
                $_SESSION['admin_role'] = admin_role_for_position((string) $admin['position']);
                admin_redirect('admin/admin_index.php');
            }

            $error = 'Username or password is incorrect.';
        } catch (PDOException $exception) {
            error_log('Admin login failed: ' . $exception->getMessage());
            $error = 'Admin login is unavailable right now.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin sign in | Green EV</title>
    <?php include __DIR__ . '/../components/link.php'; ?>
</head>
<body>
    <main class="login-wrap">
        <div class="login-card panel">
            <p class="eyebrow">Green EV Admin</p>
            <h1>Admin sign in</h1>
            <p class="muted">Admin and staff sign in to access the Green EV management system.</p>

            <?php if ($error !== ''): ?>
                <div class="alert alert-error" role="alert"><?php echo e($error); ?></div>
            <?php endif; ?>

            <form class="form" method="post" action="" autocomplete="on">
                <input type="hidden" name="csrf_token" value="<?php echo e(admin_csrf_token()); ?>">
                <div>
                    <label for="username">Username</label>
                    <input id="username" name="username" type="text" maxlength="50" required value="<?php echo e($username); ?>" autocomplete="username">
                </div>
                <div>
                    <label for="password">Password</label>
                    <input id="password" name="password" type="password" required autocomplete="current-password">
                </div>
                <div>
                    <button class="btn" type="submit">Sign in</button>
                    <a class="btn btn-ghost" href="<?php echo e(url('index.php')); ?>">Back to site</a>
                </div>
            </form>
        </div>
    </main>
</body>
</html>
