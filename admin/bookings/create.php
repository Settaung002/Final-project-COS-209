<?php
// Create a booking from the administration pages.
require_once __DIR__ . '/../admin_helpers.php';
admin_require_login();

$adminPageTitle = 'Create booking';
$adminActivePage = 'bookings';
$errors = array();
$trips = array();
$vehicles = array();
$form = array(
    'booking_type' => 'shared_seat',
    'trip_id' => '',
    'seats' => '1',
    'vehicle_id' => '',
    'travel_date' => '',
    'departure_time' => '',
    'rental_end_date' => '',
    'customer_name' => '',
    'customer_email' => '',
    'customer_phone' => '',
    'pickup_location' => '',
    'dropoff_location' => '',
    'notes' => '',
);

// Load trips and vehicles that can accept a new booking.
try {
    $trips = db()->query(
        "SELECT t.id, t.departure_at, t.total_seats, t.booked_seats, t.fare,
                r.name AS route_name, r.origin, r.destination
         FROM trips t
         INNER JOIN routes r ON r.id = t.route_id
         WHERE t.status = 'scheduled' AND r.status = 'active'
           AND t.departure_at >= NOW() AND t.booked_seats < t.total_seats
         ORDER BY t.departure_at"
    )->fetchAll();
    $vehicles = db()->query(
        "SELECT id, name, model FROM vehicles
         WHERE status = 'available' AND service_mode IN ('rental', 'both')
         ORDER BY name"
    )->fetchAll();
} catch (PDOException $exception) {
    error_log('Admin booking form data failed: ' . $exception->getMessage());
    $errors[] = 'Trips and vehicles could not be loaded.';
}

// Validate the selected booking type and customer information.
if (is_post()) {
    if (!admin_csrf_valid()) {
        $errors[] = 'Your form expired. Please try again.';
    }

    foreach ($form as $field => $value) {
        $posted = $_POST[$field] ?? '';
        $form[$field] = is_scalar($posted) ? trim((string) $posted) : '';
    }

    if (!in_array($form['booking_type'], array('shared_seat', 'private_rental'), true)) {
        $errors[] = 'Choose a valid booking type.';
    } elseif ($form['booking_type'] === 'shared_seat') {
        $errors = array_merge($errors, validate_shared_seat_booking($form));
    } else {
        $errors = array_merge($errors, validate_rental_booking($form));
    }

    if ($errors === array()) {
        $pdo = db();
        try {
            $pdo->beginTransaction();
            $reference = generate_booking_ref();

            if ($form['booking_type'] === 'shared_seat') {
                // Lock the trip before checking seats to avoid overselling.
                $tripStmt = $pdo->prepare(
                    "SELECT t.id, t.route_id, t.vehicle_id, t.departure_at,
                            t.total_seats, t.booked_seats, t.status, r.status AS route_status
                     FROM trips t INNER JOIN routes r ON r.id = t.route_id
                     WHERE t.id = ? FOR UPDATE"
                );
                $tripStmt->execute(array((int) $form['trip_id']));
                $trip = $tripStmt->fetch();
                $seatCount = (int) $form['seats'];

                if (!$trip || $trip['status'] !== 'scheduled' || $trip['route_status'] !== 'active'
                    || strtotime($trip['departure_at']) < time()) {
                    throw new RuntimeException('The selected trip is no longer available.');
                }
                if ($seatCount > free_seats((int) $trip['total_seats'], (int) $trip['booked_seats'])) {
                    throw new RuntimeException('There are not enough free seats on that trip.');
                }

                $insert = $pdo->prepare(
                    "INSERT INTO bookings (
                        booking_ref, customer_name, customer_email, customer_phone,
                        booking_type, trip_id, route_id, vehicle_id, travel_date,
                        seats, pickup_location, dropoff_location, notes, status
                     ) VALUES (?, ?, ?, ?, 'shared_seat', ?, ?, ?, ?, ?, ?, ?, ?, 'pending')"
                );
                $insert->execute(array(
                    $reference, $form['customer_name'], $form['customer_email'], $form['customer_phone'],
                    (int) $trip['id'], (int) $trip['route_id'], $trip['vehicle_id'] !== null ? (int) $trip['vehicle_id'] : null,
                    substr((string) $trip['departure_at'], 0, 10), $seatCount,
                    $form['pickup_location'] !== '' ? $form['pickup_location'] : null,
                    $form['dropoff_location'] !== '' ? $form['dropoff_location'] : null,
                    $form['notes'] !== '' ? $form['notes'] : null,
                ));
                $seatUpdate = $pdo->prepare('UPDATE trips SET booked_seats = booked_seats + ? WHERE id = ?');
                $seatUpdate->execute(array($seatCount, (int) $trip['id']));
            } else {
                // Check the rental vehicle and prevent overlapping requests.
                $vehicleStmt = $pdo->prepare(
                    "SELECT id FROM vehicles
                     WHERE id = ? AND status = 'available' AND service_mode IN ('rental', 'both')
                     FOR UPDATE"
                );
                $vehicleStmt->execute(array((int) $form['vehicle_id']));
                if (!$vehicleStmt->fetch()) {
                    throw new RuntimeException('Choose an available rental vehicle.');
                }

                $overlap = $pdo->prepare(
                    "SELECT id FROM bookings
                     WHERE vehicle_id = ? AND booking_type = 'private_rental'
                       AND status IN ('pending', 'confirmed')
                       AND travel_date <= ? AND rental_end_date >= ?
                     LIMIT 1"
                );
                $overlap->execute(array((int) $form['vehicle_id'], $form['rental_end_date'], $form['travel_date']));
                if ($overlap->fetch()) {
                    throw new RuntimeException('That vehicle is already booked for those dates.');
                }

                $insert = $pdo->prepare(
                    "INSERT INTO bookings (
                        booking_ref, customer_name, customer_email, customer_phone,
                        booking_type, vehicle_id, travel_date, departure_time,
                        rental_end_date, seats, pickup_location, dropoff_location, notes, status
                     ) VALUES (?, ?, ?, ?, 'private_rental', ?, ?, ?, ?, 1, ?, ?, ?, 'pending')"
                );
                $insert->execute(array(
                    $reference, $form['customer_name'], $form['customer_email'], $form['customer_phone'],
                    (int) $form['vehicle_id'], $form['travel_date'], $form['departure_time'], $form['rental_end_date'],
                    $form['pickup_location'], $form['dropoff_location'] !== '' ? $form['dropoff_location'] : null,
                    $form['notes'] !== '' ? $form['notes'] : null,
                ));
            }

            $pdo->commit();
            admin_flash_set('success', 'Booking created. Reference: ' . $reference);
            admin_redirect('admin/bookings/index.php');
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log('Admin booking creation failed: ' . $exception->getMessage());
            $errors[] = $exception instanceof RuntimeException ? $exception->getMessage() : 'Booking could not be created.';
        }
    }
}

