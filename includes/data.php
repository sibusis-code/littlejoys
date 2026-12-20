<?php
/**
 * Services, prices, estimated times and staff — single source for the price list,
 * the booking form and the booking backend (includes/booking.php).
 * 'minutes' are estimates: shown to clients and used to block the stylist's time.
 */

// Hairstyles, freehand and other services are booked with one of these stylists (id => name)
$stylists = [
    'thuli'     => 'Thuli',
    'yongama'   => 'Yongama',
    'zosuliwe'  => 'Zosuliwe',
    'qaqambile' => 'Qaqambile',
];

$hairstyleMinutes = 180; // all braid styles: about 3 hours

$hairstyles = [
    ['id' => 'braids',        'name' => 'Braids',                       'prices' => ['medium' => 450, 'long' => 500, 'extra_long' => 600]],
    ['id' => 'knotless',      'name' => 'Knotless Braids',              'prices' => ['medium' => 480, 'long' => 530, 'extra_long' => 650]],
    ['id' => 'goddess',       'name' => 'Goddess Braids',               'prices' => ['medium' => 550, 'long' => 650, 'extra_long' => 750]],
    ['id' => 'lemonade',      'name' => 'Lemonade Braids',              'prices' => ['medium' => 550, 'long' => 650, 'extra_long' => 750]],
    ['id' => 'carrot',        'name' => 'Carrot Braids',                'prices' => ['medium' => 600, 'long' => 600, 'extra_long' => 600]],
    ['id' => 'straight-up',   'name' => 'Straight Up',                  'prices' => ['medium' => 480, 'long' => 480, 'extra_long' => 480]],
    ['id' => 'straight-back', 'name' => 'Straight Back',                'prices' => ['medium' => 430, 'long' => 430, 'extra_long' => 430]],
];
foreach ($hairstyles as &$style) {
    $style['minutes'] = $style['minutes'] ?? $hairstyleMinutes;
}
unset($style);

$lengths = [
    'medium'     => 'Medium',
    'long'       => 'Long',
    'extra_long' => 'Extra Long',
];

// 'extras' => true: the extras below can be added (freehand styles)
$otherServices = [
    ['id' => 'freehand-styled', 'name' => 'Freehand Styled', 'price' => 350, 'minutes' => 90, 'extras' => true],
    ['id' => 'freehand-simple', 'name' => 'Freehand Simple', 'price' => 300, 'minutes' => 90, 'extras' => true],
    ['id' => 'undoing',         'name' => 'Undoing',         'price' => 100, 'minutes' => 60],
    ['id' => 'relaxer',         'name' => 'Relaxer',         'price' => 200, 'minutes' => 60],
    ['id' => 'treatment',       'name' => 'Treatment',       'price' => 200, 'minutes' => 60],
    ['id' => 'dye',             'name' => 'Dye',             'price' => 100, 'minutes' => 60],
    ['id' => 'wash-only',       'name' => 'Wash Only',       'price' => 100, 'minutes' => 30],
];

// Extras on top of a hairstyle or freehand style.
// 'qty' => true: client picks a number (packs of beads). 'minutes': time added to the booking.
$addOns = [
    ['id' => 'beads',     'name' => 'Beads',     'price' => 20,  'unit' => 'per pack', 'qty' => true,  'minutes' => 0],
    ['id' => 'curls',     'name' => 'Add Curls', 'price' => 50,  'unit' => '',         'qty' => false, 'minutes' => 0],
    ['id' => 'undo',      'name' => 'Undo',      'price' => 100, 'unit' => '',         'qty' => false, 'minutes' => 0],
    ['id' => 'treatment', 'name' => 'Treatment', 'price' => 200, 'unit' => '',         'qty' => false, 'minutes' => 0],
    ['id' => 'detangle',  'name' => 'Detangle',  'price' => 150, 'unit' => '',         'qty' => false, 'minutes' => 0],
];

// Matthew is the only barber: barber services are always booked with him
$barber = [
    'id'       => 'matthew',
    'stylist'  => 'Matthew',
    'services' => [
        ['id' => 'low-fade',   'name' => 'Low Fade',   'price' => 150, 'minutes' => 30],
        ['id' => 'mid-fade',   'name' => 'Mid Fade',   'price' => 150, 'minutes' => 30],
        ['id' => 'high-fade',  'name' => 'High Fade',  'price' => 150, 'minutes' => 30],
        ['id' => 'taper-fade', 'name' => 'Taper Fade', 'price' => 150, 'minutes' => 30],
        ['id' => 'buzz-cut',   'name' => 'Buzz Cut',   'price' => 100, 'minutes' => 30],
    ],
];

/** 180 → "3 hours", 90 → "1h30", 30 → "30 min" */
function duration_label(int $minutes): string
{
    $h = intdiv($minutes, 60);
    $m = $minutes % 60;
    if ($h === 0) return $m . ' min';
    if ($m === 0) return $h . ($h === 1 ? ' hour' : ' hours');
    return $h . 'h' . str_pad((string) $m, 2, '0', STR_PAD_LEFT);
}

// Gallery: photos chosen for sharpness, resized and stripped of location data.
// Shared with the parents' consent.
$gallery = [
    ['file' => 'work-05', 'alt' => 'Top view of neat cornrow partings into beaded pigtails with bows', 'tag' => 'Cornrows & beaded pigtails'],
    ['file' => 'work-09', 'alt' => 'Long braids with pink colour in a high ponytail with a pink bow', 'tag' => 'Pink colour braids'],
    ['file' => 'work-02', 'alt' => 'Braided ponytail finished with pink and white beads', 'tag' => 'Braided ponytail & beads'],
    ['file' => 'work-11', 'alt' => 'Boy with a fresh fade and sharp line-up', 'tag' => 'Fade & line-up'],
    ['file' => 'work-03', 'alt' => 'Cornrows into two afro puffs with blue tulle bows', 'tag' => 'Cornrows & afro puffs'],
    ['file' => 'work-10', 'alt' => 'Smiling girl with red and black colour braids', 'tag' => 'Red colour braids'],
    ['file' => 'work-04', 'alt' => 'Back view of cornrows into beaded braids with a white bow', 'tag' => 'Cornrows into beaded braids'],
    ['file' => 'work-06', 'alt' => 'Braided pigtails with curled ends and flower clips', 'tag' => 'Braids with curled ends'],
    ['file' => 'work-12', 'alt' => 'Front view of pink colour braids with a big pink bow', 'tag' => 'Pink braids & bow'],
    ['file' => 'work-07', 'alt' => 'Braids with pink and white beads, playing with puzzles in the salon', 'tag' => 'Braids & beads'],
    ['file' => 'work-01', 'alt' => 'Cornrow pigtails with beaded ends and rainbow bows', 'tag' => 'Cornrows & bows'],
];
$galleryVideo = ['file' => 'work-video', 'alt' => 'Straight-back cornrows with a pink bow', 'tag' => 'Straight-back cornrows'];
