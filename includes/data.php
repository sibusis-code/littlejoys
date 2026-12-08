<?php
/**
 * Services and prices — single source for the price list and the booking form.
 * When the backend is added this moves into a `services` MySQL table.
 */

$hairstyles = [
    ['id' => 'braids',        'name' => 'Braids',                       'prices' => ['medium' => 450, 'long' => 500, 'extra_long' => 600]],
    ['id' => 'knotless',      'name' => 'Knotless Braids',              'prices' => ['medium' => 480, 'long' => 530, 'extra_long' => 650]],
    ['id' => 'goddess',       'name' => 'Goddess Braids',               'prices' => ['medium' => 550, 'long' => 650, 'extra_long' => 750]],
    ['id' => 'fulani',        'name' => 'Fulani Braids',                'prices' => ['medium' => 550, 'long' => 650, 'extra_long' => 750]],
    ['id' => 'carrot',        'name' => 'Carrot Braids',                'prices' => ['medium' => 480, 'long' => 550, 'extra_long' => 650]],
    ['id' => 'straight-up',   'name' => 'Straight Up / Straight Back',  'prices' => ['medium' => 430, 'long' => 450, 'extra_long' => 500]],
];

$lengths = [
    'medium'     => 'Medium',
    'long'       => 'Long',
    'extra_long' => 'Extra Long',
];

$otherServices = [
    ['id' => 'freehand-styled', 'name' => 'Freehand Styled', 'price' => 350],
    ['id' => 'freehand-simple', 'name' => 'Freehand Simple', 'price' => 300],
    ['id' => 'undoing',         'name' => 'Undoing',         'price' => 100],
    ['id' => 'relaxer',         'name' => 'Relaxer',         'price' => 200],
    ['id' => 'treatment',       'name' => 'Treatment',       'price' => 200],
];

// Add-ons that go on top of a hairstyle
$addOns = [
    ['id' => 'beads', 'name' => 'Beads',     'price' => 20, 'unit' => 'per pack', 'qty' => true],
    ['id' => 'curls', 'name' => 'Add Curls', 'price' => 50, 'unit' => '',         'qty' => false],
];

$barber = [
    'stylist'  => 'Matthew',
    'services' => [
        ['id' => 'low-fade',   'name' => 'Low Fade',   'price' => 150],
        ['id' => 'mid-fade',   'name' => 'Mid Fade',   'price' => 150],
        ['id' => 'high-fade',  'name' => 'High Fade',  'price' => 150],
        ['id' => 'taper-fade', 'name' => 'Taper Fade', 'price' => 150],
        ['id' => 'buzz-cut',   'name' => 'Buzz Cut',   'price' => 100],
    ],
];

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
