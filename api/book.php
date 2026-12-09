<?php
/**
 * POST api/book.php  (JSON body from assets/js/booking.js)
 * Stores the booking as "pending" and holds the stylist's time.
 * The salon confirms it in the admin page once the payment reflects.
 */
require __DIR__ . '/../includes/booking.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    json_response(['ok' => false, 'error' => 'Method not allowed'], 405);
}
if (!booking_enabled()) {
    json_response(['ok' => false, 'enabled' => false, 'error' => 'Online booking is not available.'], 503);
}

$raw = file_get_contents('php://input', false, null, 0, 20000);
$in  = json_decode($raw ?: '', true);
if (!is_array($in)) {
    json_response(['ok' => false, 'error' => 'Could not read the booking.'], 400);
}

try {
    $result = booking_create($in, $_SERVER['REMOTE_ADDR'] ?? '');
} catch (Throwable $e) {
    error_log('Little Joys booking: ' . $e->getMessage());
    json_response(['ok' => false, 'error' => 'Something went wrong saving your booking. Please try again or WhatsApp us.'], 500);
}

if (!$result['ok']) {
    $status = $result['status'];
    unset($result['status']);
    json_response($result, $status);
}
booking_send_alert($result, $in); // email the salon; a failed email doesn't fail the booking
json_response($result, 201);
