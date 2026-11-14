<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
?>


<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Booking confirmation | Green EV</title>
    <link rel="icon" href="css/favicon.svg">
    <?php include('components/link.php'); ?>
</head>

<body>

    <?php include('include/dbconnection.php') ?>
    <?php include('include/function.php') ?>
    <?php include('include/booking_validation.php') ?>
    <?php include("components/nav_bar.php") ?>

    <?php
    // Find the booking that matches this confirmation reference.
    $reference = $_GET['ref'] ?? '';
    $booking = null;
    $errors = '';
    if (!is_string($reference)) {
        $reference = '';
    }
    $reference = trim($reference);

    if ($reference !== '') {
        try {
            $stmt = db()->prepare(
                'SELECT b.booking_ref, b.booking_type, b.travel_date, b.departure_time,
                        b.rental_end_date, b.seats, b.status, r.origin, r.destination,
                        v.name AS vehicle_name, t.departure_at
                 FROM bookings b
                 LEFT JOIN routes r ON r.id = b.route_id
                 LEFT JOIN vehicles v ON v.id = b.vehicle_id
                 LEFT JOIN trips t ON t.id = b.trip_id
                 WHERE b.booking_ref = ?
                 LIMIT 1'
            );
            $stmt->execute(array($reference));
            $booking = $stmt->fetch() ?: null;
        } catch (PDOException $ex) {
            $errors = 'Booking information could not be loaded right now.';
        }
    }
    ?>
    <!-- Booking comfirmation Section Start -->
    <section class="section">
        <div class="container">
            <div class="panel">
                <?php if ($errors !== ''): ?>
                    <h1>Booking information</h1>
                    <p class="alert alert-error"><?php echo e($errors); ?></p>
                <?php elseif ($booking): ?>
                    <h1>Request received</h1>
                    <p>Your reference number is <strong><?php echo e($booking['booking_ref']); ?></strong>.</p>
                    <p>Type: <?php echo e(str_replace('_', ' ', $booking['booking_type'])); ?></p>
                    <?php if ($booking['booking_type'] === 'shared_seat'): ?>
                        <p>Route: <?php echo e($booking['origin'] ?? ''); ?> to <?php echo e($booking['destination'] ?? ''); ?></p>
                        <p>Departure time: <?php echo e($booking['departure_at'] ? date('H:i', strtotime($booking['departure_at'])) : 'Not available'); ?></p>
                        <p>Seats: <?php echo (int) $booking['seats']; ?></p>
                    <?php else: ?>
                        <p>Vehicle: <?php echo e($booking['vehicle_name'] ?? ''); ?></p>
                        <p>Departure time: <?php echo e($booking['departure_time'] ? date('H:i', strtotime($booking['departure_time'])) : 'Not set'); ?></p>
                    <?php endif; ?>
                    <p>Travel date: <?php echo e($booking['travel_date']); ?></p>
                    <?php if ($booking['rental_end_date'] !== null): ?><p>End date: <?php echo e($booking['rental_end_date']); ?></p><?php endif; ?>
                    <p>Status: <?php echo e($booking['status']); ?></p>
                    <p>Staff will review your request.</p>
                <?php else: ?>
                    <h1>Booking not found</h1>
                    <p>Please check the reference number or submit a new request.</p>
                <?php endif; ?>
                <a class="btn" href="index.php">Back to home</a>
            </div>
        </div>
    </section>
     <!-- Booking comfirmation Section End -->

    <?php include __DIR__ . '/components/footer.php' ?>
</body>

</html>