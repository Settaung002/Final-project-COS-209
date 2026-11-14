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
    <title>Vehicles | Green EV</title>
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
                <h1>Electric fleet</h1>
                <p class="hero-copy">
                    Browse express coaches and private rental vehicles.
                    Filter by service type to find a shared-seat coach or a hire car.
                </p>
            </div>
        </div>
    </section>
    <!-- Header Section End -->

    <?php

    // Read and validate fleet filters.
    $mode = $_GET['mode'] ?? 'all';
    $type = $_GET['type'] ?? 'all';

    $mode = is_string($mode) ? $mode : 'all';
    $type = is_string($type) ? $type : 'all';

    $allowedModes = array('all', 'express', 'rental');
    $allowedTypes = array('all', 'express_bus', 'minibus', 'van', 'sedan', 'suv');

    if (!in_array($mode, $allowedModes, true)) {
        $mode = 'all';
    }

    if (!in_array($type, $allowedTypes, true)) {
        $type = 'all';
    }

    $vehicles = array();
    $errors = '';

    try {
        $sql = "SELECT v.id, v.name, v.model, v.vehicle_type, v.service_mode,
                   v.registration_no, v.capacity, v.battery_range_km,
                   v.hourly_rate, v.daily_rate, v.image_path, v.description,
                   r.name AS route_name, r.origin, r.destination
            FROM vehicles v
            LEFT JOIN routes r ON r.id = v.route_id
            WHERE v.status = 'available'";

        $params = array();

        if ($mode === 'express') {
            $sql .= " AND v.service_mode IN ('express', 'both')";
        } elseif ($mode === 'rental') {
            $sql .= " AND v.service_mode IN ('rental', 'both')";
        }

        if ($type !== 'all') {
            $sql .= ' AND v.vehicle_type = :vehicle_type';
            $params['vehicle_type'] = $type;
        }

        $sql .= ' ORDER BY v.name';

        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        $vehicles = $stmt->fetchAll();
    } catch (PDOException $ex) {
        error_log('Vehicle list query failed: ' . $ex->getMessage());
        $errors = 'Vehicle information could not be loaded right now.';
    }
    ?>
    <!-- Vehicles Section Start -->
    <section id="main" class="section">
        <div class="container">
            <form class="panel search-form" method="get" action="vehicles.php">
                <div class="form-row">
                    <div>
                        <label for="mode">Service</label>
                        <select id="mode" name="mode">
                            <option value="all" <?php echo $mode === 'all' ? 'selected' : ''; ?>>All services</option>
                            <option value="express" <?php echo $mode === 'express' ? 'selected' : ''; ?>>Express / shared seat</option>
                            <option value="rental" <?php echo $mode === 'rental' ? 'selected' : ''; ?>>Private rental</option>
                        </select>
                    </div>

                    <div>
                        <label for="type">Vehicle type</label>
                        <select id="type" name="type">
                            <option value="all" <?php echo $type === 'all' ? 'selected' : ''; ?>>All types</option>
                            <option value="express_bus" <?php echo $type === 'express_bus' ? 'selected' : ''; ?>>Express bus</option>
                            <option value="minibus" <?php echo $type === 'minibus' ? 'selected' : ''; ?>>Minibus</option>
                            <option value="van" <?php echo $type === 'van' ? 'selected' : ''; ?>>Van</option>
                            <option value="sedan" <?php echo $type === 'sedan' ? 'selected' : ''; ?>>Sedan</option>
                            <option value="suv" <?php echo $type === 'suv' ? 'selected' : ''; ?>>SUV</option>
                        </select>
                    </div>
                </div>

                <div>
                    <button class="btn" type="submit">Filter fleet</button>
                    <a class="btn btn-ghost" href="vehicles.php">Reset</a>
                </div>
            </form>

            <?php if ($errors !== ''): ?>
                <div class="alert alert-error" role="alert"><?php echo e($errors); ?></div>
            <?php elseif (empty($vehicles)): ?>
                <div class="empty-state panel">No vehicles match this filter. Try another service or type.</div>
            <?php else: ?>
                <p class="muted">
                    <?php echo count($vehicles); ?>
                    vehicle<?php echo count($vehicles) === 1 ? '' : 's'; ?> available.
                </p>

                <div class="card-grid">
                    <?php foreach ($vehicles as $vehicle): ?>
                        <article class="card vehicle-card">
                            <div class="vehicle-photo">
                                <?php if (!empty($vehicle['image_path'])): ?>
                                    <img src="<?php echo e(vehicle_image_url((string)$vehicle['image_path'])); ?>" alt="<?php echo e($vehicle['name']); ?>">
                                <?php else: ?>
                                    <div class="vehicle-placeholder">Green EV</div>
                                <?php endif; ?>
                            </div>

                            <p>
                                <span class="badge"><?php echo e(ucwords(str_replace('_', ' ', $vehicle['vehicle_type']))); ?></span>
                                <span class="badge badge-info"><?php echo e(ucfirst($vehicle['service_mode'])); ?></span>
                            </p>

                            <h2><?php echo e($vehicle['name']); ?></h2>
                            <p class="meta"><?php echo e($vehicle['model']); ?></p>

                            <?php if (!empty($vehicle['description'])): ?>
                                <p><?php echo e($vehicle['description']); ?></p>
                            <?php endif; ?>

                            <ul class="meta">
                                <li>Capacity: <?php echo (int) $vehicle['capacity']; ?> passengers</li>
                                <li>Range: <?php echo (int) $vehicle['battery_range_km']; ?> km</li>

                                <?php if (!empty($vehicle['route_name'])): ?>
                                    <li>Assigned route: <?php echo e($vehicle['origin']); ?> to <?php echo e($vehicle['destination']); ?></li>
                                <?php endif; ?>

                                <?php if ($vehicle['hourly_rate'] !== null): ?>
                                    <li>Hourly rate: <?php echo number_format((float) $vehicle['hourly_rate']); ?> MMK</li>
                                <?php endif; ?>

                                <?php if ($vehicle['daily_rate'] !== null): ?>
                                    <li>Daily rate: <?php echo number_format((float) $vehicle['daily_rate']); ?> MMK</li>
                                <?php endif; ?>
                            </ul>

                            <?php if (in_array($vehicle['service_mode'], array('rental', 'both'), true)): ?>
                                <a class="btn" href="rental.php?vehicle_id=<?php echo (int) $vehicle['id']; ?>">Request rental</a>
                            <?php else: ?>
                                <a class="btn btn-ghost" href="routes.php">Find a trip</a>
                            <?php endif; ?>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>
    <!-- Vehicle section -->

    <?php include('components/footer.php') ?>
</body>

</html>
