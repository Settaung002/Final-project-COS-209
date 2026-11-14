<?php
// Edit customer and travel details without changing the booking type or status.
require_once __DIR__ . '/../admin_helpers.php';
admin_require_login();

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$errors = array();
$booking = null;
$trips = array();
$vehicles = array();
$adminPageTitle = 'Edit booking';
$adminActivePage = 'bookings';

try {
    $stmt = db()->prepare('SELECT * FROM bookings WHERE id = ? LIMIT 1');
    $stmt->execute(array($id));
    $booking = $stmt->fetch() ?: null;
    if ($booking) {
        $trips = db()->query(
            "SELECT t.id, t.departure_at, t.total_seats, t.booked_seats, t.fare,
                    r.origin, r.destination, r.name AS route_name
             FROM trips t INNER JOIN routes r ON r.id = t.route_id
             WHERE t.status = 'scheduled' AND r.status = 'active' AND t.departure_at >= NOW()
             ORDER BY t.departure_at"
        )->fetchAll();
        $vehicles = db()->query(
            "SELECT id, name, model FROM vehicles
             WHERE status = 'available' AND service_mode IN ('rental', 'both') ORDER BY name"
        )->fetchAll();
    }
} catch (PDOException $exception) {
    error_log('Admin booking edit data failed: ' . $exception->getMessage());
    $errors[] = 'Booking information could not be loaded.';
}

if (!$booking && $errors === array()) {
    admin_flash_set('error', 'Booking was not found.');
    admin_redirect('admin/bookings/index.php');
}

$form = array();
if ($booking) {
    foreach (array('customer_name', 'customer_email', 'customer_phone', 'trip_id', 'seats', 'vehicle_id', 'travel_date', 'departure_time', 'rental_end_date', 'pickup_location', 'dropoff_location', 'notes') as $field) {
        $form[$field] = (string) ($booking[$field] ?? '');
    }
}

