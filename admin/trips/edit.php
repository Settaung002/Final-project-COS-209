<?php
// Create a trip or update an existing trip.
require_once __DIR__ . '/../admin_helpers.php';
admin_require_login();
$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$isEdit = $id > 0;
$errors = array();
$trip = array(
    'route_id' => '',
    'vehicle_id' => '',
    'departure_at' => '',
    'arrival_at' => '',
    'total_seats' => '',
    'fare' => '',
    'status' => 'scheduled'
);
if ($isEdit) {
    $stmt = db()->prepare('SELECT * FROM trips WHERE id=?');
    $stmt->execute(array($id));
    $trip = $stmt->fetch() ?: null;
    if (!$trip) {
        admin_flash_set('error', 'Trip not found.');
        admin_redirect('admin/trips/index.php');
    }
}
if (is_post()) {
    if (!admin_csrf_valid()) {
        $errors[] = 'Form expired. Please try again.';
    }
    $trip = array_merge($trip, $_POST);
    $errors = array_merge($errors, validate_trip($_POST));
    $vehicleId = trim((string)($_POST['vehicle_id'] ?? ''));
    if ($vehicleId !== '' && !ctype_digit($vehicleId)) {
        $errors[] = 'Choose a valid vehicle.';
    }
    if (!$errors) {
        $pdo = db();
        try {
            $pdo->beginTransaction();
            $routeCheck = $pdo->prepare("SELECT id FROM routes WHERE id=? AND status='active'");
            $routeCheck->execute(array((int)$_POST['route_id']));
            if (!$routeCheck->fetch()) {
                $errors[] = 'Choose an active route.';
            }
            if ($vehicleId !== '') {
                $vehicleCheck = $pdo->prepare("SELECT id FROM vehicles WHERE id=? AND status='available'");
                $vehicleCheck->execute(array((int)$vehicleId));
                if (!$vehicleCheck->fetch()) {
                    $errors[] = 'Choose an available vehicle.';
                }
            }
            $oldBooked = 0;
            if ($isEdit) {
                $lock = $pdo->prepare('SELECT booked_seats FROM trips WHERE id=? FOR UPDATE');
                $lock->execute(array($id));
                $oldBooked = (int)$lock->fetchColumn();
            }
            if ((int)$_POST['total_seats'] < $oldBooked) {
                $errors[] = 'Total seats cannot be less than seats already booked.';
            }
            if (!$errors) {
                $values = array(
                    (int)$_POST['route_id'],
                    $vehicleId === '' ? null : (int)
                    $vehicleId,
                    str_replace('T', ' ', $_POST['departure_at']),
                    ($_POST['arrival_at'] ?? '') === '' ? null : str_replace('T', ' ', $_POST['arrival_at']),
                    (int)$_POST['total_seats'],
                    (float)$_POST['fare'],
                    str_trim($_POST['status'])
                );
                if ($isEdit) {
                    $values[] = $id;
                    $stmt = $pdo->prepare('UPDATE trips SET route_id=?,vehicle_id=?,departure_at=?,arrival_at=?,total_seats=?,fare=?,status=? WHERE id=?');
                } else {
                    $stmt = $pdo->prepare('INSERT INTO trips (route_id,vehicle_id,departure_at,arrival_at,total_seats,fare,status) VALUES (?,?,?,?,?,?,?)');
                }
                $stmt->execute($values);
                $pdo->commit();
                admin_flash_set('success', $isEdit ? 'Trip updated.' : 'Trip added.');
                admin_redirect('admin/trips/index.php');
            }
            $pdo->rollBack();
        } catch (PDOException $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Admin trip save failed: ' . $exception->getMessage());
            $errors[] = 'Trip could not be saved. Check the selected route, vehicle, and time.';
        }
    }
}
try {
    $routes = db()->query("SELECT id,name,origin,destination FROM routes 
    WHERE status='active' ORDER BY name")->fetchAll();
    $vehicles = db()->query("SELECT id,name,registration_no FROM vehicles
     WHERE status='available' ORDER BY name")->fetchAll();
} catch (PDOException $exception) {
    $routes = array();
    $vehicles = array();
    $errors[] = 'Routes and vehicles could not be loaded.';
}
$adminPageTitle = $isEdit ? 'Edit trip' : 'Add trip';
$adminActivePage = 'trips';
require __DIR__ . '/../admin_header.php';
?>
<div class="toolbar">
    <div>
        <p class="eyebrow">Departure details</p>
        <h1>
            <?php echo $isEdit ? 'Edit trip' : 'Add trip'; ?>
        </h1>
    </div>
    <a class="btn btn-ghost" href="<?php echo e(url('admin/trips/index.php')); ?>">Back</a>
</div>
<?php if ($errors): ?>
    <div class="alert alert-error">
        <ul>
            <?php foreach ($errors as $error): ?>
                <li><?php echo e($error); ?>
                </li><?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>
<form class="panel form" method="post" data-confirm="Save these trip details?">
    <input type="hidden" name="csrf_token" value="<?php echo e(admin_csrf_token()); ?>">
    <input type="hidden" name="id" value="<?php echo $id; ?>">
    <div>
        <label>Route</label>
        <select name="route_id" required>
            <option value="">Choose route</option><?php foreach ($routes as $route): ?>
                <option value="<?php echo (int)$route['id']; ?>" <?php echo (string)$trip['route_id'] === (string)$route['id'] ? ' selected' : ''; ?>>
                    <?php echo e($route['name'] . ' — ' . $route['origin'] . ' to '
                                                            . $route['destination']); ?></option><?php endforeach; ?>
        </select>
    </div>
    <div>
        <label>Vehicle (optional)</label>
        <select name="vehicle_id">
            <option value="">Assign later</option>
            <?php foreach ($vehicles as $vehicle): ?>
                <option value="<?php echo (int)$vehicle['id']; ?>"
                    <?php echo (string)($trip['vehicle_id'] ?? '') === (string)$vehicle['id'] ?
                        ' selected' : ''; ?>><?php echo e($vehicle['name'] . ' (' . $vehicle['registration_no'] . ')'); ?>
                </option><?php endforeach; ?>
        </select>
    </div>
    <div class="form-row">
        <div>
            <label>Departure</label>
            <input type="datetime-local" name="departure_at" required value="<?php echo e(str_replace(' ', 'T', substr((string)$trip['departure_at'], 0, 16))); ?>">
        </div>
        <div>
            <label>Arrival (optional)</label>
            <input type="datetime-local" name="arrival_at" value="<?php echo e(str_replace(' ', 'T', substr((string)($trip['arrival_at'] ?? ''), 0, 16))); ?>">
        </div>
    </div>
    <div class="form-row">
        <div>
            <label>Total seats</label>
            <input type="number" min="1" max="80" name="total_seats" required value="<?php echo e($trip['total_seats']); ?>">
        </div>
        <div><label>Fare (MMK)</label>
            <input type="number" min="0" step="0.01" name="fare" required value="<?php echo e($trip['fare']); ?>">
        </div>
        <div><label>Status</label>
            <select name="status"><?php foreach (array('scheduled', 'boarding', 'departed', 'cancelled') as $option): ?>
                    <option value="<?php echo e($option); ?>"
                        <?php echo $trip['status'] === $option ? ' selected' : ''; ?>>
                        <?php echo e(ucfirst($option)); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>
    <button class="btn" type="submit">Save trip</button>
</form>
<?php require __DIR__ . '/../admin_footer.php'; ?>