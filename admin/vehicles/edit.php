<?php
// Create or update a vehicle and save an optional uploaded vehicle image.
require_once __DIR__ . '/../admin_helpers.php';
admin_require_login();

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$isEdit = $id > 0;
$errors = array();
$vehicle = array(
    'route_id' => '',
    'name' => '',
    'model' => '',
    'vehicle_type' => 'van',
    'service_mode' => 'both',
    'registration_no' => '',
    'capacity' => '',
    'battery_range_km' => '',
    'hourly_rate' => '',
    'daily_rate' => '',
    'image_path' => '',
    'description' => '',
    'status' => 'available',
);

if ($isEdit) {
    $stmt = db()->prepare('SELECT * FROM vehicles WHERE id = ? LIMIT 1');
    $stmt->execute(array($id));
    $vehicle = $stmt->fetch() ?: null;
    if (!$vehicle) {
        admin_flash_set('error', 'Vehicle not found.');
        admin_redirect('admin/vehicles/index.php');
    }
}

if (is_post()) {
    if (!admin_csrf_valid()) {
        $errors[] = 'Form expired. Please try again.';
    }

    $vehicle = array_merge($vehicle, $_POST);
    $errors = array_merge($errors, validate_vehicle($_POST));

    $routeId = trim((string)($_POST['route_id'] ?? ''));
    if ($routeId !== '' && !ctype_digit($routeId)) {
        $errors[] = 'Choose a valid route.';
    }

    // Validate the upload and keep the current image when no new file is selected.
    $imageFile = $_FILES['vehicle_image'] ?? array('error' => UPLOAD_ERR_NO_FILE);
    $errors = array_merge($errors, validate_image_upload($imageFile));
    $imagePath = (string)($vehicle['image_path'] ?? '');
    $uploadedImagePath = '';
    $oldImagePath = (string)($vehicle['image_path'] ?? '');

    if (!$errors && ($imageFile['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        $imageInfo = @getimagesize($imageFile['tmp_name']);
        $extensions = array(
            IMAGETYPE_JPEG => 'jpg',
            IMAGETYPE_PNG => 'png',
            IMAGETYPE_WEBP => 'webp',
        );
        $extension = $extensions[$imageInfo[2] ?? 0] ?? '';
        $uploadFolder = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'images';

        if ($extension === '') {
            $errors[] = 'Only JPEG, PNG, and WebP images are allowed.';
        } elseif (!is_dir($uploadFolder) && !mkdir($uploadFolder, 0755, true) && !is_dir($uploadFolder)) {
            $errors[] = 'The vehicle image folder could not be created.';
        } else {
            $fileName = bin2hex(random_bytes(16)) . '.' . $extension;
            $uploadedImagePath = 'images/' . $fileName;
            $imagePath = $uploadedImagePath;
            if (!move_uploaded_file($imageFile['tmp_name'], $uploadFolder . DIRECTORY_SEPARATOR . $fileName)) {
                $errors[] = 'The vehicle image could not be saved.';
                $uploadedImagePath = '';
                $imagePath = $oldImagePath;
            }
        }
    }

    if (!$errors && $routeId !== '') {
        $routeCheck = db()->prepare("SELECT id FROM routes WHERE id = ? AND status = 'active'");
        $routeCheck->execute(array((int)$routeId));
        if (!$routeCheck->fetch()) {
            $errors[] = 'Choose an active route.';
        }
    }

    if (!$errors) {
        try {
            $values = array(
                $routeId === '' ? null : (int)$routeId,
                str_trim($_POST['name']),
                str_trim($_POST['model']),
                str_trim($_POST['vehicle_type']),
                str_trim($_POST['service_mode']),
                str_trim($_POST['registration_no']),
                (int)$_POST['capacity'],
                (int)$_POST['battery_range_km'],
                ($_POST['hourly_rate'] ?? '') === '' ? null : (float)$_POST['hourly_rate'],
                ($_POST['daily_rate'] ?? '') === '' ? null : (float)$_POST['daily_rate'],
                $imagePath === '' ? null : $imagePath,
                str_trim($_POST['description'] ?? ''),
                str_trim($_POST['status'])
            );

            if ($isEdit) {
                $values[] = $id;
                $stmt = db()->prepare('UPDATE vehicles SET route_id=?, name=?, model=?, vehicle_type=?, service_mode=?, registration_no=?, capacity=?, battery_range_km=?, hourly_rate=?, daily_rate=?, image_path=?, description=?, status=? WHERE id=?');
            } else {
                $stmt = db()->prepare('INSERT INTO vehicles (route_id, name, model, vehicle_type, service_mode, registration_no, capacity, battery_range_km, hourly_rate, daily_rate, image_path, description, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
            }

            $stmt->execute($values);
            // Remove the previous uploaded image only after the database save succeeds.
            if ($uploadedImagePath !== '' && $oldImagePath !== '') {
                admin_remove_vehicle_image($oldImagePath);
            }
            admin_flash_set('success', $isEdit ? 'Vehicle updated.' : 'Vehicle added.');
            admin_redirect('admin/vehicles/index.php');
        } catch (PDOException $exception) {
            if ($uploadedImagePath !== '') {
                admin_remove_vehicle_image($uploadedImagePath);
            }
            error_log('Admin vehicle save failed: ' . $exception->getMessage());
            $errors[] = 'Vehicle could not be saved. The registration number may already exist.';
        }
    } elseif ($uploadedImagePath !== '') {
        admin_remove_vehicle_image($uploadedImagePath);
    }

    $vehicle['image_path'] = $oldImagePath;
}

try {
    $routes = db()->query("SELECT id, name, origin, destination FROM routes WHERE status = 'active' ORDER BY name")->fetchAll();
} catch (PDOException $exception) {
    error_log('Admin vehicle routes failed: ' . $exception->getMessage());
    $routes = array();
    $errors[] = 'Routes could not be loaded.';
}

$adminPageTitle = $isEdit ? 'Edit vehicle' : 'Add vehicle';
$adminActivePage = 'vehicles';
require __DIR__ . '/../admin_header.php';
?>
<div class="toolbar">
    <div>
        <p class="eyebrow">Vehicle details</p>
        <h1>
            <?php echo $isEdit ? 'Edit vehicle' : 'Add vehicle'; ?>
        </h1>
    </div>
    <a class="btn btn-ghost" href="<?php echo e(url('admin/vehicles/index.php')); ?>">Back</a>
</div>
<?php if ($errors): ?><div class="alert alert-error">
        <ul><?php foreach ($errors as $error): ?>
                <li><?php echo e($error); ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>
<form class="panel form" method="post" enctype="multipart/form-data" data-confirm="Save these vehicle details?">
    <input type="hidden" name="csrf_token" value="<?php echo e(admin_csrf_token()); ?>">
    <input type="hidden" name="id" value="<?php echo $id; ?>">
    <div class="form-row">
        <div>
            <label for="name">Vehicle name</label><input id="name" name="name" maxlength="120" required v
                alue="<?php echo e($vehicle['name']); ?>">
        </div>
        <div>
            <label for="model">Model</label>
            <input id="model" name="model" maxlength="80" required value="<?php echo e($vehicle['model']); ?>">
        </div>
    </div>
    <div class="form-row">
        <div>
            <label for="vehicle_type">Vehicle type</label>
            <select id="vehicle_type" name="vehicle_type"><?php foreach (array('express_bus', 'minibus', 'van', 'sedan', 'suv') as $option): ?>
                    <option value="<?php echo e($option); ?>"
                        <?php echo $vehicle['vehicle_type'] === $option ? ' selected' : ''; ?>>
                        <?php echo e(ucwords(str_replace('_', ' ', $option))); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label for="service_mode">Service mode</label>
            <select id="service_mode" name="service_mode">
                <?php foreach (array('express', 'rental', 'both') as $option): ?>
                    <option value="<?php echo e($option); ?>" <?php echo $vehicle['service_mode'] === $option ? ' selected' : ''; ?>>
                        <?php echo e(ucfirst($option)); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label for="status">Status</label>
            <select id="status" name="status">
                <?php foreach (array('available', 'maintenance', 'unavailable') as $option): ?>
                    <option value="<?php echo e($option); ?>" <?php echo $vehicle['status'] === $option ? ' selected' : ''; ?>>
                        <?php echo e(ucfirst($option)); ?>
                    </option><?php endforeach; ?>
            </select>
        </div>
    </div>
    <div class="form-row">
        <div>
            <label for="registration_no">Registration number</label>
            <input id="registration_no" name="registration_no" maxlength="30" required value="<?php echo e($vehicle['registration_no']); ?>">
        </div>
        <div>
            <label for="capacity">Capacity</label>
            <input id="capacity" type="number" name="capacity" min="1" max="80" required value="<?php echo e($vehicle['capacity']); ?>">
        </div>
        <div>
            <label for="battery_range_km">Battery range (km)</label>
            <input id="battery_range_km" type="number" name="battery_range_km" min="50" required value="<?php echo e($vehicle['battery_range_km']); ?>">
        </div>
    </div>
    <div class="form-row">
        <div>
            <label for="hourly_rate">Hourly rate (MMK, optional)</label>
            <input id="hourly_rate" type="number" step="0.01" min="0" name="hourly_rate" value="<?php echo e($vehicle['hourly_rate'] ?? ''); ?>">
        </div>
        <div><label for="daily_rate">Daily rate (MMK, optional)</label>
            <input id="daily_rate" type="number" step="0.01" min="0" name="daily_rate" value="<?php echo e($vehicle['daily_rate'] ?? ''); ?>">
        </div>
        <div><label for="route_id">Assigned route (optional)</label>
            <select id="route_id" name="route_id">
                <option value="">
                    No route assigned
                </option>
                <?php foreach ($routes as $route): ?>
                    <option value="<?php echo (int)$route['id']; ?>"
                        <?php echo (string)($vehicle['route_id'] ?? '') === (string)$route['id'] ? ' selected' : ''; ?>>
                        <?php echo e($route['name'] . ' — ' . $route['origin'] . ' to ' . $route['destination']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>
    <div>
        <label for="vehicle_image">Vehicle image (JPEG, PNG, or WebP)</label>
        <input id="vehicle_image"
            type="file" name="vehicle_image" accept="image/jpeg,image/png,image/webp">
        <?php if (!empty($vehicle['image_path'])): ?>
            <p class="muted">Current image</p>
            <img class="admin-vehicle-preview"
                src="<?php echo e(vehicle_image_url((string)$vehicle['image_path'])); ?>" alt="<?php echo e($vehicle['name']); ?>">
        <?php endif; ?>
    </div>
    <div>
        <label for="description">Description (optional)</label>
        <textarea id="description" name="description" rows="3">
            <?php echo e($vehicle['description'] ?? ''); ?>
        </textarea>
    </div>
    <button class="btn" type="submit">Save vehicle</button>
</form>
<?php require __DIR__ . '/../admin_footer.php'; ?>