if ($booking && is_post()) {
    if (!admin_csrf_valid()) {
        $errors[] = 'Your form expired. Please try again.';
    }
    foreach ($form as $field => $value) {
        $posted = $_POST[$field] ?? '';
        $form[$field] = is_scalar($posted) ? trim((string) $posted) : '';
    }

    if ($booking['booking_type'] === 'shared_seat') {
        $errors = array_merge($errors, validate_shared_seat_booking($form));
    } else {
        $errors = array_merge($errors, validate_rental_booking($form));
    }

    if ($errors === array()) {
        $pdo = db();
        try {
            $pdo->beginTransaction();
            $lockBooking = $pdo->prepare('SELECT * FROM bookings WHERE id = ? FOR UPDATE');
            $lockBooking->execute(array($id));
            $current = $lockBooking->fetch();
            if (!$current) throw new RuntimeException('Booking was not found.');

            $customerValues = array(
                $form['customer_name'], $form['customer_email'], $form['customer_phone'],
                $form['pickup_location'] !== '' ? $form['pickup_location'] : null,
                $form['dropoff_location'] !== '' ? $form['dropoff_location'] : null,
                $form['notes'] !== '' ? $form['notes'] : null,
            );

            if ($current['booking_type'] === 'shared_seat') {
                $newTripId = (int) $form['trip_id'];
                $oldTripId = (int) $current['trip_id'];
                $tripIds = array_values(array_unique(array($oldTripId, $newTripId)));
                sort($tripIds, SORT_NUMERIC);
                $placeholders = implode(',', array_fill(0, count($tripIds), '?'));
                $tripStmt = $pdo->prepare(
                    "SELECT t.id, t.route_id, t.vehicle_id, t.departure_at, t.total_seats,
                            t.booked_seats, t.status, r.status AS route_status
                     FROM trips t INNER JOIN routes r ON r.id = t.route_id
                     WHERE t.id IN ($placeholders) ORDER BY t.id FOR UPDATE"
                );
                $tripStmt->execute($tripIds);
                $lockedTrips = array();
                foreach ($tripStmt->fetchAll() as $tripRow) $lockedTrips[(int) $tripRow['id']] = $tripRow;
                $newTrip = $lockedTrips[$newTripId] ?? null;
                if (!$newTrip || $newTrip['status'] !== 'scheduled' || $newTrip['route_status'] !== 'active'
                    || strtotime($newTrip['departure_at']) < time()) {
                    throw new RuntimeException('Choose an available upcoming trip.');
                }

                $isActive = in_array($current['status'], array('pending', 'confirmed'), true);
                $newSeats = (int) $form['seats'];
                $oldSeats = (int) $current['seats'];
                if ($isActive && $oldTripId === $newTripId) {
                    $available = (int) $newTrip['total_seats'] - (int) $newTrip['booked_seats'] + $oldSeats;
                    if ($newSeats > $available) throw new RuntimeException('There are not enough free seats on that trip.');
                    $seatUpdate = $pdo->prepare('UPDATE trips SET booked_seats = ? WHERE id = ?');
                    $seatUpdate->execute(array((int) $newTrip['booked_seats'] - $oldSeats + $newSeats, $newTripId));
                } elseif ($isActive) {
                    if ($newSeats > free_seats((int) $newTrip['total_seats'], (int) $newTrip['booked_seats'])) {
                        throw new RuntimeException('There are not enough free seats on that trip.');
                    }
                    $oldTrip = $lockedTrips[$oldTripId] ?? null;
                    if ($oldTrip) {
                        $release = $pdo->prepare('UPDATE trips SET booked_seats = ? WHERE id = ?');
                        $release->execute(array(max(0, (int) $oldTrip['booked_seats'] - $oldSeats), $oldTripId));
                    }
                    $reserve = $pdo->prepare('UPDATE trips SET booked_seats = booked_seats + ? WHERE id = ?');
                    $reserve->execute(array($newSeats, $newTripId));
                }

                $update = $pdo->prepare(
                    'UPDATE bookings SET customer_name=?, customer_email=?, customer_phone=?, trip_id=?, route_id=?, vehicle_id=?, travel_date=?, departure_time=NULL, seats=?, pickup_location=?, dropoff_location=?, notes=? WHERE id=?'
                );
                $update->execute(array(
                    $form['customer_name'], $form['customer_email'], $form['customer_phone'],
                    $newTripId, (int) $newTrip['route_id'], $newTrip['vehicle_id'] !== null ? (int) $newTrip['vehicle_id'] : null,
                    substr((string) $newTrip['departure_at'], 0, 10), $newSeats,
                    $customerValues[3], $customerValues[4], $customerValues[5], $id,
                ));
            } else {
                $vehicleId = (int) $form['vehicle_id'];
                $vehicleStmt = $pdo->prepare(
                    "SELECT id, route_id FROM vehicles
                     WHERE id = ? AND status = 'available' AND service_mode IN ('rental', 'both') FOR UPDATE"
                );
                $vehicleStmt->execute(array($vehicleId));
                $vehicle = $vehicleStmt->fetch();
                if (!$vehicle) throw new RuntimeException('Choose an available rental vehicle.');

                $overlap = $pdo->prepare(
                    "SELECT id FROM bookings
                     WHERE vehicle_id = ? AND booking_type = 'private_rental'
                       AND status IN ('pending', 'confirmed') AND id <> ?
                       AND travel_date <= ? AND rental_end_date >= ? LIMIT 1"
                );
                $overlap->execute(array($vehicleId, $id, $form['rental_end_date'], $form['travel_date']));
                if ($overlap->fetch()) throw new RuntimeException('That vehicle is already booked for those dates.');

                $update = $pdo->prepare(
                    'UPDATE bookings SET customer_name=?, customer_email=?, customer_phone=?, vehicle_id=?, route_id=?, travel_date=?, departure_time=?, rental_end_date=?, pickup_location=?, dropoff_location=?, notes=? WHERE id=?'
                );
                $update->execute(array(
                    $form['customer_name'], $form['customer_email'], $form['customer_phone'],
                    $vehicleId, $vehicle['route_id'] !== null ? (int) $vehicle['route_id'] : null,
                    $form['travel_date'], $form['departure_time'], $form['rental_end_date'],
                    $customerValues[3], $customerValues[4], $customerValues[5], $id,
                ));
            }

            $pdo->commit();
            admin_flash_set('success', 'Booking details updated.');
            admin_redirect('admin/bookings/view.php?id=' . $id);
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log('Admin booking edit failed: ' . $exception->getMessage());
            $errors[] = $exception instanceof RuntimeException ? $exception->getMessage() : 'Booking details could not be updated.';
        }
    }
}

