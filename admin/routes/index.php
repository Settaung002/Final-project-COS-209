<?php
// Display routes with controls for editing and deleting them.
require_once __DIR__ . '/../admin_helpers.php';
admin_require_login();
$adminPageTitle = 'Routes';
$adminActivePage = 'routes';
try {
    $routes = db()->query('SELECT id, name, origin, destination, distance_km, duration_minutes, base_fare, status FROM routes ORDER BY id DESC')->fetchAll();
    $loadError = '';
} catch (PDOException $exception) {
    error_log('Admin routes list failed: ' . $exception->getMessage());
    $routes = array();
    $loadError = 'Route information could not be loaded.';
}
require __DIR__ . '/../admin_header.php';
?>
<div class="toolbar">
    <div>
        <p class="eyebrow">Operations</p>
        <h1>Route management</h1>
    </div>
    <a class="btn" href="<?php echo e(url('admin/routes/edit.php')); ?>">Add route</a>
</div>
<?php if ($loadError !== ''): ?>
    <p class="alert alert-error"><?php echo e($loadError); ?></p>
<?php elseif (!$routes): ?>
    <p class="empty-state panel">No routes have been added.

    </p><?php else: ?>
    <div class="table-wrap panel">
        <table>
            <thead>
                <tr>
                    <th>Route</th>
                    <th>Distance</th>
                    <th>Duration</th>
                    <th>Fare</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($routes as $route): ?><tr>
                        <td>
                            <?php echo e($route['name']); ?>
                            <br>
                            <span class="meta"><?php echo e($route['origin']); ?> → <?php echo e($route['destination']); ?>
                            </span>
                        </td>
                        <td>
                            <?php echo e($route['distance_km']); ?> km
                        </td>
                        <td>
                            <?php echo (int) $route['duration_minutes']; ?> min
                        </td>
                        <td>
                            <?php echo number_format((float) $route['base_fare']); ?> MMK
                        </td>
                        <td>
                            <?php echo e($route['status']); ?>
                        </td>
                        <td>
                            <div class="admin-actions">
                            <a class="btn btn-ghost" href="<?php echo e(url('admin/routes/edit.php?id=' . (int) $route['id'])); ?>">Edit</a>
                            <form method="post" action="<?php echo e(url('admin/routes/delete.php')); ?>" style="display:inline" data-confirm="Delete this route? Routes used by trips cannot be deleted.">
                                <input type="hidden" name="csrf_token" value="<?php echo e(admin_csrf_token()); ?>">
                                <input type="hidden" name="id" value="<?php echo (int) $route['id']; ?>">
                                <button class="btn btn-ghost" type="submit">Delete</button>
                            </form>
                            </div>
                        </td>
                    </tr><?php endforeach; ?>
            </tbody>
        </table>
    </div><?php endif; ?>
<?php require __DIR__ . '/../admin_footer.php'; ?>