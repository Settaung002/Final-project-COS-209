<?php
// Load the session, request protection, and message helpers used by admin pages.
require_once __DIR__ . '/../include/dbconnection.php';
require_once __DIR__ . '/../include/function.php';
require_once __DIR__ . '/../include/booking_validation.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

// Redirect users who are not signed in to the login page.
function admin_require_login(): void
{
    if (empty($_SESSION['admin_id'])) {
        header('Location: ' . url('admin/login.php'));
        exit;
    }

    // Read the current account role on each request so permission changes take effect immediately.
    try {
        $stmt = db()->prepare('SELECT username, position FROM admins WHERE id = ? LIMIT 1');
        $stmt->execute(array((int) $_SESSION['admin_id']));
        $account = $stmt->fetch();
    } catch (PDOException $exception) {
        error_log('Admin account check failed: ' . $exception->getMessage());
        $account = false;
    }

    if (!$account) {
        unset($_SESSION['admin_id'], $_SESSION['admin_name'], $_SESSION['admin_role']);
        header('Location: ' . url('admin/login.php'));
        exit;
    }

    $_SESSION['admin_name'] = $account['username'];
    $_SESSION['admin_role'] = admin_role_for_position((string) $account['position']);
}

// Map the database position to one of the two supported access levels.
function admin_role_for_position(string $position): string
{
    $position = strtolower(trim($position));

    return in_array($position, array('admin', 'administrator', 'system administrator'), true)
        ? 'admin'
        : 'staff';
}

// Return true only for accounts whose position identifies them as administrators.
function admin_is_admin(): bool
{
    return ($_SESSION['admin_role'] ?? '') === 'admin';
}

// Block staff accounts from update and delete actions.
function admin_require_admin(): void
{
    if (!admin_is_admin()) {
        admin_flash_set('error', 'Only administrators can edit or delete admin accounts.');
        admin_redirect('admin/admin_index.php');
    }
}

// Remove an image only when it is inside the project's images folder.
function admin_remove_vehicle_image(string $relativePath): void
{
    $relativePath = str_replace('\\', '/', trim($relativePath));
    $fileName = '';

    if (strpos($relativePath, 'images/') === 0 || strpos($relativePath, 'uploads/vehicles/') === 0) {
        $fileName = basename($relativePath);
    } elseif (preg_match('/^image([A-Za-z0-9_-]+\.(?:jpg|jpeg|png|webp))$/i', $relativePath, $matches)) {
        // Support the old image path format while using the images folder.
        $fileName = $matches[1];
    }

    if ($fileName === '' || !preg_match('/^[A-Za-z0-9_-]+\.(?:jpg|jpeg|png|webp)$/i', $fileName)) {
        return;
    }

    $imageRoot = realpath(dirname(__DIR__) . DIRECTORY_SEPARATOR . 'images');
    $imageFile = realpath(dirname(__DIR__) . DIRECTORY_SEPARATOR . 'images' . DIRECTORY_SEPARATOR . $fileName);
    if ($imageRoot !== false && $imageFile !== false
        && strpos($imageFile, $imageRoot . DIRECTORY_SEPARATOR) === 0 && is_file($imageFile)) {
        unlink($imageFile);
    }
}

// Create a CSRF token for admin forms.
function admin_csrf_token(): string
{
    if (empty($_SESSION['admin_csrf_token'])) {
        $_SESSION['admin_csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['admin_csrf_token'];
}

// Compare the submitted CSRF token with the session token.
function admin_csrf_valid(): bool
{
    $token = $_POST['csrf_token'] ?? '';

    return is_string($token)
        && isset($_SESSION['admin_csrf_token'])
        && hash_equals($_SESSION['admin_csrf_token'], $token);
}

// Save a one-time success or error message.
function admin_flash_set(string $type, string $message): void
{
    $_SESSION['admin_flash'] = array(
        'type' => $type,
        'message' => $message,
    );
}

// Read and remove the saved one-time message.
function admin_flash_get(): ?array
{
    $flash = $_SESSION['admin_flash'] ?? null;
    unset($_SESSION['admin_flash']);

    return is_array($flash) ? $flash : null;
}

// Redirect to the requested page and stop the current request.
function admin_redirect(string $path): void
{
    header('Location: ' . url($path));
    exit;
}
