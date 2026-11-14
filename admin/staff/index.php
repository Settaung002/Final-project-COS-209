<?php
// List accounts; staff may add accounts but only administrators can edit or delete them.
require_once __DIR__ . '/../admin_helpers.php';
admin_require_login();

$adminPageTitle = 'Admin accounts';
$adminActivePage = 'staff';
$loadError = '';
try {
    $accounts = db()->query('SELECT id, username, email, position, created_at FROM admins ORDER BY id DESC')->fetchAll();
} catch (PDOException $exception) {
    error_log('Staff account list failed: ' . $exception->getMessage());
    $accounts = array();
    $loadError = 'Staff accounts could not be loaded.';
}
require __DIR__ . '/../admin_header.php';
?>
<div class="toolbar">
    <div>
        <p class="eyebrow">Access control</p>
        <h1>Admin accounts</h1>
    </div>
    <a class="btn" href="<?php echo e(url('admin/staff/edit.php')); ?>">Add account</a>

</div>
<?php if ($loadError !== ''): ?>
    <div class="alert alert-error"><?php echo e($loadError); ?></div><?php elseif (!$accounts): ?>
    <p class="empty-state panel">No accounts were found.</p>
<?php else: ?>
    <div class="table-wrap panel">
        <table>
            <thead>
                <tr>
                    <th>Username</th>
                    <th>Email</th>
                    <th>Position</th>
                    <th>Created</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($accounts as $account): ?>
                    <tr>
                        <td>
                            <?php echo e($account['username']); ?><?php echo (int)$account['id'] === (int)$_SESSION['admin_id'] ? ' (You)' : ''; ?>
                        </td>
                        <td>
                            <?php echo e($account['email']); ?>
                        </td>
                        <td>
                            <span class="badge"><?php echo ucfirst(admin_role_for_position((string)$account['position'])); ?>
                            </span>
                        </td>
                        <td>
                            <?php echo e($account['created_at']); ?>
                        </td>
                        <td>
                            <div class="admin-actions">
                            <?php if (admin_is_admin()): ?>
                                <a class="btn btn-ghost" href="<?php echo e(url('admin/staff/edit.php?id=' . (int)$account['id'])); ?>">Edit</a>
                                <?php if ((int)$account['id'] !== (int)$_SESSION['admin_id']): ?>
                                    <form method="post" action="<?php echo e(url('admin/staff/delete.php')); ?>"
                                        style="display:inline" data-confirm="Delete this account? The person will lose access.">
                                        <input type="hidden" name="csrf_token" value="<?php echo e(admin_csrf_token()); ?>">
                                        <input type="hidden" name="id" value="<?php echo (int)$account['id']; ?>">
                                        <button class="btn btn-ghost" type="submit">Delete</button>
                                    </form>
                                    <?php endif; ?><?php else: ?>
                                    <span class="muted">Create only</span>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
<?php require __DIR__ . '/../admin_footer.php'; ?>