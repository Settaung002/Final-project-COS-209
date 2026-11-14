<?php
// Delete an account only when an administrator confirms with a valid POST request.
require_once __DIR__ . '/../admin_helpers.php';
admin_require_login();
admin_require_admin();
if (!is_post() || !admin_csrf_valid()) {
    admin_flash_set('error', 'Invalid request. Please try again.');
    admin_redirect('admin/staff/index.php');
}

$id = (int)($_POST['id'] ?? 0);
if ($id < 1 || $id === (int)$_SESSION['admin_id']) {
    admin_flash_set('error', 'You cannot delete this account.');
    admin_redirect('admin/staff/index.php');
}
try {
    $stmt = db()->prepare("SELECT position FROM admins WHERE id = ? LIMIT 1");
    $stmt->execute(array($id));
    $position = $stmt->fetchColumn();
    if ($position === false) {
        admin_flash_set('error', 'Account not found.');
        admin_redirect('admin/staff/index.php');
    }
    if (admin_role_for_position((string)$position) === 'admin') {
        $adminCount = (int)db()->query("SELECT COUNT(*) FROM admins WHERE LOWER(TRIM(position)) IN ('admin','administrator','system administrator')")->fetchColumn();
        if ($adminCount <= 1) {
            admin_flash_set('error', 'The last administrator cannot be deleted.');
            admin_redirect('admin/staff/index.php');
        }
    }
    $delete = db()->prepare('DELETE FROM admins WHERE id = ?');
    $delete->execute(array($id));
    admin_flash_set('success', 'Account deleted.');
} catch (PDOException $exception) {
    error_log('Staff account delete failed: ' . $exception->getMessage());
    admin_flash_set('error', 'Account could not be deleted.');
}
admin_redirect('admin/staff/index.php');
