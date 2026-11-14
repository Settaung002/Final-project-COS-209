<?php
// Change booking status only through a POST request.
require_once __DIR__ . '/../admin_helpers.php';
require_once __DIR__ . '/../../include/email_helper.php';
admin_require_login();

if (!is_post()) {
    admin_redirect('admin/bookings/index.php');
}

if (!admin_csrf_valid()) {
    admin_flash_set('error', 'Your form expired. Please try again.');
    admin_redirect('admin/bookings/index.php');
}

$id = (int) ($_POST['id'] ?? 0);
$status = str_trim($_POST['status'] ?? '');
$errors = validate_booking_status($status);

if ($id < 1 || $errors !== array()) {
    admin_flash_set('error', $errors[0] ?? 'Choose a valid booking.');
    admin_redirect('admin/bookings/index.php');
}

$pdo = db();
try {
    $pdo->beginTransaction();

    // Lock the booking row to prevent simultaneous status changes.
    $stmt = $pdo->prepare('SELECT id, booking_type, trip_id, seats, status FROM bookings WHERE id = ? FOR UPDATE');
    $stmt->execute(array($id));
    $booking = $stmt->fetch();

    if (!$booking) {
        $pdo->rollBack();
        admin_flash_set('error', 'Booking was not found.');
        admin_redirect('admin/bookings/index.php');
    }

    $oldStatus = $booking['status'];
    $sendConfirmationEmail = $status === 'confirmed' && $oldStatus !== 'confirmed';
    $oldActive = in_array($oldStatus, array('pending', 'confirmed'), true);
    $newActive = in_array($status, array('pending', 'confirmed'), true);

    // Adjust booked seats when a shared-seat booking becomes active or inactive.
    if ($booking['booking_type'] === 'shared_seat' && !empty($booking['trip_id']) && $oldActive !== $newActive) {
        $tripStmt = $pdo->prepare('SELECT total_seats, booked_seats FROM trips WHERE id = ? FOR UPDATE');
        $tripStmt->execute(array((int) $booking['trip_id']));
        $trip = $tripStmt->fetch();

        if (!$trip) {
            throw new RuntimeException('The related trip could not be found.');
        }

        $seats = (int) $booking['seats'];
        $bookedSeats = (int) $trip['booked_seats'];

        if (!$oldActive && $newActive && $bookedSeats + $seats > (int) $trip['total_seats']) {
            throw new RuntimeException('There are not enough seats to reactivate this booking.');
        }

        $newBookedSeats = $newActive ? $bookedSeats + $seats : max(0, $bookedSeats - $seats);
        $seatUpdate = $pdo->prepare('UPDATE trips SET booked_seats = ? WHERE id = ?');
        $seatUpdate->execute(array($newBookedSeats, (int) $booking['trip_id']));
    }

    $update = $pdo->prepare('UPDATE bookings SET status = ? WHERE id = ?');
    $update->execute(array($status, $id));
    $pdo->commit();

    // Email the booking voucher only when the status first changes to confirmed.
    if ($sendConfirmationEmail) {
        $emailSent = false;
        try {
            $emailStmt = $pdo->prepare(
                "SELECT b.booking_ref, b.customer_name, b.customer_email, b.booking_type,
                        b.travel_date, b.departure_time, b.rental_end_date, b.seats,
                        b.pickup_location, b.dropoff_location,
                        r.origin, r.destination, v.name AS vehicle_name, t.departure_at
                 FROM bookings b
                 LEFT JOIN routes r ON r.id = b.route_id
                 LEFT JOIN vehicles v ON v.id = b.vehicle_id
                 LEFT JOIN trips t ON t.id = b.trip_id
                 WHERE b.id = ? LIMIT 1"
            );
            $emailStmt->execute(array($id));
            $emailBooking = $emailStmt->fetch();
            if ($emailBooking) $emailSent = send_booking_confirmation_email($emailBooking);
        } catch (Throwable $emailException) {
            error_log('Could not prepare booking confirmation email: ' . $emailException->getMessage());
        }

        if ($emailSent) {
            admin_flash_set('success', 'Booking confirmed and email sent to the customer.');
        } else {
            admin_flash_set('error', 'Booking is confirmed, but the email could not be sent. Check the mail settings.');
        }
    } else {
        admin_flash_set('success', 'Booking status updated.');
    }

    admin_redirect('admin/bookings/view.php?id=' . $id);
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log('Admin booking update failed: ' . $exception->getMessage());
    $message = $exception instanceof RuntimeException
        ? $exception->getMessage()
        : 'The booking status could not be updated.';
    admin_flash_set('error', $message);
    admin_redirect('admin/bookings/view.php?id=' . $id);
}
