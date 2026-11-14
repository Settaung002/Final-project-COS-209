<?php

function str_trim(mixed $value): string
{
    return trim(is_scalar($value) ? (string) $value : '');
}

function collect_errors(array $checks): array
{
    $errors = array();
    foreach ($checks as $message) {
        if (is_string($message) && $message !== '') {
            $errors[] = $message;
        }
    }
    return $errors;
}

function validate_required(mixed $value, string $label): ?string
{
    return $value === '' ? $label . ' is required.' : null;
}

function validate_email(string $value, string $label = 'Email'): ?string
{
    if ($value === '' || !filter_var($value, FILTER_VALIDATE_EMAIL)) {
        return $label . ' must be a valid email address.';
    }
    return null;
}

function validate_phone(string $value, string $label = 'Phone'): ?string
{
    $digits = preg_replace('/\D/', '', $value);

    if (!preg_match('/^[0-9+\-\s]{8,20}$/', $value) || strlen((string) $digits) < 8 || strlen((string) $digits) > 15) {
        return $label . ' must contain 8 to 15 digits and may include + or -.';
    }

    return null;
}

function validate_int_range(mixed $value, string $label, int $min, int $max): ?string
{
    if (!is_numeric($value) || (string) (int) $value !== (string) $value) {
        return $label . ' must be a whole number.';
    }

    $n = (int) $value;
    if ($n < $min || $n > $max) {
        return $label . ' must be between ' . $min . ' and ' . $max . '.';
    }

    return null;
}

function validate_decimal(mixed $value, string $label, float $min = 0, float $max = 9999999): ?string
{
    if (!is_numeric($value)) {
        return $label . ' must be a number.';
    }

    $n = (float) $value;
    if ($n < $min || $n > $max) {
        return $label . ' must be between ' . $min . ' and ' . $max . '.';
    }

    return null;
}

function validate_date(string $value, string $label, bool $allowPast = false): ?string
{
    $dt = date_create_from_format('Y-m-d', $value);
    if (!$dt || $dt->format('Y-m-d') !== $value) {
        return $label . ' must be a valid date (YYYY-MM-DD).';
    }

    if (!$allowPast && $dt < date_create('today')) {
        return $label . ' cannot be in the past.';
    }

    return null;
}

function validate_enum(string $value, string $label, array $allowed): ?string
{
    if (!in_array($value, $allowed, true)) {
        return $label . ' is not a valid option.';
    }
    return null;
}

function validate_length(string $value, string $label, int $min, int $max): ?string
{
    $len = strlen($value);
    if ($len < $min || $len > $max) {
        return $label . ' must be between ' . $min . ' and ' . $max . ' characters.';
    }
    return null;
}

function validate_optional_length(string $value, string $label, int $max): ?string
{
    if ($value !== '' && strlen($value) > $max) {
        return $label . ' must be at most ' . $max . ' characters.';
    }
    return null;
}

function validate_login(array $data): array
{
    $username = str_trim($data['username'] ?? '');
    $password = (string) ($data['password'] ?? '');

    return collect_errors(array(
        validate_required($username, 'Username'),
        validate_required($password, 'Password'),
    ));
}

function validate_booking_customer(array $data): array
{
    $name = str_trim($data['customer_name'] ?? '');
    $email = str_trim($data['customer_email'] ?? '');
    $phone = str_trim($data['customer_phone'] ?? '');
    $pickup = str_trim($data['pickup_location'] ?? '');
    $dropoff = str_trim($data['dropoff_location'] ?? '');
    $notes = str_trim($data['notes'] ?? '');

    return collect_errors(array(
        validate_required($name, 'Full name'),
        $name !== '' ? validate_length($name, 'Full name', 2, 100) : null,
        validate_email($email),
        validate_phone($phone),
        $pickup !== '' ? validate_length($pickup, 'Pickup location', 2, 150) : null,
        $dropoff !== '' ? validate_length($dropoff, 'Drop-off location', 2, 150) : null,
        validate_optional_length($notes, 'Notes', 500),
    ));
}

function validate_shared_seat_booking(array $data): array
{
    $errors = validate_booking_customer($data);
    $seats = $data['seats'] ?? '';

    $seatError = validate_required((string) $seats, 'Number of seats');
    if ($seatError) {
        $errors[] = $seatError;
    } else {
        $range = validate_int_range($seats, 'Number of seats', 1, 10);
        if ($range) {
            $errors[] = $range;
        }
    }

    if (empty($data['trip_id']) || !is_numeric($data['trip_id'])) {
        $errors[] = 'Please choose a trip.';
    }

    return $errors;
}

function validate_rental_booking(array $data): array
{
    $errors = validate_booking_customer($data);
    $start = str_trim($data['travel_date'] ?? '');
    $end = str_trim($data['rental_end_date'] ?? '');

    if ($start === '') {
        $errors[] = 'Start date is required.';
    } else {
        $dateError = validate_date($start, 'Start date');
        if ($dateError) {
            $errors[] = $dateError;
        }
    }

    if ($end === '') {
        $errors[] = 'End date is required.';
    } else {
        $dateError = validate_date($end, 'End date');
        if ($dateError) {
            $errors[] = $dateError;
        }
    }

    if ($start !== '' && $end !== '' && $end < $start) {
        $errors[] = 'End date cannot be earlier than start date.';
    }

    // Require a valid time for the customer's rental departure.
    $departureTime = str_trim($data['departure_time'] ?? '');
    if ($departureTime === '') {
        $errors[] = 'Departure time is required.';
    } elseif (!preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $departureTime)) {
        $errors[] = 'Enter a valid departure time.';
    }

    if (empty($data['vehicle_id']) || !is_numeric($data['vehicle_id'])) {
        $errors[] = 'Please choose a vehicle.';
    }

    $pickup = str_trim($data['pickup_location'] ?? '');
    if ($pickup === '') {
        $errors[] = 'Pickup location is required for private rental.';
    }

    return $errors;
}

