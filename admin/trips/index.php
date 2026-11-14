<?php
// Display trips with their route and vehicle information.
require_once __DIR__ . '/../admin_helpers.php';
admin_require_login();
$adminPageTitle = 'Trips';
$adminActivePage = 'trips';
try {
    $trips = db()->query("SELECT t.id,t.departure_at,t.arrival_at,t.total_seats,t.booked_seats,t.fare,t.status,r.origin,r.destination,v.name AS vehicle_name FROM trips t JOIN routes r ON r.id=t.route_id LEFT JOIN vehicles v ON v.id=t.vehicle_id ORDER BY t.departure_at DESC")->fetchAll();
    $loadError = '';
} catch (PDOException $exception) {
    error_log('Admin trips list failed: ' . $exception->getMessage());
    $trips = array();
    $loadError = 'Trip information could not be loaded.';
}
require __DIR__ . '/../admin_header.php';
?>
<div class="toolbar">
    <div>
        <p class="eyebrow">Departures</p>
        <h1>Trip management</h1>
    </div><a class="btn" href="<?php echo e(url('admin/trips/edit.php')); ?>">Add trip</a>
</div>
<?php if ($loadError !== ''): ?><div class="alert alert-error"><?php echo e($loadError); ?></div><?php elseif (!$trips): ?><div class="empty-state panel">No trips have been added.</div><?php else: ?><div class="table-wrap panel">
        <table>
            <thead>
                <tr>
                    <th>Route</th>
                    <th>Departure</th>
                    <th>Vehicle</th>
                    <th>Seats</th>
                    <th>Fare</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($trips as $trip): ?><tr>
                        <td>
                            <?php echo e($trip['origin'] . ' → ' . $trip['destination']); ?>
                        </td>
                        <td>
                            <?php echo e($trip['departure_at']); ?>
                        </td>
                        <td>
                            <?php echo e($trip['vehicle_name'] ?? 'Not assigned'); ?>
                        </td>
                        <td>
                            <?php echo (int)$trip['booked_seats']; ?> / <?php echo (int)$trip['total_seats']; ?>
                        </td>
                        <td>
                            <?php echo number_format((float)$trip['fare']); ?> MMK
                        </td>
                        <td>
                            <?php echo e($trip['status']); ?>
                        </td>
                        <td>
                            <div class="admin-actions">
                            <a class="btn btn-ghost" href="<?php echo e(url('admin/trips/edit.php?id=' . (int)$trip['id'])); ?>">Edit</a>
                            <form method="post" action="<?php echo e(url('admin/trips/delete.php')); ?>" style="display:inline" data-confirm="Delete this trip? Related bookings will lose their trip link.">
                                <input type="hidden" name="csrf_token" value="<?php echo e(admin_csrf_token()); ?>">
                                <input type="hidden" name="id" value="<?php echo (int)$trip['id']; ?>">
                                <button class="btn btn-ghost" type="submit">Delete</button>
                            </form>
                            </div>
                        </td>
                    </tr><?php endforeach; ?></tbody>
        </table>
    </div><?php endif; ?>
<?php require __DIR__ . '/../admin_footer.php'; ?>