<?php
// Create a route or update an existing route.
require_once __DIR__ . '/../admin_helpers.php';
admin_require_login();
$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$isEdit = $id > 0;
$route = array('name' => '', 'origin' => '', 'destination' => '', 'distance_km' => '', 'duration_minutes' => '', 'base_fare' => '', 'description' => '', 'status' => 'active');
$errors = array();
if ($isEdit) {
    $stmt = db()->prepare('SELECT * FROM routes WHERE id = ?');
    $stmt->execute(array($id));
    $route = $stmt->fetch() ?: null;
    if (!$route) {
        admin_flash_set('error', 'Route not found.');
        admin_redirect('admin/routes/index.php');
    }
}
if (is_post()) {
    if (!admin_csrf_valid()) {
        $errors[] = 'Form expired. Please try again.';
    }
    $route = array_merge($route, $_POST);
    $errors = array_merge($errors, validate_route($_POST));
    if (!$errors) {
        try {
            $values = array(str_trim($_POST['name']), str_trim($_POST['origin']), str_trim($_POST['destination']), (float) $_POST['distance_km'], (int) $_POST['duration_minutes'], (float) $_POST['base_fare'], str_trim($_POST['description'] ?? ''), str_trim($_POST['status']));
            if ($isEdit) {
                $values[] = $id;
                $stmt = db()->prepare('UPDATE routes SET name=?, origin=?, destination=?, distance_km=?, duration_minutes=?, base_fare=?, description=?, status=? WHERE id=?');
            } else {
                $stmt = db()->prepare('INSERT INTO routes (name,origin,destination,distance_km,duration_minutes,base_fare,description,status) VALUES (?,?,?,?,?,?,?,?)');
            }
            $stmt->execute($values);
            admin_flash_set('success', $isEdit ? 'Route updated.' : 'Route added.');
            admin_redirect('admin/routes/index.php');
        } catch (PDOException $exception) {
            error_log('Admin route save failed: ' . $exception->getMessage());
            $errors[] = 'Route could not be saved. Check that the information is unique and valid.';
        }
    }
}
$adminPageTitle = $isEdit ? 'Edit route' : 'Add route';
$adminActivePage = 'routes';
require __DIR__ . '/../admin_header.php';
?>
<div class="toolbar">
    <div>
        <p class="eyebrow">Route details</p>
        <h1><?php echo $isEdit ? 'Edit route' : 'Add route'; ?></h1>
    </div>
    <a class="btn btn-ghost" href="<?php echo e(url('admin/routes/index.php')); ?>">Back</a>
</div>
<?php if ($errors): ?><div class="alert alert-error">
        <ul><?php foreach ($errors as $error): ?><li><?php echo e($error); ?></li><?php endforeach; ?></ul>
    </div><?php endif; ?>
<form class="panel form" method="post"><input type="hidden" name="csrf_token" value="<?php echo e(admin_csrf_token()); ?>"><input type="hidden" name="id" value="<?php echo $id; ?>">
    <div class="form-row">
        <div>
            <label>Route name</label><input name="name" required maxlength="120" value="<?php echo e($route['name']); ?>">
        </div>
        <div>
            <label>Status</label><select name="status">
                <option value="active" <?php echo $route['status'] === 'active' ? ' selected' : ''; ?>>
                    Active
                </option>
                <option value="inactive" <?php echo $route['status'] === 'inactive' ? ' selected' : ''; ?>>
                    Inactive
                </option>
            </select>
        </div>
    </div>
    <div class="form-row">
        <div>
            <label>Origin</label>
            <input name="origin" required value="<?php echo e($route['origin']); ?>">
        </div>
        <div>
            <label>Destination</label>
            <input name="destination" required value="<?php echo e($route['destination']); ?>">
        </div>
    </div>
    <div class="form-row">
        <div>
            <label>Distance (km)</label>
            <input type="number" step="0.01" min="1" name="distance_km" required value="<?php echo e($route['distance_km']); ?>">
        </div>
        <div>
            <label>Duration (minutes)</label>
            <input type="number" min="10" name="duration_minutes" required value="<?php echo e($route['duration_minutes']); ?>">
        </div>
        <div>
            <label>Base fare (MMK)</label>
            <input type="number" step="0.01" min="0" name="base_fare"
                required value="<?php echo e($route['base_fare']); ?>">
        </div>
    </div>
    <div>
        <label>Description</label>
        <textarea name="description" rows="3"><?php echo e($route['description']); ?></textarea>
    </div>
    <button class="btn" type="submit">Save route</button>
</form>
<?php require __DIR__ . '/../admin_footer.php'; ?>