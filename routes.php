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
    <title>Routes | Green EV</title>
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
                <h1>Routes and free seats</h1>
                <p class="hero-copy">
                    Search scheduled EV express trips by origin, destination,
                    and travel date. Free seats are remaining seats on each departure.
                </p>
            </div>
        </div>
    </section>
    <!-- Header Section End -->

    <?php
    require_once __DIR__ . '/include/dbconnection.php';
    require_once __DIR__ . '/include/function.php';
    require_once __DIR__ . '/include/booking_validation.php';

    // Read search filters and check their values.
    $origin = str_trim($_GET['origin'] ?? '');
    $destination = str_trim($_GET['destination'] ?? '');
    $travelDate = str_trim($_GET['travel_date'] ?? '');
    $seatsText = str_trim($_GET['seats'] ?? '1');

    $seatsNeeded = 1;
    $hasSearch = isset($_GET['origin'])
        || isset($_GET['destination'])
        || isset($_GET['travel_date'])
        || isset($_GET['seats']);

    $searchErrors = array();
    $errors = '';
    $cities = array();
    $trips = array();
    $routes = array();

    if ($travelDate !== '') {
        $dateError = validate_date($travelDate, 'Travel date', true);

        if ($dateError !== null) {
            $searchErrors[] = $dateError;
        }
    }

    $seatError = validate_int_range(
        $seatsText === '' ? '1' : $seatsText,
        'Seats needed',
        1,
        10
    );

    if ($seatError !== null) {
        $searchErrors[] = $seatError;
    } else {
        $seatsNeeded = (int) ($seatsText === '' ? '1' : $seatsText);
    }

    // Load active cities, corridors, and matching departures.
    try {
        $citySql = "SELECT DISTINCT origin AS city
                FROM routes
                WHERE status = 'active'
                ORDER BY city";

        $cities = db()->query($citySql)->fetchAll(PDO::FETCH_COLUMN);

        $routeSql = "SELECT r.id, r.name, r.origin, r.destination,
                        r.distance_km, r.duration_minutes,
                        r.base_fare, r.description,
                        (
                            SELECT COUNT(*)
                            FROM trips t
                            WHERE t.route_id = r.id
                              AND t.status = 'scheduled'
                              AND t.departure_at >= NOW()
                              AND t.booked_seats < t.total_seats
                        ) AS open_trips
                 FROM routes r
                 WHERE r.status = 'active'
                 ORDER BY r.origin, r.destination";

        $routes = db()->query($routeSql)->fetchAll();

        // Reject a city pair that is not an active route.
        if ($origin !== '' && $destination !== '') {
            $routeCheck = db()->prepare(
                "SELECT id FROM routes WHERE status = 'active' AND origin = ? AND destination = ? LIMIT 1"
            );
            $routeCheck->execute(array($origin, $destination));
            if (!$routeCheck->fetch()) {
                $searchErrors[] = 'This route is not available. Choose an active route.';
            }
        }

        if ($hasSearch && empty($searchErrors)) {
            $sql = "SELECT t.id, t.departure_at, t.arrival_at,
                       t.total_seats, t.booked_seats, t.fare,
                       r.name AS route_name, r.origin, r.destination,
                       r.distance_km, v.name AS vehicle_name,
                       v.model AS vehicle_model
                FROM trips t
                INNER JOIN routes r ON r.id = t.route_id
                LEFT JOIN vehicles v ON v.id = t.vehicle_id
                WHERE t.status = 'scheduled'
                  AND r.status = 'active'
                  AND t.departure_at >= NOW()
                  AND (t.total_seats - t.booked_seats) >= :seats";

            $params = array('seats' => $seatsNeeded);

            if ($origin !== '') {
                $sql .= ' AND r.origin = :origin';
                $params['origin'] = $origin;
            }

            if ($destination !== '') {
                $sql .= ' AND r.destination = :destination';
                $params['destination'] = $destination;
            }

            if ($travelDate !== '') {
                $sql .= ' AND DATE(t.departure_at) = :travel_date';
                $params['travel_date'] = $travelDate;
            }

            $sql .= ' ORDER BY t.departure_at';

            $stmt = db()->prepare($sql);
            $stmt->execute($params);
            $trips = $stmt->fetchAll();
        }
    } catch (PDOException $ex) {
        $errors = 'Route information could not be loaded right now.'. $ex->getMessage();
    }

    $routeDescription = ($origin !== '') ? $origin : 'Any origin';
    $routeDescription .= ' to ' . (($destination !== '') ? $destination : 'any destination');
    ?>


    <!-- Route Section Start -->
    <section class="section">
        <div class="container">
            <form class="panel search-form" method="get" action="routes.php">
                <div class="form-row">
                    <div>
                        <label for="origin">Origin</label>
                        <select id="origin" name="origin">
                            <option value="">Any city</option>
                            <?php foreach ($cities as $city): ?>
                                <option value="<?php echo e($city); ?>"
                                    <?php echo $origin === $city ? 'selected' : ''; ?>>
                                    <?php echo e($city); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div>
                        <label for="destination">Destination</label>
                        <select id="destination" name="destination">
                            <option value="">Any destination</option>
                            <?php
                            $availableDestinations = array();
                            foreach ($routes as $route) {
                                if ($origin === '' || $route['origin'] === $origin) {
                                    $availableDestinations[] = $route['destination'];
                                }
                            }
                            $availableDestinations = array_values(array_unique($availableDestinations));
                            foreach ($availableDestinations as $city):
                            ?>
                                <option value="<?php echo e($city); ?>" <?php echo $destination === $city ? 'selected' : ''; ?>>
                                    <?php echo e($city); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="form-row">
                    <div>
                        <label for="travel_date">Travel date</label>
                        <input
                            id="travel_date"
                            name="travel_date"
                            type="date"
                            min="<?php echo date('Y-m-d'); ?>"
                            value="<?php echo e($travelDate); ?>">
                        <p class="help">Leave blank to show all upcoming departures.</p>
                    </div>

                    <div>
                        <label for="seats">Seats needed</label>
                        <input
                            id="seats"
                            name="seats"
                            type="number"
                            min="1"
                            max="10"
                            value="<?php echo e($seatsText); ?>">
                    </div>
                </div>

                <div>
                    <button class="btn" type="submit">Search free seats</button>
                    <a class="btn btn-ghost" href="routes.php">Reset</a>
                </div>
            </form>

            <?php if (!empty($searchErrors)): ?>
                <div class="alert alert-error" role="alert">
                    <ul>
                        <?php foreach ($searchErrors as $searchError): ?>
                            <li><?php echo e($searchError); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <?php if ($errors !== ''): ?>
                <div class="alert alert-error" role="alert">
                    <?php echo e($errors); ?>
                </div>
            <?php endif; ?>

            <?php if ($hasSearch && empty($searchErrors) && $errors === ''): ?>
                <div class="section-head">
                    <div>
                        <p class="eyebrow">Search results</p>
                        <h2>
                            Trips with at least <?php echo $seatsNeeded; ?>
                            free seat<?php echo $seatsNeeded === 1 ? '' : 's'; ?>
                        </h2>
                        <p class="muted">
                            <?php echo e($routeDescription); ?>
                            <?php if ($travelDate !== ''): ?>
                                on <?php echo e($travelDate); ?>
                            <?php endif; ?>
                        </p>
                    </div>
                </div>

                <?php if (empty($trips)): ?>
                    <div class="empty-state panel">
                        No trips have enough free seats for this search.
                        Try another date, city, or fewer seats.
                    </div>
                <?php else: ?>
                    <div class="table-wrap panel">
                        <table>
                            <thead>
                                <tr>
                                    <th>Route</th>
                                    <th>Departure</th>
                                    <th>Arrival</th>
                                    <th>Vehicle</th>
                                    <th>Free seats</th>
                                    <th>Fare</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($trips as $trip): ?>
                                    <?php
                                    $freeSeats = max(
                                        0,
                                        (int) $trip['total_seats'] - (int) $trip['booked_seats']
                                    );
                                    ?>
                                    <tr>
                                        <td>
                                            <strong>
                                                <?php echo e($trip['origin']); ?>
                                                →
                                                <?php echo e($trip['destination']); ?>
                                            </strong>
                                            <br>
                                            <span class="meta">
                                                <?php echo e($trip['route_name']); ?>
                                                · <?php echo e($trip['distance_km']); ?> km
                                            </span>
                                        </td>
                                        <td><?php echo e(date('d M Y, H:i', strtotime($trip['departure_at']))); ?></td>
                                        <td>
                                            <?php if ($trip['arrival_at'] !== null): ?>
                                                <?php echo e(date('d M Y, H:i', strtotime($trip['arrival_at']))); ?>
                                            <?php else: ?>
                                                <span class="muted">Not set</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if (!empty($trip['vehicle_name'])): ?>
                                                <?php echo e($trip['vehicle_name']); ?><br>
                                                <span class="meta"><?php echo e($trip['vehicle_model'] ?? ''); ?></span>
                                            <?php else: ?>
                                                <span class="muted">Coach to be assigned</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="badge">
                                                <?php echo $freeSeats; ?> / <?php echo (int) $trip['total_seats']; ?>
                                            </span>
                                        </td>
                                        <td><?php echo number_format((float) $trip['fare']); ?> MMK</td>
                                        <td>
                                            <a class="btn" href="booking.php?trip_id=<?php echo (int) $trip['id']; ?>&amp;seats=<?php echo $seatsNeeded; ?>">
                                                Book seats
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            <?php endif; ?>

            <div class="section-head spaced">
                <div>
                    <p class="eyebrow">Published corridors</p>
                    <h2>All active routes</h2>
                </div>
            </div>

            <?php if (empty($routes)): ?>
                <div class="empty-state panel">No active routes have been published yet.</div>
            <?php else: ?>
                <div class="card-grid">
                    <?php foreach ($routes as $route): ?>
                        <article class="card route-card">
                            <p class="badge"><?php echo (int) $route['open_trips']; ?> open trip(s)</p>
                            <h3><?php echo e($route['name']); ?></h3>
                            <p class="meta">
                                <?php echo e($route['origin']); ?>
                                to
                                <?php echo e($route['destination']); ?>
                            </p>
                            <p><?php echo e($route['description'] ?? ''); ?></p>
                            <p class="meta">
                                <?php echo e($route['distance_km']); ?> km
                                · <?php echo (int) $route['duration_minutes']; ?> min
                                · from <?php echo number_format((float) $route['base_fare']); ?> MMK
                            </p>
                            <p>
                                <a class="btn" href="routes.php?origin=<?php echo rawurlencode($route['origin']); ?>&amp;destination=<?php echo rawurlencode($route['destination']); ?>">
                                    See free seats
                                </a>
                            </p>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>
    <!-- Route section Start -->

    <script>
        // Show only destinations that have an active route from the selected origin.
        (function () {
            var originSelect = document.getElementById('origin');
            var destinationSelect = document.getElementById('destination');
            var routePairs = <?php
                echo json_encode(
                    array_map(function ($route) {
                        return array('origin' => $route['origin'], 'destination' => $route['destination']);
                    }, $routes),
                    JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT
                );
            ?>;

            if (!originSelect || !destinationSelect) return;

            originSelect.addEventListener('change', function () {
                var previousDestination = destinationSelect.value;
                var destinations = [];
                routePairs.forEach(function (route) {
                    if ((originSelect.value === '' || route.origin === originSelect.value)
                        && destinations.indexOf(route.destination) === -1) {
                        destinations.push(route.destination);
                    }
                });
                destinationSelect.innerHTML = '<option value="">Any destination</option>';
                destinations.forEach(function (city) {
                    var option = document.createElement('option');
                    option.value = city;
                    option.textContent = city;
                    destinationSelect.appendChild(option);
                });
                if (destinations.indexOf(previousDestination) !== -1) {
                    destinationSelect.value = previousDestination;
                }
            });
        })();
    </script>

    <?php include('components/footer.php') ?>
</body>

</html>