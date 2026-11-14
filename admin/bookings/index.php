<?php
// Prepare the booking list and search filters.
require_once __DIR__ . '/../admin_helpers.php';
admin_require_login();

$adminPageTitle = 'Bookings';
$adminActivePage = 'bookings';
$statusOptions = array('all', 'pending', 'confirmed', 'cancelled', 'completed');
$typeOptions = array('all', 'shared_seat', 'private_rental');
$status = str_trim($_GET['status'] ?? 'all');
$type = str_trim($_GET['type'] ?? 'all');
$search = str_trim($_GET['q'] ?? '');
$bookings = array();
$loadError = '';

if (!in_array($status, $statusOptions, true)) {
    $status = 'all';
}
if (!in_array($type, $typeOptions, true)) {
    $type = 'all';
}

// Load bookings that match the selected filters.
try {
    $sql = "SELECT b.id, b.booking_ref, b.customer_name, b.customer_email,
                   b.booking_type, b.travel_date, b.departure_time, b.rental_end_date,
                   b.seats, b.status, b.created_at, t.departure_at,
                   r.origin, r.destination, v.name AS vehicle_name
            FROM bookings b
            LEFT JOIN routes r ON r.id = b.route_id
            LEFT JOIN trips t ON t.id = b.trip_id
            LEFT JOIN vehicles v ON v.id = b.vehicle_id
            WHERE 1 = 1";
    $params = array();

    if ($status !== 'all') {
        $sql .= ' AND b.status = :status';
        $params['status'] = $status;
    }
    if ($type !== 'all') {
        $sql .= ' AND b.booking_type = :booking_type';
        $params['booking_type'] = $type;
    }
    if ($search !== '') {
        $sql .= ' AND (b.booking_ref LIKE :ref OR b.customer_name LIKE :customer OR b.customer_email LIKE :email)';
        $params['ref'] = '%' . $search . '%';
        $params['customer'] = '%' . $search . '%';
        $params['email'] = '%' . $search . '%';
    }

    $sql .= ' ORDER BY b.created_at DESC';
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    $bookings = $stmt->fetchAll();
} catch (PDOException $exception) {
    error_log('Admin booking list failed: ' . $exception->getMessage());
    $loadError = 'Booking requests could not be loaded right now.';
}

require __DIR__ . '/../admin_header.php';
?>
<div class="toolbar">
    <div>
        <p class="eyebrow">Requests</p>
        <h1>Booking management</h1>
    </div>
    <a class="btn" href="<?php echo e(url('admin/bookings/create.php')); ?>">Create booking</a>
</div>

<form class="panel search-form" method="get" action="<?php echo e(url('admin/bookings/index.php')); ?>">
    <div class="form-row">
        <div>
            <label for="status">Status</label>
            <select id="status" name="status">
                <?php foreach ($statusOptions as $option): ?>
                    <option value="<?php echo e($option); ?>" <?php echo $status === $option ? ' selected' : ''; ?>><?php echo e(ucfirst($option)); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label for="type">Type</label>
            <select id="type" name="type">
                <option value="all" <?php echo $type === 'all' ? ' selected' : ''; ?>>All types</option>
                <option value="shared_seat" <?php echo $type === 'shared_seat' ? ' selected' : ''; ?>>Shared seat</option>
                <option value="private_rental" <?php echo $type === 'private_rental' ? ' selected' : ''; ?>>Private rental</option>
            </select>
        </div>
    </div>
    <div>
        <label for="q">Search reference, customer, or email</label>
        <input id="q" name="q" type="search" maxlength="150" value="<?php echo e($search); ?>">
    </div>
    <div>
        <button class="btn" type="submit">Filter</button>
        <a class="btn btn-ghost" href="<?php echo e(url('admin/bookings/index.php')); ?>">Reset</a>
    </div>
</form>

<?php if ($loadError !== ''): ?>
    <p class="alert alert-error" role="alert"><?php echo e($loadError); ?></p>
<?php elseif (empty($bookings)): ?>
    <p class="empty-state panel">No booking requests match this filter.</p>
<?php else: ?>
    <p class="muted">
        <?php echo count($bookings); ?> booking request(s).
    </p>
    <div class="table-wrap panel">
        <table>
            <thead>
                <tr>
                    <th>Reference</th>
                    <th>Customer</th>
                    <th>Type</th>
                    <th>Travel</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($bookings as $booking): ?>
                    <tr>
                        <td>
                            <?php echo e($booking['booking_ref']); ?>
                        </td>
                        <td>
                            <?php echo e($booking['customer_name']); ?>
                            <br>
                            <span class="meta"><?php echo e($booking['customer_email']); ?>
                </span>
                        </td>
                        <td>
                            <?php echo e(str_replace('_', ' ', $booking['booking_type'])); ?>
                        </td>
                        <td>
                            <?php if ($booking['booking_type'] === 'shared_seat'): ?>
                                <?php echo e($booking['origin'] ?? ''); ?> →
                                <?php echo e($booking['destination'] ?? ''); ?>
                                <br>
                                <span class="meta">
                                    <?php echo e($booking['departure_at'] ? date('d M Y, H:i', strtotime($booking['departure_at'])) : $booking['travel_date']); ?> · <?php echo (int) $booking['seats']; ?> seat(s)
                                </span>
                            <?php else: ?>
                                <?php echo e($booking['vehicle_name'] ?? 'Vehicle'); ?>
                                <br>
                                <span class="meta"><?php echo e($booking['travel_date']); ?> at <?php echo e($booking['departure_time'] ? date('H:i', strtotime($booking['departure_time'])) : '—'); ?> to <?php echo e($booking['rental_end_date'] ?? ''); ?></span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <p class="badge"><?php echo e($booking['status']); ?></p>
                        </td>
                        <td>
                            <div class="admin-actions">
                            <a class="btn btn-ghost" href="<?php echo e(url('admin/bookings/view.php?id=' . (int) $booking['id'])); ?>">View</a>
                            <a class="btn btn-ghost" href="<?php echo e(url('admin/bookings/edit.php?id=' . (int) $booking['id'])); ?>">Edit</a>
                            <form method="post" action="<?php echo e(url('admin/bookings/delete.php')); ?>" style="display:inline" data-confirm="Delete this booking? This action cannot be undone.">
                                <input type="hidden" name="csrf_token" value="<?php echo e(admin_csrf_token()); ?>">
                                <input type="hidden" name="id" value="<?php echo (int)$booking['id']; ?>">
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