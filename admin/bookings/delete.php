<?php
// Delete a booking and release its seats when it is an active shared-seat request.
require_once __DIR__ . '/../admin_helpers.php';
admin_require_login();

if (!is_post() || !admin_csrf_valid()) {
    admin_flash_set('error', 'Invalid request. Please try again.');
    admin_redirect('admin/bookings/index.php');
}

$id = (int)($_POST['id'] ?? 0);
if ($id < 1) {
    admin_flash_set('error', 'Choose a valid booking.');
    admin_redirect('admin/bookings/index.php');
}

$pdo = db();
try {
    $pdo->beginTransaction();
    $stmt = $pdo->prepare('SELECT id, booking_type, trip_id, seats, status FROM bookings WHERE id = ? FOR UPDATE');
    $stmt->execute(array($id));
    $booking = $stmt->fetch();

    if (!$booking) {
        $pdo->rollBack();
        admin_flash_set('error', 'Booking was not found.');
        admin_redirect('admin/bookings/index.php');
    }

    $isActive = in_array($booking['status'], array('pending', 'confirmed'), true);
    if ($isActive && $booking['booking_type'] === 'shared_seat' && !empty($booking['trip_id'])) {
        $tripStmt = $pdo->prepare('SELECT booked_seats FROM trips WHERE id = ? FOR UPDATE');
        $tripStmt->execute(array((int)$booking['trip_id']));
        $bookedSeats = $tripStmt->fetchColumn();
        if ($bookedSeats !== false) {
            $newBookedSeats = max(0, (int)$bookedSeats - (int)$booking['seats']);
            $seatUpdate = $pdo->prepare('UPDATE trips SET booked_seats = ? WHERE id = ?');
            $seatUpdate->execute(array($newBookedSeats, (int)$booking['trip_id']));
        }
    }

    $delete = $pdo->prepare('DELETE FROM bookings WHERE id = ?');
    $delete->execute(array($id));
    $pdo->commit();
    admin_flash_set('success', 'Booking deleted.');
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) { $pdo->rollBack(); }
    error_log('Admin booking delete failed: ' . $exception->getMessage());
    admin_flash_set('error', 'Booking could not be deleted.');
}
admin_redirect('admin/bookings/index.php');
