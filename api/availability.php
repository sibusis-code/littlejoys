<?php
/**
 * GET api/availability.php?date=2026-12-24&service=hair:knotless&length=long&extras=undo,detangle&beads=2
 * Which stylists have time for this service on this date, and their free start times.
 * Only free times are returned, never anything about other clients' bookings.
 */
require __DIR__ . '/../includes/booking.php';

if (!booking_enabled()) {
    json_response(['enabled' => false]);
}

$in = [
    'service' => $_GET['service'] ?? '',
    'length'  => $_GET['length'] ?? '',
    'beads'   => $_GET['beads'] ?? 0,
    'extras'  => array_filter(explode(',', (string) ($_GET['extras'] ?? ''))),
];

// Length isn't needed to know the time a hairstyle takes; use any length if not picked yet
if (str_starts_with($in['service'], 'hair:') && $in['length'] === '') {
    $in['length'] = array_key_first($lengths);
}

$svc = booking_resolve($in);
if (isset($svc['error'])) {
    json_response(['enabled' => true, 'error' => $svc['error']], 422);
}

$day = booking_valid_date((string) ($_GET['date'] ?? ''));
if (!$day) {
    json_response(['enabled' => true, 'error' => 'Please choose a date from today onwards.'], 422);
}

try {
    $staff = booking_availability($day, $svc['minutes'], $svc['role']);
} catch (Throwable $e) {
    error_log('Little Joys availability: ' . $e->getMessage());
    json_response(['enabled' => false]);
}

$list = [];
foreach ($staff as $id => $s) {
    $list[] = [
        'id'          => $id,
        'name'        => $s['name'],
        'times'       => array_map('min_to_time', $s['times']),
        'fullyBooked' => !$s['times'],
    ];
}

json_response([
    'enabled' => true,
    'date'    => $day->format('Y-m-d'),
    'closed'  => booking_day_hours($day) === null,
    'minutes' => $svc['minutes'],
    'role'    => $svc['role'],
    'staff'   => $list,
]);
