<?php
// Start the session before output so saved form data and redirects work.
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
ob_start();

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ev | Booking</title>
    <link rel="icon" href="css/favicon.svg">
    <?php include('components/link.php'); ?>
</head>

<body>

    <?php include('include/dbconnection.php') ?>
    <?php include('include/function.php') ?>
    <?php include('include/booking_validation.php') ?>
    <?php include("components/nav_bar.php") ?>

       <!-- Hearder Section Start -->
    <section class="home-hero">
        <div class="container hero-grid">
            <div>
                <p class="eyebrow">ev express Myanmar</p>
                <h1>Book a shared seat</h1>
                <p class="hero-copy">
                   Choose a scheduled trip, tell us how many seats you need, and send a request. 
                   An administrator will confirm the booking.
                </p>
            </div>
        </div>
    </section>
    <!-- Header Section End -->

      <?php
    // Load trips and process the submitted shared-seat booking.
    $errors = array();
    $loadError = '';
    $trips = array();
    $selectedTrip = null;

    $form = array(
        'trip_id' => $_POST['trip_id'] ?? $_GET['trip_id'] ?? '',
        'seats' => $_POST['seats'] ?? $_GET['seats'] ?? '1',
        'customer_name' => '',
        'customer_email' => '',
        'customer_phone' => '',
        'pickup_location' => '',
        'dropoff_location' => '',
        'notes' => '',
    );

    $tripId = (int) ($_POST['trip_id'] ?? $_GET['trip_id'] ?? 0);
    $seatsPrefill = str_trim((string) ($_GET['seats'] ?? '1'));

    // Load scheduled trips that still have seats.
    try {
        $trips = db()->query(
            "SELECT t.id, t.departure_at, t.total_seats, t.booked_seats, t.fare,
                r.origin, r.destination, r.name AS route_name
         FROM trips t
         INNER JOIN routes r ON r.id = t.route_id
         WHERE t.status = 'scheduled'
           AND r.status = 'active'
           AND t.departure_at >= NOW()
           AND t.booked_seats < t.total_seats
         ORDER BY t.departure_at ASC"
        )->fetchAll();

        if ($tripId > 0) {
            $stmt = db()->prepare(
                "SELECT t.id, t.route_id, t.vehicle_id, t.departure_at, t.arrival_at,
                    t.total_seats, t.booked_seats, t.fare, t.status,
                    r.name AS route_name, r.origin, r.destination,
                    v.name AS vehicle_name, v.model AS vehicle_model
             FROM trips t
             INNER JOIN routes r ON r.id = t.route_id
             LEFT JOIN vehicles v ON v.id = t.vehicle_id
             WHERE t.id = ?
             LIMIT 1"
            );
            $stmt->execute(array($tripId));
            $selectedTrip = $stmt->fetch() ?: null;
        }
    } catch (PDOException $ex) {
        $loadError = 'Trip information could not be loaded right now.'.$ex->getMessage();
    }

    if (is_post() && $loadError === '') {
        $form = array(
            'trip_id' => $_POST['trip_id'] ?? '',
            'seats' => $_POST['seats'] ?? '',
            'customer_name' => str_trim($_POST['customer_name'] ?? ''),
            'customer_email' => str_trim($_POST['customer_email'] ?? ''),
            'customer_phone' => str_trim($_POST['customer_phone'] ?? ''),
            'pickup_location' => str_trim($_POST['pickup_location'] ?? ''),
            'dropoff_location' => str_trim($_POST['dropoff_location'] ?? ''),
            'notes' => str_trim($_POST['notes'] ?? ''),
        );

        old_set($form);
        $errors = validate_shared_seat_booking($form);
        $tripId = (int) ($form['trip_id'] ?? 0);
        $seats = (int) ($form['seats'] ?? 1);

        if ($errors === array()) {
            $pdo = db();
            try {
                $pdo->beginTransaction();

                $stmt = $pdo->prepare(
                    "SELECT t.id, t.route_id, t.vehicle_id, t.departure_at, t.total_seats,
                            t.booked_seats, t.status, r.status AS route_status
                     FROM trips t
                     INNER JOIN routes r ON r.id = t.route_id
                     WHERE t.id = ?
                     FOR UPDATE"
                );
                $stmt->execute(array($tripId));
                $trip = $stmt->fetch();

                if (!$trip || $trip['status'] !== 'scheduled' || $trip['route_status'] !== 'active') {
                    $errors[] = 'That trip is no longer available.';
                } else {
                    $free = free_seats((int) $trip['total_seats'], (int) $trip['booked_seats']);
                    if ($seats > $free) {
                        $errors[] = 'Only ' . $free . ' free seats remain on this trip.';
                    }
                }

                if ($errors === array()) {
                    $ref = generate_booking_ref();
                    $insert = $pdo->prepare(
                        "INSERT INTO bookings (
                            booking_ref, customer_name, customer_email, customer_phone,
                            booking_type, trip_id, route_id, vehicle_id, travel_date,
                            seats, pickup_location, dropoff_location, notes, status
                         ) VALUES (
                            ?, ?, ?, ?, 'shared_seat', ?, ?, ?, ?, ?, ?, ?, ?, 'pending'
                         )"
                    );

                    $insert->execute(array(
                        $ref,
                        $form['customer_name'],
                        $form['customer_email'],
                        $form['customer_phone'],
                        (int) $trip['id'],
                        (int) $trip['route_id'],
                        $trip['vehicle_id'] !== null ? (int) $trip['vehicle_id'] : null,
                        substr((string) $trip['departure_at'], 0, 10),
                        $seats,
                        trim($form['pickup_location']) !== '' ? trim($form['pickup_location']) : null,
                        trim($form['dropoff_location']) !== '' ? trim($form['dropoff_location']) : null,
                        trim($form['notes']) !== '' ? trim($form['notes']) : null,
                    ));

                    $update = $pdo->prepare('UPDATE trips SET booked_seats = booked_seats + ? WHERE id = ?');
                    $update->execute(array($seats, (int) $trip['id']));

                    $pdo->commit();
                    old_clear();

                    $_SESSION['flash_message'] = array('type' => 'success', 'message' => 'Your shared-seat request has been received.');

                    header('Location: confirmation.php?ref=' . rawurlencode($ref));
                    exit;
                } else {
                    $pdo->rollBack();
                }
            } catch (PDOException $ex) {
                if (isset($pdo) && $pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $error = $ex->getMessage();
            }
        }
    }

    $seatValue = old('seats', $seatsPrefill !== '' ? $seatsPrefill : '1');
    ?>
    