function validate_route(array $data): array
{
    $name = str_trim($data['name'] ?? '');
    $origin = str_trim($data['origin'] ?? '');
    $destination = str_trim($data['destination'] ?? '');
    $description = str_trim($data['description'] ?? '');
    $status = str_trim($data['status'] ?? '');

    $errors = collect_errors(array(
        validate_required($name, 'Route name'),
        $name !== '' ? validate_length($name, 'Route name', 3, 120) : null,
        validate_required($origin, 'Origin'),
        $origin !== '' ? validate_length($origin, 'Origin', 2, 100) : null,
        validate_required($destination, 'Destination'),
        $destination !== '' ? validate_length($destination, 'Destination', 2, 100) : null,
        validate_decimal($data['distance_km'] ?? '', 'Distance', 1, 5000),
        validate_int_range($data['duration_minutes'] ?? '', 'Duration', 10, 2000),
        validate_decimal($data['base_fare'] ?? '', 'Base fare', 0, 10000000),
        validate_optional_length($description, 'Description', 1000),
        validate_enum($status, 'Status', array('active', 'inactive')),
    ));

    if ($origin !== '' && $destination !== '' && strcasecmp($origin, $destination) === 0) {
        $errors[] = 'Origin and destination must be different.';
    }

    return $errors;
}

function validate_vehicle(array $data): array
{
    $name = str_trim($data['name'] ?? '');
    $model = str_trim($data['model'] ?? '');
    $reg = str_trim($data['registration_no'] ?? '');
    $description = str_trim($data['description'] ?? '');

    $errors = collect_errors(array(
        validate_required($name, 'Vehicle name'),
        $name !== '' ? validate_length($name, 'Vehicle name', 2, 120) : null,
        validate_required($model, 'Model'),
        $model !== '' ? validate_length($model, 'Model', 2, 80) : null,
        validate_enum(str_trim($data['vehicle_type'] ?? ''), 'Vehicle type', array('express_bus', 'van', 'sedan', 'suv', 'minibus')),
        validate_enum(str_trim($data['service_mode'] ?? ''), 'Service mode', array('express', 'rental', 'both')),
        validate_required($reg, 'Registration number'),
        $reg !== '' ? validate_length($reg, 'Registration number', 4, 30) : null,
        validate_int_range($data['capacity'] ?? '', 'Capacity', 1, 80),
        validate_int_range($data['battery_range_km'] ?? '', 'Battery range', 50, 2000),
        validate_enum(str_trim($data['status'] ?? ''), 'Status', array('available', 'maintenance', 'unavailable')),
        validate_optional_length($description, 'Description', 1000),
    ));

    $hourly = str_trim((string) ($data['hourly_rate'] ?? ''));
    $daily = str_trim((string) ($data['daily_rate'] ?? ''));
    $mode = str_trim($data['service_mode'] ?? '');

    if ($hourly !== '') {
        $err = validate_decimal($hourly, 'Hourly rate', 0, 10000000);
        if ($err) {
            $errors[] = $err;
        }
    }

    if ($daily !== '') {
        $err = validate_decimal($daily, 'Daily rate', 0, 10000000);
        if ($err) {
            $errors[] = $err;
        }
    }

    if (in_array($mode, array('rental', 'both'), true) && $hourly === '' && $daily === '') {
        $errors[] = 'Rental vehicles need an hourly rate or a daily rate.';
    }

    return $errors;
}

function validate_trip(array $data): array
{
    $errors = array();

    if (empty($data['route_id']) || !is_numeric($data['route_id'])) {
        $errors[] = 'Please choose a route.';
    }

    $departure = str_trim($data['departure_at'] ?? '');
    if ($departure === '') {
        $errors[] = 'Departure date and time is required.';
    } elseif (!date_create($departure)) {
        $errors[] = 'Departure must be a valid date and time.';
    }

    $seatError = validate_int_range($data['total_seats'] ?? '', 'Total seats', 1, 80);
    if ($seatError) {
        $errors[] = $seatError;
    }

    $fareError = validate_decimal($data['fare'] ?? '', 'Fare', 0, 10000000);
    if ($fareError) {
        $errors[] = $fareError;
    }

    $statusError = validate_enum(str_trim($data['status'] ?? ''), 'Status', array('scheduled', 'boarding', 'departed', 'cancelled'));
    if ($statusError) {
        $errors[] = $statusError;
    }

    return $errors;
}

function validate_booking_status(string $status): array
{
    return collect_errors(array(
        validate_enum($status, 'Booking status', array('pending', 'confirmed', 'cancelled', 'completed')),
    ));
}

function validate_image_upload(array $file): array
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return array();
    }

    if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        return array('The image could not be uploaded. Check the file type and the server upload settings.');
    }

    $tmp = $file['tmp_name'] ?? '';
    if (!is_string($tmp) || $tmp === '' || !is_uploaded_file($tmp)) {
        return array('Invalid image upload.');
    }

    $info = @getimagesize($tmp);
    if ($info === false) {
        return array('The file is not a valid image.');
    }

    $allowed = array(IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP);
    if (!in_array($info[2] ?? 0, $allowed, true)) {
        return array('Only JPEG, PNG, and WebP images are allowed.');
    }

    return array();
}
