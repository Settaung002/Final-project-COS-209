<?php
// Send the customer their booking details after staff confirms the request.
function send_booking_confirmation_email(array $booking): bool
{
    $email = trim((string) ($booking['customer_email'] ?? ''));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) return false;

    $reference = preg_replace('/[^A-Za-z0-9_-]/', '', (string) ($booking['booking_ref'] ?? ''));
    $lines = array(
        'Your Green EV booking has been confirmed.', '',
        'Booking reference: ' . $reference,
        'Customer: ' . (string) ($booking['customer_name'] ?? ''),
        'Booking type: ' . str_replace('_', ' ', (string) ($booking['booking_type'] ?? '')),
    );

    if (($booking['booking_type'] ?? '') === 'shared_seat') {
        $lines[] = 'Route: ' . (string) ($booking['origin'] ?? '') . ' to ' . (string) ($booking['destination'] ?? '');
        if (!empty($booking['departure_at'])) $lines[] = 'Departure: ' . date('H:i', strtotime((string) $booking['departure_at']));
        $lines[] = 'Seats: ' . (int) ($booking['seats'] ?? 1);
    } else {
        $lines[] = 'Vehicle: ' . (string) ($booking['vehicle_name'] ?? '');
        $lines[] = 'Travel date: ' . (string) ($booking['travel_date'] ?? '');
        if (!empty($booking['departure_time'])) $lines[] = 'Departure time: ' . date('H:i', strtotime((string) $booking['departure_time']));
        if (!empty($booking['rental_end_date'])) $lines[] = 'End date: ' . (string) $booking['rental_end_date'];
    }
    if (!empty($booking['pickup_location'])) $lines[] = 'Pickup location: ' . (string) $booking['pickup_location'];
    if (!empty($booking['dropoff_location'])) $lines[] = 'Drop-off location: ' . (string) $booking['dropoff_location'];
    $lines[] = '';
    $lines[] = 'Thank you for choosing Green EV Express & Rental.';

    $headers = array('MIME-Version: 1.0', 'Content-Type: text/plain; charset=UTF-8');
    $from = trim((string) ini_get('sendmail_from'));
    if (filter_var($from, FILTER_VALIDATE_EMAIL)) $headers[] = 'From: Green EV Express <' . $from . '>';

    try {
        return mail($email, 'Green EV booking confirmed - ' . $reference, implode("\r\n", $lines), implode("\r\n", $headers));
    } catch (Throwable $exception) {
        error_log('Booking confirmation email failed: ' . $exception->getMessage());
        return false;
    }
}
