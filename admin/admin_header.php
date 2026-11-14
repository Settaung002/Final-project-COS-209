<?php
// Shared header and side navigation for admin pages.
$adminPageTitle = $adminPageTitle ?? 'Admin';
$adminActivePage = $adminActivePage ?? '';
$adminFlash = admin_flash_get();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo e($adminPageTitle); ?> | Green EV Admin</title>
    <link rel="icon" href="css/favicon.svg">
    <?php include __DIR__ . '/../components/link.php'; ?>
</head>
<body class="admin-body">
    <a class="skip-link" href="#main">Skip to content</a>
    <header class="admin-top">
        <div class="container header-bar">
            <a class="brand" href="<?php echo e(url('admin/admin_index.php')); ?>">
                <span class="brand-mark" aria-hidden="true">EV</span>
                <span class="brand-text"><strong>Green EV</strong><small>Admin console</small></span>
            </a>
            <div class="admin-user">
                <span><?php echo e($_SESSION['admin_name'] ?? 'Admin'); ?></span>
                <a class="btn btn-ghost" href="<?php echo e(url('admin/logout.php')); ?>">Log out</a>
            </div>
        </div>
    </header>
    <div class="admin-shell container">
        <nav class="admin-nav" aria-label="Admin">
            <a class="<?php echo $adminActivePage === 'dashboard' ? 'is-active' : ''; ?>" href="<?php echo e(url('admin/admin_index.php')); ?>">Dashboard</a>
            <a class="<?php echo $adminActivePage === 'bookings' ? 'is-active' : ''; ?>" href="<?php echo e(url('admin/bookings/index.php')); ?>">Bookings</a>
            <a class="<?php echo $adminActivePage === 'routes' ? 'is-active' : ''; ?>" href="<?php echo e(url('admin/routes/index.php')); ?>">Routes</a>
            <a class="<?php echo $adminActivePage === 'trips' ? 'is-active' : ''; ?>" href="<?php echo e(url('admin/trips/index.php')); ?>">Trips</a>
            <a class="<?php echo $adminActivePage === 'vehicles' ? 'is-active' : ''; ?>" href="<?php echo e(url('admin/vehicles/index.php')); ?>">Vehicles</a>
            <a class="<?php echo $adminActivePage === 'staff' ? 'is-active' : ''; ?>" href="<?php echo e(url('admin/staff/index.php')); ?>">Admin accounts</a>
            <a href="<?php echo e(url('index.php')); ?>">View public site</a>
        </nav>
        <main id="main" class="admin-main">
            <?php if ($adminFlash): ?>
                <div class="alert alert-<?php echo e($adminFlash['type']); ?>" role="status">
                    <?php echo e($adminFlash['message']); ?>
                </div>
            <?php endif; ?>
