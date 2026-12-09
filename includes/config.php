<?php
/**
 * Little Joys – Luxury Kids Salon
 * Site configuration. Contact details live here, not in the pages.
 */

date_default_timezone_set('Africa/Johannesburg');

$config = [
    'site_name'      => 'Little Joys',
    'tagline'        => 'Luxury Kids Salon',
    'site_url'       => 'https://littlejoyssalon.co.za',

    'phone_display'  => '079 227 2493',
    'phone_tel'      => '+27792272493',
    'whatsapp'       => '27792272493',

    'email'          => 'info@littlejoyssalon.co.za',

    'address_line1'  => 'Shop G-54A, Hemingways Mall',
    'city'           => 'East London',
    'province'       => 'Eastern Cape',
    'maps_query'     => 'Hemingways Mall East London',

    'hours' => [
        ['days' => 'Monday – Saturday', 'open' => '09:00', 'close' => '19:00'],
        ['days' => 'Sunday',            'open' => '09:00', 'close' => '17:00'],
    ],

    // Booking rules: clients pay a deposit or the full amount upfront
    'deposit_percent' => 40,

    // Online booking: when each day's appointments can start and must finish by.
    // 0 = Sunday … 6 = Saturday. Keep in step with 'hours' above.
    'booking' => [
        'open_hours' => [
            0 => ['09:00', '17:00'],
            1 => ['09:00', '19:00'],
            2 => ['09:00', '19:00'],
            3 => ['09:00', '19:00'],
            4 => ['09:00', '19:00'],
            5 => ['09:00', '19:00'],
            6 => ['09:00', '19:00'],
        ],
        'slot_minutes'       => 30,  // start times every 30 minutes
        'min_notice_minutes' => 60,  // same-day bookings at least 1 hour ahead
        'max_days_ahead'     => 90,
        'max_per_phone_day'  => 6,   // anti-spam: bookings one phone number can make per day

        // Email alert to the salon for every new online booking. Several: 'a@x.co.za, b@x.co.za'.
        // 'alert_from' must be a mailbox on the site's own domain, or mail may be rejected as spam.
        'alert_to'   => 'info@littlejoyssalon.co.za',
        'alert_from' => 'info@littlejoyssalon.co.za',
    ],

    // Bank details for the booking deposit (EFT). Confirm with client before going live.
    'bank' => [
        'bank_name'      => 'Capitec Business',
        'account_holder' => 'Little Joys (A Mqalo)',
        'account_number' => '2625628916',
        'branch_code'    => '450105',
        'account_type'   => 'Current (Entrepreneur)',
    ],

    // Social media (sameAs in the Google business schema, footer, contact page)
    'social' => [
        'instagram' => ['name' => 'Instagram', 'handle' => '@littlejoysalon', 'url' => 'https://www.instagram.com/littlejoysalon/'],
        'tiktok'    => ['name' => 'TikTok',    'handle' => '@little_joys09',  'url' => 'https://www.tiktok.com/@little_joys09'],
    ],

    'service_areas' => ['East London', 'Beacon Bay', 'Vincent', 'Nahoon', 'Gonubie', 'Abbotsford', 'Berea', 'Quigney'],
];

// Keep the development copy (development.mplai.co.za) out of Google
$config['noindex'] = stripos($_SERVER['HTTP_HOST'] ?? '', 'development.') !== false;

// Set by build-preview.php so internal links point at .html files in the static preview
if (!defined('STATIC_BUILD')) {
    define('STATIC_BUILD', false);
}
