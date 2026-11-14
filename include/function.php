<?php

declare(strict_types=1);

// Escape text before displaying it in HTML.
if (!function_exists('e')) {
    function e(mixed $value): string
    {
        $text = is_scalar($value) ? (string) $value : '';
        return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
    }
}

// Return the shared database connection.
if (!function_exists('db')) {
    function db(): PDO
    {
        return Database::connect();
    }
}

// Add the active class when the current page matches the given page.
if (!function_exists('is_active')) {
    function is_active(string $pageName): void
    {
        $currentPage = basename((string) ($_SERVER['PHP_SELF'] ?? ''));

        if ($currentPage === $pageName) {
            echo 'active';
        }
    }
}

// Check whether the current request uses the POST method.
if (!function_exists('is_post')) {
    function is_post(): bool
    {
        return ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST';
    }
}

// Save submitted form values in the session.
if (!function_exists('old_set')) {
    function old_set(array $data): void
    {
        $_SESSION['_old'] = $data;
    }
}

// Remove saved form values from the session.
if (!function_exists('old_clear')) {
    function old_clear(): void
    {
        unset($_SESSION['_old']);
    }
}

// Return a saved form value, or its default value.
if (!function_exists('old')) {
    function old(string $key, mixed $default = ''): string
    {
        $value = $_SESSION['_old'][$key] ?? $default;

        return is_scalar($value) ? (string) $value : '';
    }
}

// Create a reference number for a booking.
if (!function_exists('generate_booking_ref')) {
    function generate_booking_ref(): string
    {
        return 'GEV-' . date('ymd') . strtoupper(substr(md5(uniqid((string) mt_rand(), true)), 0, 6));
    }
}

// Calculate the number of seats that are still free.
if (!function_exists('free_seats')) {
    function free_seats(int $total, int $booked): int
    {
        return max(0, $total - $booked);
    }
}

// Create a link using the project's base URL.
if (!function_exists('url')) {
    function url(string $path = ''): string
    {
        $baseUrl = '/php/Final-project-master';
        $path = ltrim($path, '/');

        if ($path === '') {
            return $baseUrl;
        }

        return $baseUrl . '/' . $path;
    }
}

// Create a safe URL for a project asset, such as a CSS file or image.
if (!function_exists('asset')) {
    function asset(string $path): string
    {
        return e(url($path));
    }
}

// Return a working link for images stored directly inside the images folder.
if (!function_exists('vehicle_image_url')) {
    function vehicle_image_url(string $imagePath): string
    {
        $imagePath = str_replace('\\', '/', trim($imagePath));
        $fileName = '';

        if (strpos($imagePath, 'images/') === 0
            || strpos($imagePath, 'uploads/vehicles/') === 0
            || preg_match('/^image([A-Za-z0-9_-]+\.(?:jpg|jpeg|png|webp))$/i', $imagePath, $matches)) {
            $fileName = isset($matches[1]) ? $matches[1] : basename($imagePath);
        }

        if ($fileName === '' || !preg_match('/^[A-Za-z0-9_-]+\.(?:jpg|jpeg|png|webp)$/i', $fileName)) {
            return '';
        }

        $imageFile = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'images' . DIRECTORY_SEPARATOR . $fileName;
        return is_file($imageFile) ? asset('images/' . $fileName) : '';
    }
}
