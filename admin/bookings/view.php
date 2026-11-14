<?php
// Load the selected booking details.
require_once __DIR__ . '/../admin_helpers.php';
admin_require_login();

$adminPageTitle = 'Booking details';
$adminActivePage = 'bookings';
$id = (int) ($_GET['id'] ?? 0);
$booking = null;
$loadError = '';

if ($id < 1) {
    admin_flash_set('error', 'Booking was not found.');
    admin_redirect('admin/bookings/index.php');
}

try {
    $stmt = db()->prepare(
        "SELECT b.*, r.name AS route_name, r.origin, r.destination,
                t.departure_at, t.arrival_at, t.fare,
                v.name AS vehicle_name, v.model AS vehicle_model
         FROM bookings b
         LEFT JOIN routes r ON r.id = b.route_id
         LEFT JOIN trips t ON t.id = b.trip_id
         LEFT JOIN vehicles v ON v.id = b.vehicle_id
         WHERE b.id = ?
         LIMIT 1"
    );
    $stmt->execute(array($id));
    $booking = $stmt->fetch() ?: null;
} catch (PDOException $exception) {
    error_log('Admin booking detail failed: ' . $exception->getMessage());
    $loadError = 'Booking information could not be loaded right now.';
}

if (!$booking && $loadError === '') {
    admin_flash_set('error', 'Booking was not found.');
    admin_redirect('admin/bookings/index.php');
}

require __DIR__ . '/../admin_header.php';
?>
<div class="toolbar">
    <div>
        <p class="eyebrow">Booking request</p>
        <h1>Booking details</h1>
    </div>
    <div>
        <a class="btn btn-ghost" href="<?php echo e(url('admin/bookings/edit.php?id=' . $id)); ?>">Edit booking</a>
        <a class="btn btn-ghost" href="<?php echo e(url('admin/bookings/index.php')); ?>">Back to bookings</a>
    </div>
</div>

<?php if ($loadError !== ''): ?>
    <div class="alert alert-error" role="alert"><?php echo e($loadError); ?></div>
<?php else: ?>
    <div class="grid-2">
        <article class="card">
            <p class="eyebrow">Reference</p>
            <h2><?php echo e($booking['booking_ref']); ?></h2>
            <p>
                Status:
                <span class="badge"><?php echo e($booking['status']); ?>
                </span>
            </p>
            <p>Type:
                <?php echo e(str_replace('_', ' ', $booking['booking_type'])); ?>
            </p>
            <p>
                Customer: <?php echo e($booking['customer_name']); ?>
            </p>
            <p>
                Email: <?php echo e($booking['customer_email']); ?>
            </p>
            <p>
                Phone: <?php echo e($booking['customer_phone']); ?>
            </p>
        </article>
        <article class="card">
            <h2>Travel details</h2>
            <?php if ($booking['booking_type'] === 'shared_seat'): ?>
                <p>
                    <?php echo e($booking['origin'] ?? ''); ?> → <?php echo e($booking['destination'] ?? ''); ?>
                </p>
                <p>
                    Route: <?php echo e($booking['route_name'] ?? ''); ?></p>
                <p>Departure: <?php echo e($booking['departure_at'] ?? $booking['travel_date']); ?>
                </p>
                <p>
                    Seats: <?php echo (int) $booking['seats']; ?>
                </p>
                <p>
                    Fare per seat: <?php echo number_format((float) ($booking['fare'] ?? 0)); ?> MMK
                </p>
            <?php else: ?>
                <p>
                    Vehicle: <?php echo e($booking['vehicle_name'] ?? ''); ?>
                </p>
                <p>
                    Model: <?php echo e($booking['vehicle_model'] ?? ''); ?>
                </p>
                <p>
                    Start date: <?php echo e($booking['travel_date']); ?>
                </p>
                <p>
                    Departure time: <?php echo e($booking['departure_time'] ? date('H:i', strtotime($booking['departure_time'])) : 'Not set'); ?>
                </p>
                <p>
                    End date: <?php echo e($booking['rental_end_date'] ?? ''); ?>
                </p>
            <?php endif; ?>
            <p>
                Pickup: <?php echo e($booking['pickup_location'] ?? 'Not provided'); ?>
            </p>
            <p>
                Drop-off: <?php echo e($booking['dropoff_location'] ?? 'Not provided'); ?>
            </p>
            <p>N
                otes: <?php echo e($booking['notes'] ?? 'None'); ?>
            </p>
        </article>
    </div>

    <?php if (!in_array($booking['status'], array('cancelled', 'completed'), true)): ?>
        <!-- Ask for confirmation before changing the booking status. -->
        <form class="panel form spaced" method="post" action="<?php echo e(url('admin/bookings/update_status.php')); ?>" data-confirm="Update this booking status?">
            <input type="hidden" name="csrf_token" value="<?php echo e(admin_csrf_token()); ?>">
            <input type="hidden" name="id" value="<?php echo (int) $booking['id']; ?>">
            <label for="status">Update status</label>
            <select id="status" name="status" required>
                <option value="pending" <?php echo $booking['status'] === 'pending' ? ' selected' : ''; ?>>Pending</option>
                <option value="confirmed" <?php echo $booking['status'] === 'confirmed' ? ' selected' : ''; ?>>Confirmed</option>
                <option value="cancelled">Canceled</option>
                <option value="completed">Completed</option>
            </select>
            <button class="btn" type="submit">Save status</button>
        </form>
    <?php endif; ?>
<?php endif; ?>
<?php require __DIR__ . '/../admin_footer.php'; ?>