require __DIR__ . '/../admin_header.php';
?>
<div class="toolbar">
    <div><p class="eyebrow">Bookings</p><h1>Create booking</h1></div>
    <a class="btn btn-ghost" href="<?php echo e(url('admin/bookings/index.php')); ?>">Back to bookings</a>
</div>

<?php if ($errors !== array()): ?>
    <div class="alert alert-error" role="alert"><ul><?php foreach ($errors as $error): ?><li><?php echo e($error); ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>

<form class="panel form" method="post" action="<?php echo e(url('admin/bookings/create.php')); ?>">
    <input type="hidden" name="csrf_token" value="<?php echo e(admin_csrf_token()); ?>">
    <div>
        <label for="booking_type">Booking type</label>
        <select id="booking_type" name="booking_type" data-booking-type>
            <option value="shared_seat" <?php echo $form['booking_type'] === 'shared_seat' ? 'selected' : ''; ?>>Shared seat</option>
            <option value="private_rental" <?php echo $form['booking_type'] === 'private_rental' ? 'selected' : ''; ?>>Private rental</option>
        </select>
    </div>
    <div data-show-when="shared_seat">
        <label for="trip_id">Trip</label>
        <select id="trip_id" name="trip_id">
            <option value="">Choose a trip</option>
            <?php foreach ($trips as $trip): ?>
                <option value="<?php echo (int) $trip['id']; ?>" <?php echo (string) $form['trip_id'] === (string) $trip['id'] ? 'selected' : ''; ?>>
                    <?php echo e($trip['origin'] . ' to ' . $trip['destination'] . ' — ' . date('d M Y, H:i', strtotime($trip['departure_at'])) . ' — ' . free_seats((int) $trip['total_seats'], (int) $trip['booked_seats']) . ' seats'); ?>
                </option>
            <?php endforeach; ?>
        </select>
        <label for="seats">Seats</label>
        <input id="seats" name="seats" type="number" min="1" max="10" value="<?php echo e($form['seats']); ?>">
    </div>
    <div data-show-when="private_rental">
        <label for="vehicle_id">Rental vehicle</label>
        <select id="vehicle_id" name="vehicle_id">
            <option value="">Choose a vehicle</option>
            <?php foreach ($vehicles as $vehicle): ?>
                <option value="<?php echo (int) $vehicle['id']; ?>" <?php echo (string) $form['vehicle_id'] === (string) $vehicle['id'] ? 'selected' : ''; ?>><?php echo e($vehicle['name'] . ' — ' . $vehicle['model']); ?></option>
            <?php endforeach; ?>
        </select>
        <div class="form-row">
            <div><label for="travel_date">Start date</label><input id="travel_date" name="travel_date" type="date" min="<?php echo date('Y-m-d'); ?>" value="<?php echo e($form['travel_date']); ?>"></div>
            <div><label for="departure_time">Departure time</label><input id="departure_time" name="departure_time" type="time" value="<?php echo e($form['departure_time']); ?>"></div>
            <div><label for="rental_end_date">End date</label><input id="rental_end_date" name="rental_end_date" type="date" min="<?php echo date('Y-m-d'); ?>" value="<?php echo e($form['rental_end_date']); ?>"></div>
        </div>
    </div>
    <div><label for="customer_name">Customer name</label><input id="customer_name" name="customer_name" maxlength="100" required value="<?php echo e($form['customer_name']); ?>"></div>
    <div class="form-row">
        <div><label for="customer_email">Customer email</label><input id="customer_email" name="customer_email" type="email" maxlength="150" required value="<?php echo e($form['customer_email']); ?>"></div>
        <div><label for="customer_phone">Customer phone</label><input id="customer_phone" name="customer_phone" type="tel" maxlength="20" required value="<?php echo e($form['customer_phone']); ?>"></div>
    </div>
    <div><label for="pickup_location">Pickup location</label><input id="pickup_location" name="pickup_location" maxlength="150" value="<?php echo e($form['pickup_location']); ?>"></div>
    <div><label for="dropoff_location">Drop-off location</label><input id="dropoff_location" name="dropoff_location" maxlength="150" value="<?php echo e($form['dropoff_location']); ?>"></div>
    <div><label for="notes">Notes</label><textarea id="notes" name="notes" maxlength="500"><?php echo e($form['notes']); ?></textarea></div>
    <button class="btn" type="submit">Create booking</button>
</form>
<?php require __DIR__ . '/../admin_footer.php'; ?>
