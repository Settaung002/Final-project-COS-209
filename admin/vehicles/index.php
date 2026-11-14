<?php
// Display vehicles with their route and booking relationships.
require_once __DIR__ . '/../admin_helpers.php';
admin_require_login();
$adminPageTitle = 'Vehicles';
$adminActivePage = 'vehicles';
try {
    $vehicles = db()->query('SELECT v.id,v.name,v.model,v.vehicle_type,v.service_mode,v.registration_no,v.capacity,v.status,r.origin,r.destination FROM vehicles v LEFT JOIN routes r ON r.id=v.route_id ORDER BY v.id DESC')->fetchAll();
    $loadError = '';
} catch (PDOException $exception) {
    error_log('Admin vehicles list failed: ' . $exception->getMessage());
    $vehicles = array();
    $loadError = 'Vehicle information could not be loaded.';
}
require __DIR__ . '/../admin_header.php';
?>
<div class="toolbar">
    <div>
        <p class="eyebrow">Fleet</p>
        <h1>Vehicle management</h1>
    </div><a class="btn" href="<?php echo e(url('admin/vehicles/edit.php')); ?>">Add vehicle</a>
</div>
<?php if ($loadError !== ''): ?><div class="alert alert-error"><?php echo e($loadError); ?>
    </div>
<?php elseif (!$vehicles): ?>
    <p class="empty-state panel">No vehicles have been added.</p>
<?php else: ?>
    <div class="table-wrap panel">
        <table>
            <thead>
                <tr>
                    <th>Vehicle</th>
                    <th>Type / service</th>
                    <th>Registration</th>
                    <th>Capacity</th>
                    <th>Route</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($vehicles as $vehicle): ?><tr>
                        <td>
                            <?php echo e($vehicle['name']); ?>
                            <br>
                            <span class="meta"><?php echo e($vehicle['model']); ?>
                            </span>
                        </td>
                        <td>
                            <?php echo e(str_replace('_', ' ', $vehicle['vehicle_type'])); ?><br><?php echo e($vehicle['service_mode']); ?>
                        </td>
                        <td>
                            <?php echo e($vehicle['registration_no']); ?>
                        </td>
                        <td>
                            <?php echo (int)$vehicle['capacity']; ?>
                        </td>
                        <td>
                            <?php echo e(($vehicle['origin'] ?? '') . ' → ' . ($vehicle['destination'] ?? '')); ?>
                        </td>
                        <td>
                            <?php echo e($vehicle['status']); ?>
                        </td>
                        <td>
                            <div class="admin-actions">
                            <a class="btn btn-ghost" href="<?php echo e(url('admin/vehicles/edit.php?id=' . (int)$vehicle['id'])); ?>">Edit</a>
                            <form method="post" action="<?php echo e(url('admin/vehicles/delete.php')); ?>" style="display:inline" data-confirm="Delete this vehicle? Trips or bookings using it may lose their vehicle link.">
                                <input type="hidden" name="csrf_token" value="<?php echo e(admin_csrf_token()); ?>">
                                <input type="hidden" name="id" value="<?php echo (int)$vehicle['id']; ?>">
                                <button class="btn btn-ghost" type="submit">Delete</button>
                            </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
<?php require __DIR__ . '/../admin_footer.php'; ?>