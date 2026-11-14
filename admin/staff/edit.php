<?php
// Create an account or update its username, email, position, or password.
require_once __DIR__ . '/../admin_helpers.php';
admin_require_login();

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$isEdit = $id > 0;
if ($isEdit) {
    admin_require_admin();
}
$errors = array();
$account = array('username' => '', 'email' => '', 'position' => 'Staff');
if ($isEdit) {
    $stmt = db()->prepare('SELECT id, username, email, position FROM admins WHERE id = ? LIMIT 1');
    $stmt->execute(array($id));
    $account = $stmt->fetch() ?: null;
    if (!$account) {
        admin_flash_set('error', 'Account not found.');
        admin_redirect('admin/staff/index.php');
    }
}

if (is_post()) {
    if (!admin_csrf_valid()) {
        $errors[] = 'This form expired. Please try again.';
    }
    $account = array_merge($account, $_POST);
    $username = trim((string)($_POST['username'] ?? ''));
    $email = trim((string)($_POST['email'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $role = admin_is_admin() ? (string)($_POST['role'] ?? '') : 'staff';
    $account['position'] = $role === 'admin' ? 'System Administrator' : 'Staff';

    if ($username === '' || strlen($username) > 50) {
        $errors[] = 'Username is required and must be at most 50 characters.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) {
        $errors[] = 'Enter a valid email address (maximum 150 characters).';
    }
    if (!in_array($role, array('admin', 'staff'), true)) {
        $errors[] = 'Choose a valid account position.';
    }
    if (!$isEdit && strlen($password) < 8) {
        $errors[] = 'New account passwords must contain at least 8 characters.';
    }
    if ($isEdit && $password !== '' && strlen($password) < 8) {
        $errors[] = 'A new password must contain at least 8 characters.';
    }

    // Prevent removing the administrator role from the last administrator.
    if ($isEdit && $id === (int)$_SESSION['admin_id'] && $role !== 'admin') {
        $adminCount = (int)db()->query("SELECT COUNT(*) FROM admins WHERE LOWER(TRIM(position)) IN ('admin','administrator','system administrator')")->fetchColumn();
        if ($adminCount <= 1) {
            $errors[] = 'The last administrator cannot be changed to staff.';
        }
    }

    if (!$errors) {
        try {
            $position = $role === 'admin' ? 'System Administrator' : 'Staff';
            if ($isEdit) {
                if ($password !== '') {
                    $stmt = db()->prepare('UPDATE admins SET username=?, email=?, position=?, password_hash=? WHERE id=?');
                    $stmt->execute(array($username, $email, $position, password_hash($password, PASSWORD_DEFAULT), $id));
                } else {
                    $stmt = db()->prepare('UPDATE admins SET username=?, email=?, position=? WHERE id=?');
                    $stmt->execute(array($username, $email, $position, $id));
                }
                if ($id === (int)$_SESSION['admin_id']) {
                    $_SESSION['admin_name'] = $username;
                    $_SESSION['admin_role'] = $role;
                }
            } else {
                $stmt = db()->prepare('INSERT INTO admins (username, email, password_hash, position) VALUES (?, ?, ?, ?)');
                $stmt->execute(array($username, $email, password_hash($password, PASSWORD_DEFAULT), $position));
            }
            admin_flash_set('success', $isEdit ? 'Account updated.' : 'Account created.');
            admin_redirect('admin/staff/index.php');
        } catch (PDOException $exception) {
            error_log('Staff account save failed: ' . $exception->getMessage());
            $errors[] = 'Account could not be saved. The username may already be in use.';
        }
    }
}

$selectedRole = admin_role_for_position((string)($account['position'] ?? ''));
$adminPageTitle = $isEdit ? 'Edit account' : 'Add account';
$adminActivePage = 'staff';
require __DIR__ . '/../admin_header.php';
?>
<div class="toolbar">
    <div>
        <p class="eyebrow">Access control</p>
        <h1><?php echo $isEdit ? 'Edit account' : 'Add account'; ?></h1>
    </div>
    <a class="btn btn-ghost" href="<?php echo e(url('admin/staff/index.php')); ?>">Back</a>
</div>
<?php if ($errors): ?><div class="alert alert-error">
        <ul>
            <?php foreach ($errors as $error): ?>
                <li><?php echo e($error); ?>
                </li><?php endforeach; ?>
        </ul>
    </div><?php endif; ?>
<form class="panel form" method="post" data-confirm="Save this account?"><input type="hidden" name="csrf_token" value="<?php echo e(admin_csrf_token()); ?>"><input type="hidden" name="id" value="<?php echo $id; ?>">
    <div class="form-row">
        <div>
            <label for="username">Username</label>
            <input id="username" name="username" maxlength="50" required value="<?php echo e($account['username']); ?>">
        </div>
        <div>
            <label for="email">Email</label>
            <input id="email" name="email" type="email" maxlength="150" required value="<?php echo e($account['email']); ?>">
        </div>
    </div>
    <div>
        <label for="role">Position</label><?php if (admin_is_admin()): ?>
            <select id="role" name="role">
                <option value="staff"
                    <?php echo $selectedRole === 'staff' ? ' selected' : ''; ?>>
                    Staff
                </option>
                <option value="admin"
                    <?php echo $selectedRole === 'admin' ? ' selected' : ''; ?>>
                    Admin
                </option>
            </select>
        <?php else: ?>
            <input id="role" type="text" value="Staff" readonly><input type="hidden" name="role" value="staff">
            <p class="muted">
                Staff accounts cannot create or assign administrator access.
            </p>
        <?php endif; ?>
    </div>
    <div>
        <label for="password">
            Password
            <?php echo $isEdit ? ' (leave blank to keep current password)' : ''; ?>
        </label>
        <input id="password" name="password" type="password" minlength="8"
            <?php echo $isEdit ? '' : 'required'; ?> autocomplete="new-password">
    </div>
    <button class="btn" type="submit">Save account</button>
</form>
<?php require __DIR__ . '/../admin_footer.php'; ?>