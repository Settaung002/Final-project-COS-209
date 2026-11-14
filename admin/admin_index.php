<?php
// Check the signed-in admin account and prepare the dashboard.
require_once __DIR__ . '/admin_helpers.php';
admin_require_login();

$adminPageTitle = 'Dashboard';
$adminActivePage = 'dashboard';
$loadError = '';
$stats = array(
    'pending' => 0,
    'confirmed' => 0,
    'total' => 0,
    'cancelled' => 0,
    'completed' => 0,
    'routes' => 0,
    'vehicles' => 0,
    'trips' => 0,
    'shared' => 0,
    'rental' => 0,
);
$recentBookings = array();

// Load dashboard counts and recent bookings from the database.
try {
    $pdo = db();
    $queries = array(
        'pending' => "SELECT COUNT(*) FROM bookings WHERE status = 'pending'",
        'confirmed' => "SELECT COUNT(*) FROM bookings WHERE status = 'confirmed'",
        'total' => 'SELECT COUNT(*) FROM bookings',
        'cancelled' => "SELECT COUNT(*) FROM bookings WHERE status = 'cancelled'",
        'completed' => "SELECT COUNT(*) FROM bookings WHERE status = 'completed'",
        'routes' => "SELECT COUNT(*) FROM routes WHERE status = 'active'",
        'vehicles' => "SELECT COUNT(*) FROM vehicles WHERE status = 'available'",
        'trips' => "SELECT COUNT(*) FROM trips WHERE status = 'scheduled' AND departure_at >= NOW()",
        'shared' => "SELECT COUNT(*) FROM bookings WHERE booking_type = 'shared_seat'",
        'rental' => "SELECT COUNT(*) FROM bookings WHERE booking_type = 'private_rental'",
    );

    foreach ($queries as $key => $sql) {
        $stats[$key] = (int) $pdo->query($sql)->fetchColumn();
    }

    $recentSql = "SELECT b.id, b.booking_ref, b.customer_name, b.booking_type,
                         b.travel_date, b.rental_end_date, b.seats, b.status,
                         r.origin, r.destination, v.name AS vehicle_name
                  FROM bookings b
                  LEFT JOIN routes r ON r.id = b.route_id
                  LEFT JOIN vehicles v ON v.id = b.vehicle_id
                  ORDER BY b.created_at DESC
                  LIMIT 8";
    $recentBookings = $pdo->query($recentSql)->fetchAll();
} catch (PDOException $exception) {
    error_log('Admin dashboard query failed: ' . $exception->getMessage());
    $loadError = 'Dashboard information could not be loaded right now.';
}

require __DIR__ . '/admin_header.php';
?>
<div class="toolbar">
    <div>
        <p class="eyebrow">Overview</p>
        <h1>Dashboard</h1>
        <p class="muted">Signed in as <?php echo e($_SESSION['admin_name'] ?? 'Admin'); ?>.</p>
    </div>
    <a class="btn" href="<?php echo e(url('admin/bookings/index.php?status=pending')); ?>">Review pending</a>
</div>

<?php if ($loadError !== ''): ?>
    <div class="alert alert-error" role="alert"><?php echo e($loadError); ?></div>
<?php else: ?>
    <!-- Booking summary counts -->
    <div class="stat-row">
        <div class="stat">
            <b><?php echo $stats['pending']; ?>
            </b> Pending requests
        </div>
        <div class="stat">
            <b><?php echo $stats['confirmed']; ?>
            </b> Confirmed
        </div>
        <div class="stat">
            <b>
                <?php echo $stats['total']; ?>
            </b>
            Total bookings
        </div>
    </div>

    <!-- Route, trip, vehicle, and shortcut information -->
    <div class="grid-2">
        <article class="card">
            <h2>Operations</h2>
            <p>
                <?php echo $stats['routes']; ?> active routes · <?php echo $stats['trips']; ?> upcoming trips
            </p>
            <p>
                <?php echo $stats['vehicles']; ?> vehicles available
            </p>
            <p>
                <?php echo $stats['shared']; ?> shared-seat · <?php echo $stats['rental']; ?> private rental
            </p>
            <p>
                <?php echo $stats['cancelled']; ?> cancelled · <?php echo $stats['completed']; ?> completed
            </p>
        </article>
        <article class="card">
            <h2>Shortcuts</h2>
            <p>
                <a class="btn" href="<?php echo e(url('admin/bookings/index.php')); ?>">Manage bookings</a>
            </p>
            <p>
                <a class="btn btn-ghost" href="<?php echo e(url('admin/routes/index.php')); ?>">Routes</a>
            </p>
            <p>
                <a class="btn btn-ghost" href="<?php echo e(url('admin/trips/index.php')); ?>">Trips</a>
            </p>
            <p>
                <a class="btn btn-ghost" href="<?php echo e(url('admin/vehicles/index.php')); ?>">Vehicles</a>
            </p>
        </article>
    </div>

    <!-- Recent bookings loaded from the database -->
    <div class="section-head spaced">
        <div>
            <p class="eyebrow">Inbox</p>
            <h2>Recent booking requests</h2>
        </div>
    </div>
    <?php if (empty($recentBookings)): ?>
        <p class="empty-state panel">No booking requests yet.</p>
    <?php else: ?>
        <div class="table-wrap panel">
            <table>
                <thead>
                    <tr>
                        <th>Reference</th>
                        <th>Customer</th>
                        <th>Type</th>
                        <th>Detail</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recentBookings as $booking): ?>
                        <tr>
                            <td>
                                <?php echo e($booking['booking_ref']); ?>
                            </td>
                            <td>
                                <?php echo e($booking['customer_name']); ?>
                            </td>
                            <td>
                                <?php echo e(str_replace('_', ' ', $booking['booking_type'])); ?>
                            </td>
                            <td>
                                <?php if ($booking['booking_type'] === 'shared_seat'): ?>
                                    <?php echo e($booking['origin'] ?? ''); ?> to <?php echo e($booking['destination'] ?? ''); ?>
                                    · <?php echo (int) $booking['seats']; ?> seat(s)
                                <?php else: ?>
                                    <?php echo e($booking['vehicle_name'] ?? 'Rental vehicle'); ?>
                                    · <?php echo e($booking['travel_date']); ?> to <?php echo e($booking['rental_end_date'] ?? ''); ?>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="badge"><?php echo e($booking['status']); ?></span>
                            </td>
                            <td>
                                <a class="btn btn-ghost" href="<?php echo e(url('admin/bookings/view.php?id=' . (int) $booking['id'])); ?>">Open</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
<?php endif; ?>

<?php require __DIR__ . '/admin_footer.php'; ?>