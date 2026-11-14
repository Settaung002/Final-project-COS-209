<?php
// Clear the admin session and sign the user out.
require_once __DIR__ . '/admin_helpers.php';

unset($_SESSION['admin_id'], $_SESSION['admin_name'], $_SESSION['admin_role'], $_SESSION['admin_csrf_token']);
session_regenerate_id(true);
admin_flash_set('success', 'You have been signed out.');
admin_redirect('admin/login.php');
