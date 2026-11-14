<?php
// Delete a route only after validating the POST request and CSRF token.
require_once __DIR__ . '/../admin_helpers.php';
admin_require_login();
if (!is_post() || !admin_csrf_valid()) {
    admin_flash_set('error', 'Invalid request. Please try again.');
    admin_redirect('admin/routes/index.php');
}
$id = (int) ($_POST['id'] ?? 0);
try {
    $stmt = db()->prepare('DELETE FROM routes WHERE id = ?');
    $stmt->execute(array($id));
    admin_flash_set($stmt->rowCount() ? 'success' : 'error', $stmt->rowCount() ? 'Route deleted.' : 'Route was not found or is being used by a trip.');
} catch (PDOException $exception) {
    error_log('Admin route delete failed: ' . $exception->getMessage());
    admin_flash_set('error', 'This route cannot be deleted while a trip or booking uses it.');
}
admin_redirect('admin/routes/index.php');
