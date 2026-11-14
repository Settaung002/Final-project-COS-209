<?php
// Buffer page output so successful form submissions can redirect.
ob_start();

// Store any page loading error.
$loadError = null;

// Show PHP errors while developing.
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
?>


<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Private Rental | Green EV</title>
    <link rel="icon" href="css/favicon.svg">
    <?php include('components/link.php'); ?>
</head>

<body>
    <?php include('include/dbconnection.php'); ?>
    <?php include('include/function.php'); ?>
    <?php include('include/booking_validation.php'); ?>
    <?php include("components/nav_bar.php"); ?>

    
    <!-- Header Section Start -->
    <section class="home-hero">
        <div class="container hero-grid">
            <div>
                <p class="eyebrow">ev express Myanmar</p>
                <h1>Request a private rental</h1>
                <p class="hero-copy">
                   Hire an electric sedan, SUV, van, or minibus for a private trip. 
                   Choose dates and a pickup point. Staff will confirm the request.
                </p>
            </div>
        </div>
    </section>
    <!-- Header Section End -->

    <?php

    // Set the rental page text and initialize form values.
    $pageHeading = 'Request a private rental';
    $pageIntro = 'Choose a vehicle and dates for your private trip.';

    $errors = array();
    $successReference = '';
    $vehicles = array();
    $vehicleId = 0;
    $form = array(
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

    // Load the available vehicles that support private rental.
    try {
        $sql = "SELECT id, name, model, vehicle_type, capacity,
                   battery_range_km, hourly_rate, daily_rate,
                   image_path, description
            FROM vehicles
            WHERE status = 'available'
              AND service_mode IN ('rental', 'both')
            ORDER BY name";
        $vehicles = db()->query($sql)->fetchAll();
    } catch (PDOException $exception) {
        $errors[] = 'Vehicle information could not be loaded right now.';
    }

    // Get the selected vehicle from the form or the page URL.
    $postedVehicleId = $_POST['vehicle_id'] ?? $_GET['vehicle_id'] ?? '';
    $vehicleId = is_scalar($postedVehicleId) ? (int) $postedVehicleId : 0;
    $form['vehicle_id'] = $vehicleId > 0 ? (string) $vehicleId : '';

    // Validate the submitted form and save the rental request.
    if (is_post()) {
        foreach ($form as $field => $value) {
            $postedValue = $_POST[$field] ?? '';
            $form[$field] = is_scalar($postedValue) ? trim((string) $postedValue) : '';
        }

        $vehicleId = (int) $form['vehicle_id'];
        $errors = array_merge($errors, validate_rental_booking($form));

        if (empty($errors)) {
            try {
                // Confirm that the selected vehicle is available for rental.
                $vehicleCheck = db()->prepare(
                    "SELECT id FROM vehicles
                 WHERE id = ? AND status = 'available'
                   AND service_mode IN ('rental', 'both')
                 LIMIT 1"
                );
                $vehicleCheck->execute(array($vehicleId));

                if (!$vehicleCheck->fetch()) {
                    $errors[] = 'Please select an available rental vehicle.';
                } else {
                    // Check whether this vehicle already has a booking for these dates.
                    $overlapCheck = db()->prepare(
                        "SELECT id FROM bookings
                     WHERE vehicle_id = ?
                       AND booking_type = 'private_rental'
                       AND status IN ('pending', 'confirmed')
                       AND travel_date <= ?
                       AND rental_end_date >= ?
                     LIMIT 1"
                    );
                    $overlapCheck->execute(array(
                        $vehicleId,
                        $form['rental_end_date'],
                        $form['travel_date'],
                    ));

                    if ($overlapCheck->fetch()) {
                        $errors[] = 'This vehicle is already requested for those dates.';
                    } else {
                        // Save the new rental request as pending.
                        $reference = generate_booking_ref();
                        $insert = db()->prepare(
                            "INSERT INTO bookings (
                            booking_ref, customer_name, customer_email,
                            customer_phone, booking_type, vehicle_id,
                            travel_date, departure_time, rental_end_date, seats,
                            pickup_location, dropoff_location, notes, status
                         ) VALUES (?, ?, ?, ?, 'private_rental', ?, ?, ?, ?, 1, ?, ?, ?, 'pending')"
                        );
                        $insert->execute(array(
                            $reference,
                            $form['customer_name'],
                            $form['customer_email'],
                            $form['customer_phone'],
                            $vehicleId,
                            $form['travel_date'],
                            $form['departure_time'],
                            $form['rental_end_date'],
                            $form['pickup_location'],
                            $form['dropoff_location'] !== '' ? $form['dropoff_location'] : null,
                            $form['notes'] !== '' ? $form['notes'] : null,
                        ));

                        header('Location: confirmation.php?ref=' . rawurlencode($reference));
                        exit;
                    }
                }
            } catch (PDOException $ex) {
                $errors[] = 'The rental request could not be saved. Please try again.';
            }
        }
    }

    // Find the selected vehicle to show its details on the page.
    $selectedVehicle = null;
    foreach ($vehicles as $vehicle) {
        if ((int) $vehicle['id'] === $vehicleId) {
            $selectedVehicle = $vehicle;
            break;
        }
    }

    // Calculate the number of rental days for the price estimate.
    $estimateDays = 1;
    if ($form['travel_date'] !== '' && $form['rental_end_date'] !== '') {
        $startDate = date_create($form['travel_date']);
        $endDate = date_create($form['rental_end_date']);

        if ($startDate && $endDate && $endDate >= $startDate) {
            $estimateDays = (int) $startDate->diff($endDate)->days + 1;
        }
    }
    ?>

    <!-- Rental form and vehicle information section -->
    <section id="main" class="section">
        <div class="container grid-2">
            <div>
                <!-- Show the request reference after a successful submission. -->
                <?php if ($successReference !== ''): ?>
                    <div class="alert alert-success" role="status">
                        Your rental request was sent. Reference: <strong><?php echo e($successReference); ?></strong>
                    </div>
                <?php endif; ?>

                <!-- Show any validation or database errors. -->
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

                <!-- Show the form when rental vehicles are available. -->
                <?php if (empty($vehicles)): ?>
                    <div class="empty-state panel">No rental vehicles are available at the moment.</div>
                <?php else: ?>
                    <form class="panel form" method="post" action="rental.php">
                        <div>
                            <label for="vehicle_id">Vehicle</label>
                            <select id="vehicle_id" name="vehicle_id" required>
                                <option value="">Select a vehicle</option>
                                <?php foreach ($vehicles as $vehicle): ?>
                                    <option value="<?php echo (int) $vehicle['id']; ?>" <?php echo $vehicleId === (int) $vehicle['id'] ? 'selected' : ''; ?>>
                                        <?php echo e($vehicle['name']); ?> — <?php echo e($vehicle['model']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-row">
                            <div>
                                <label for="travel_date">Start date</label>
                                <input id="travel_date" name="travel_date" type="date" min="<?php echo date('Y-m-d'); ?>" required value="<?php echo e($form['travel_date']); ?>">
                            </div>
                            <div>
                                <label for="rental_end_date">End date</label>
                                <input id="rental_end_date" name="rental_end_date" type="date" min="<?php echo date('Y-m-d'); ?>" required value="<?php echo e($form['rental_end_date']); ?>">
                            </div>
                        </div>

                        <div>
                            <label for="departure_time">Departure time</label>
                            <input id="departure_time" name="departure_time" type="time" step="60" required value="<?php echo e($form['departure_time']); ?>">
                        </div>

                        <div>
                            <label for="customer_name">Full name</label>
                            <input id="customer_name" name="customer_name" type="text" maxlength="100" required value="<?php echo e($form['customer_name']); ?>" autocomplete="name">
                        </div>

                        <div class="form-row">
                            <div>
                                <label for="customer_email">Email</label>
                                <input id="customer_email" name="customer_email" type="email" maxlength="150" required value="<?php echo e($form['customer_email']); ?>" autocomplete="email">
                            </div>
                            <div>
                                <label for="customer_phone">Phone</label>
                                <input id="customer_phone" name="customer_phone" type="tel" maxlength="20" required value="<?php echo e($form['customer_phone']); ?>" autocomplete="tel">
                            </div>
                        </div>

                        <div>
                            <label for="pickup_location">Pickup location</label>
                            <input id="pickup_location" name="pickup_location" type="text" maxlength="150" required value="<?php echo e($form['pickup_location']); ?>">
                        </div>

                        <div>
                            <label for="dropoff_location">Drop-off location (optional)</label>
                            <input id="dropoff_location" name="dropoff_location" type="text" maxlength="150" value="<?php echo e($form['dropoff_location']); ?>">
                        </div>

                        <div>
                            <label for="notes">Notes (optional)</label>
                            <textarea id="notes" name="notes" maxlength="500"><?php echo e($form['notes']); ?></textarea>
                        </div>

                        <div>
                            <button class="btn" type="submit">Submit rental request</button>
                            <a class="btn btn-ghost" href="vehicles.php">View fleet</a>
                        </div>
                    </form>
                <?php endif; ?>
            </div>

            <!-- Show selected vehicle details and rental price estimate. -->
            <div>
                <?php if ($selectedVehicle): ?>
                    <article class="card vehicle-card">
                        <div class="vehicle-photo">
                            <?php if (!empty($selectedVehicle['image_path'])): ?>
                                <img src="<?php echo e(vehicle_image_url((string)$selectedVehicle['image_path'])); ?>" alt="<?php echo e($selectedVehicle['name']); ?>">
                            <?php else: ?>
                                <div class="vehicle-placeholder">Green EV</div>
                            <?php endif; ?>
                        </div>
                        <p><span class="badge"><?php echo e(ucwords(str_replace('_', ' ', $selectedVehicle['vehicle_type']))); ?></span></p>
                        <h2><?php echo e($selectedVehicle['name']); ?></h2>
                        <p class="meta"><?php echo e($selectedVehicle['model']); ?></p>
                        <p class="meta">
                            <?php echo (int) $selectedVehicle['capacity']; ?> seats ·
                            <?php echo (int) $selectedVehicle['battery_range_km']; ?> km range
                        </p>
                        <?php if (!empty($selectedVehicle['description'])): ?>
                            <p><?php echo e($selectedVehicle['description']); ?></p>
                        <?php endif; ?>
                        <?php if ($selectedVehicle['hourly_rate'] !== null): ?>
                            <p>Hourly: <?php echo number_format((float) $selectedVehicle['hourly_rate']); ?> MMK</p>
                        <?php endif; ?>
                        <?php if ($selectedVehicle['daily_rate'] !== null): ?>
                            <p>Daily: <?php echo number_format((float) $selectedVehicle['daily_rate']); ?> MMK</p>
                            <p class="meta">Estimate for <?php echo $estimateDays; ?> day(s): <?php echo number_format((float) $selectedVehicle['daily_rate'] * $estimateDays); ?> MMK</p>
                        <?php endif; ?>
                        <p class="muted">This is a request only. Payment is not collected.</p>
                    </article>
                <?php else: ?>
                    <div class="card">
                        <h2>Choose a vehicle</h2>
                        <p>Select a vehicle from the form to see its details.</p>
                        <a class="btn" href="vehicles.php">Browse vehicles</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- Shared footer section -->
    <?php include('components/footer.php'); ?>
</body>

</html>
