<?php
// Delete a vehicle after confirming the request and remove its managed image.
require_once __DIR__ . '/../admin_helpers.php';
admin_require_login();

if (!is_post() || !admin_csrf_valid()) {
    admin_flash_set('error', 'Invalid request. Please try again.');
    admin_redirect('admin/vehicles/index.php');
}

$id = (int)($_POST['id'] ?? 0);
try {
    $find = db()->prepare('SELECT image_path FROM vehicles WHERE id = ? LIMIT 1');
    $find->execute(array($id));
    $imagePath = $find->fetchColumn();

    if ($imagePath === false) {
        admin_flash_set('error', 'Vehicle was not found.');
        admin_redirect('admin/vehicles/index.php');
    }

    $delete = db()->prepare('DELETE FROM vehicles WHERE id = ?');
    $delete->execute(array($id));
    admin_remove_vehicle_image((string)$imagePath);
    admin_flash_set('success', 'Vehicle deleted.');
} catch (PDOException $exception) {
    error_log('Admin vehicle delete failed: ' . $exception->getMessage());
    admin_flash_set('error', 'Vehicle could not be deleted. Check its trip and booking links.');
}
admin_redirect('admin/vehicles/index.php');