<!-- Bookin Section Start -->
    <section class="section">
        <div class="container grid-2">
            <div>
                <?php if ($loadError !== ''): ?>
                    <div class="alert alert-error" role="alert">
                        <?php echo e($loadError); ?>
                    </div>
                <?php endif; ?>

                <?php if (!empty($errors)): ?>
                    <div class="alert alert-error" role="alert">
                        <p>Please correct the following:</p>
                        <ul>
                            <?php foreach ($errors as $error): ?>
                                <li><?php echo e($error); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <?php if (empty($trips)): ?>
                    <div class="empty-state panel">
                        No upcoming trips have free seats. Please check the routes page later.
                    </div>
                <?php else: ?>
                    <form class="panel form" method="post" action="">
                        <div>
                            <label for="trip_id"> Trip </label>
                            <select id="trip_id" name="trip_id" required>
                                <option value=""> Select a departure </option>
                                <?php foreach ($trips as $t): ?>
                                    <option value="<?php echo (int)$t['id']; ?>" <?php echo ($tripId === (int)$t['id']) ? 'selected' : ''; ?>>
                                        <?php echo e($t['route_name'] . ' (' . $t['origin'] . ' → ' . $t['destination'] . ') - ' . $t['departure_at']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label for="seats">Number of seats</label>
                            <input id="seats" name="seats" type="number" min="1" max="10" required value="<?php echo e($seatValue); ?>">
                        </div>
                        <div>
                            <label for="customer_name">Full name</label>
                            <input id="customer_name" name="customer_name" type="text" maxlength="100" required value="<?php echo e(old('customer_name')); ?>" autocomplete="name">
                        </div>
                        <div class="form-row">
                            <div>
                                <label for="customer_email"> Email </label>
                                <input id="customer_email" name="customer_email" type="email" maxlength="150" required value="<?php echo e(old('customer_email')); ?>" autocomplete="email">
                            </div>
                            <div>
                                <label for="customer_phone"> Phone </label>
                                <input id="customer_phone" name="customer_phone" type="tel" maxlength="20" required value="<?php echo e(old('customer_phone')); ?>" autocomplete="tel">
                            </div>
                        </div>
                        <div class="form-row">
                            <div>
                                <label for="pickup_location"> Pickup location (optional)</label>
                                <input id="pickup_location" name="pickup_location" type="text" maxlength="150" value="<?php echo e(old('pickup_location')); ?>">
                            </div>
                            <div>
                                <label for="dropoff_location"> Drop-off location (optional)</label>
                                <input id="dropoff_location" name="dropoff_location" type="text" maxlength="150" value="<?php echo e(old('dropoff_location')); ?>">
                            </div>
                        </div>
                        <div>
                            <label for="notes"> Notes (optional) </label>
                            <textarea id="notes" name="notes" maxlength="500"><?php echo e(old('notes')); ?></textarea>
                        </div>
                        <div>
                            <button class="btn" type="submit"> Submit seat request </button>
                            <a class="btn btn-ghost" href="routes.php"> Back to search </a>
                        </div>
                    </form>
                <?php endif; ?>
            </div>

            <div>
                <?php if ($selectedTrip): ?>
                    <div class="card">
                        <p class="eyebrow"> Selected trip </p>
                        <h2><?php echo ($selectedTrip['route_name']); ?></h2>
                        <p class="meta">
                            <?php echo ($selectedTrip['origin']); ?> → <?php echo ($selectedTrip['destination']); ?>
                        </p>
                        <p><strong>Departs:</strong> <?php echo ($selectedTrip['departure_at']); ?></p>
                        <p><strong>Arrives:</strong> <?php echo ($selectedTrip['arrival_at'] ?? 'TBD'); ?></p>
                        <p class="meta">
                            Vehicle: <?php echo ($selectedTrip['vehicle_name'] ?? 'Assigned EV'); ?>
                        </p>
                        <p>
                            <span class="badge">
                                <?php echo free_seats((int)$selectedTrip['total_seats'], (int)$selectedTrip['booked_seats']); ?> free seats
                            </span>
                              <?php echo number_format($selectedTrip['fare'], 2); ?> MMK per seat
                        </p>
                    <?php else: ?>
                        <p class="eyebrow"> Selected trip </p>
                        <h2>Please select a trip</h2>
                        <p class="muted">Choose a scheduled departure from the dropdown list on the left to view trip details.</p>
                    <?php endif; ?>
                    <p class="muted"> Seats are held when you submit. Status stays pending until staff confirm. </p>
                    </div>

                    <div class="card">
                        <h2> Need a trip first? </h2>
                        <p> Use the routes page to search free seats, then return here with a departure selected. </p>
                        <p>
                            <a class="btn" href="routes.php"> Search free seats</a>
                        </p>
                    </div>

            </div>
    </section>
<!-- Booking Section End -->

    <?php include('components/footer.php') ?>

</body>

</html>