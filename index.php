<?php
$loadError = null;
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
?>


<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Home | Ev Rental</title>
     <link rel="icon" href="css/favicon.svg">
    <?php include('components/link.php'); ?>
</head>

<body>
    <?php include ('include/dbconnection.php' )?>
    <?php include ('include/function.php') ?>

    <?php include ("components/nav_bar.php") ?>

    <!-- Database statistics section -->
    <?php
    $stats = [
        'routes' => 0,
        'vehicles' => 0,
        'trips' => 0,
    ];

    try {
        $pdo = Database::connect();

        $data = db()->query("SELECT COUNT(*) FROM routes");
        $stats['routes'] = (int) $data->fetchColumn();

        $vehicleStmt = $pdo->query("SELECT COUNT(*) FROM vehicles");
        $stats['vehicles'] = (int) $vehicleStmt->fetchColumn();

        $tripStmt = $pdo->query("SELECT COUNT(*) FROM trips");
        $stats['trips'] = (int) $tripStmt->fetchColumn();
    } catch (PDOException $ex) {
       error_log($ex->getMessage());
    }
    ?>
    <!-- data connect end -->

    <!-- Header Session Start -->
    <section class="home-hero">
        <div class="container hero-grid">
            <div>
                <p class="eyebrow">ev express Myanmar</p>
                <h1>Electric express and private rental across Myanmar</h1>
                <p class="hero-copy">
                    Green EV helps travellers book shared seats on scheduled coaches
                    or request a private electric vehicle. Search free seats, compare
                    the fleet, and send a booking request in a few steps.
                </p>
                <p>
                    <a class="btn" href="routes.php">Search routes</a>
                    <a class="btn btn-ghost" href="rental.php">Private rental</a>
                </p>
                <div class="stat-row">
                    <div class="stat"><b><?= (int) $stats['routes'] ?></b> Active routes</div>
                    <div class="stat"><b><?= (int) $stats['vehicles'] ?></b> Available vehicles</div>
                    <div class="stat"><b><?= (int) $stats['trips'] ?></b> Upcoming trips</div>
                </div>
            </div>
            <div class="hero-card">
                <h2>How it works</h2>
                <ol>
                    <li>Choose a route or a rental vehicle.</li>
                    <li>Check free seats on the next departure.</li>
                    <li>Submit a shared-seat or private-rental request.</li>
                    <li>Wait for an administrator to confirm.</li>
                </ol>
                <p class="muted">No payment is taken on this academic prototype. Requests stay pending until staff review them.</p>
            </div>
        </div>
    </section>
    <!-- Header Session End -->



    <!-- Error box -->
    <?php if (!empty($loadError)): ?>
        <section class="section">
            <div class="container">
                <div class="alert alert-error" role="alert"><?= e($loadError) ?></div>
            </div>
        </section>
    <?php endif; ?>
    <!-- Error box -->



   

    <!-- Popular routes data section -->
    <?php
    $featureroutes = [];
    try {
        $routeStmt = db()->query(
            "SELECT id, origin, destination, distance_km 
            FROM routes 
            ORDER BY origin, destination
            LIMIT 3"
        );
        $featureroutes = $routeStmt->fetchAll();
    } catch (PDOException $ex) {
        error_log($ex->getMessage());
    }
    ?>
     <!-- data connect end -->

 <!-- Routes Section Start -->
    <section class="section">
        <div class="container">
            <div class="section-head">
                <div>
                    <p class="eyebrow">express corridors</p>
                    <h2>Popular routes</h2>
                </div>
                <a class="btn btn-ghost" href="routes.php">all routes</a>
            </div>

            <?php if ($featureroutes === []): ?>
                <div class="empty-state panel">No active routes have been published yet.</div>
            <?php else: ?>
                <div class="card-grid">
                    <?php foreach ($featureroutes as $route): ?>
                        <div class="card route-card">
                            <p class="badge">express</p>
                            <h3><?php echo ($route['origin']) ?> to <?php echo ($route['destination']) ?> </h3>
                            <p class="meat">
                                <?php echo ($route['distance_km']) ?> km
                            </p>
                            <a class="btn" href="routes.php">check for seat</a>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

        </div>
    </section>
    <!-- Routes Section End -->



   
    <!-- Upcoming trips data section -->
    <?php
    $upcomingtrips = [];
    try {
        $tripStmt = db()->query(
            "SELECT t.id AS trip_id, t.departure_at, t.fare AS price,
                (t.total_seats - t.booked_seats) AS available_seats,
                r.origin, r.destination
         FROM trips t
         INNER JOIN routes r ON r.id = t.route_id
         WHERE t.status = 'scheduled' AND r.status = 'active' AND t.departure_at >= NOW()
         ORDER BY t.departure_at ASC
         LIMIT 4"
        );
        $upcomingtrips = $tripStmt->fetchAll();
    } catch (PDOException $ex) {
        error_log($ex->getMessage());
    }
    ?>
     <!-- data connect end -->

    <!-- Trip Section Start -->
    <section class="section">

        <div class="container">
            <div class="section-head">
                <div>
                    <p class="eyebrow">next departures</p>
                    <h2>trips with open seats</h2>
                </div>
                <a href="booking.php" class="btn btn-ghost">book a seat</a>
            </div>

            <?php if (empty($upcomingtrips)): ?>
                <div class="empty-state panel">no upcoming trip are scheduled</div>
            <?php else: ?>

                <div class="grid-2">
                    <?php foreach ($upcomingtrips as $trip): ?>

                        <div class="card trip-card">
                            <h3> <?php echo ($trip['origin']) ?> → <?php echo ($trip['destination']) ?> </h3>
                            <p class="meta">departure: <?= e($trip['departure_at']) ?></p>
                            <p>
                                <span>price: <strong><?php echo ($trip['price']) ?> MMK</strong></span>
                            </p>
                            <p>
                                available seat: <?php echo ($trip['available_seats']) ?> seat
                            </p>


                            <?php if ((int)$trip['available_seats'] > 0): ?>
                                <p>
                                    <a href="booking.php?trip_id=<?= (int)$trip['trip_id'] ?>" class="btn">Book a Seat</a>
                                </p>
                            <?php else: ?>
                                <p class="muted">This departure is full.</p>
                            <?php endif; ?>

                        </div>
                    <?php endforeach; ?>
                </div>

            <?php endif; ?>
        </div>

    </section>
    <!-- Trip Section End -->


    <!-- Rental vehicle data section -->
    <?php
    $rentalvehicle = [];

    try {
        $vehicleStmt = db()->query(
            "SELECT id AS vehicle_id, name AS model, registration_no AS plate_no, capacity AS seat_capacity, image_path AS image, status
         FROM vehicles
         WHERE status = 'available' AND service_mode IN ('rental', 'both')
         ORDER BY id ASC
         LIMIT 3"
        );
        $rentalvehicle = $vehicleStmt->fetchAll();
    } catch (PDOException $ex) {
        error_log($ex->getMessage());
    }
    ?>

    <!-- Vechical Section Start -->
    <section class="section">
        <div class="container">
            <div class="section-head">
                <div>
                    <p class="eyebrow">Private hire</p>
                    <h2>Rental vehicles</h2>
                </div>
                <a class="btn btn-ghost" href="vehicles.php">View fleet</a>
            </div>

            <?php if (empty($rentalvehicle)): ?>
                <div class="empty-state panel">No rental vehicles are available at the moment.</div>
            <?php else: ?>
                <div class="card-grid">

                    <?php foreach ($rentalvehicle as $vehicle): ?>
                        <div class="card vehicle-card">
                            <div class="vehicle-photo">

                                <?php if (!empty($vehicle['image'])): ?>
                                    <img src="<?php echo e(vehicle_image_url((string)$vehicle['image'])) ?>" alt="<?php echo e($vehicle['model']) ?>">
                                <?php endif; ?>

                            </div>
                            <h3><?php echo ($vehicle['model']) ?></h3>
                            <p class="meta">Plate: <?php echo ($vehicle['plate_no']) ?> · <?= (int) $vehicle['seat_capacity'] ?> seats</p>
                            <p>
                                <a class="btn" href="<?php echo ('rental.php?vehicle_id=' . (int) $vehicle['vehicle_id']) ?>">Request rental</a>
                            </p>
                        </div>

                    <?php endforeach; ?>

                </div>
            <?php endif; ?>
        </div>
    </section>
<!-- Vehicle Section end -->
    
    <?php include ('components/footer.php') ?>

</body>
</html>