require __DIR__ . '/../admin_header.php';
?>
<div class="toolbar">
    <div><p class="eyebrow">Booking <?php echo e($booking['booking_ref']); ?></p><h1>Edit booking details</h1></div>
    <a class="btn btn-ghost" href="<?php echo e(url('admin/bookings/view.php?id=' . $id)); ?>">Back to booking</a>
</div>
<?php if ($errors !== array()): ?><div class="alert alert-error" role="alert"><ul><?php foreach ($errors as $error): ?><li><?php echo e($error); ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<form class="panel form" method="post" action="<?php echo e(url('admin/bookings/edit.php?id=' . $id)); ?>">
    <input type="hidden" name="csrf_token" value="<?php echo e(admin_csrf_token()); ?>">
    <input type="hidden" name="id" value="<?php echo $id; ?>">
    <p class="badge"><?php echo e(str_replace('_', ' ', $booking['booking_type'])); ?> · <?php echo e($booking['status']); ?></p>
    <div><label for="customer_name">Customer name</label><input id="customer_name" name="customer_name" maxlength="100" required value="<?php echo e($form['customer_name']); ?>"></div>
    <div class="form-row">
        <div><label for="customer_email">Customer email</label><input id="customer_email" name="customer_email" type="email" maxlength="150" required value="<?php echo e($form['customer_email']); ?>"></div>
        <div><label for="customer_phone">Customer phone</label><input id="customer_phone" name="customer_phone" type="tel" maxlength="20" required value="<?php echo e($form['customer_phone']); ?>"></div>
    </div>
    <?php if ($booking['booking_type'] === 'shared_seat'): ?>
        <div><label for="trip_id">Trip</label><select id="trip_id" name="trip_id" required>
            <?php foreach ($trips as $trip): ?>
                <option value="<?php echo (int) $trip['id']; ?>" <?php echo (string) $form['trip_id'] === (string) $trip['id'] ? 'selected' : ''; ?>><?php echo e($trip['origin'] . ' to ' . $trip['destination'] . ' — ' . date('d M Y, H:i', strtotime($trip['departure_at'])) . ' — ' . free_seats((int) $trip['total_seats'], (int) $trip['booked_seats']) . ' seats'); ?></option>
            <?php endforeach; ?>
        </select></div>
        <div><label for="seats">Seats</label><input id="seats" name="seats" type="number" min="1" max="10" required value="<?php echo e($form['seats']); ?>"></div>
    <?php else: ?>
        <div><label for="vehicle_id">Rental vehicle</label><select id="vehicle_id" name="vehicle_id" required>
            <?php foreach ($vehicles as $vehicle): ?><option value="<?php echo (int) $vehicle['id']; ?>" <?php echo (string) $form['vehicle_id'] === (string) $vehicle['id'] ? 'selected' : ''; ?>><?php echo e($vehicle['name'] . ' — ' . $vehicle['model']); ?></option><?php endforeach; ?>
        </select></div>
        <div class="form-row">
            <div><label for="travel_date">Start date</label><input id="travel_date" name="travel_date" type="date" required value="<?php echo e($form['travel_date']); ?>"></div>
            <div><label for="departure_time">Departure time</label><input id="departure_time" name="departure_time" type="time" required value="<?php echo e($form['departure_time']); ?>"></div>
            <div><label for="rental_end_date">End date</label><input id="rental_end_date" name="rental_end_date" type="date" required value="<?php echo e($form['rental_end_date']); ?>"></div>
        </div>
    <?php endif; ?>
    <div><label for="pickup_location">Pickup location</label><input id="pickup_location" name="pickup_location" maxlength="150" value="<?php echo e($form['pickup_location']); ?>"></div>
    <div><label for="dropoff_location">Drop-off location</label><input id="dropoff_location" name="dropoff_location" maxlength="150" value="<?php echo e($form['dropoff_location']); ?>"></div>
    <div><label for="notes">Notes</label><textarea id="notes" name="notes" maxlength="500"><?php echo e($form['notes']); ?></textarea></div>
    <button class="btn" type="submit">Save changes</button>
</form>
<?php require __DIR__ . '/../admin_footer.php'; ?>
