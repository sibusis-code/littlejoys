<?php
/**
 * Expects before include: $pageTitle, $pageDescription, $activeNav
 */
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/data.php';

$pageTitle       = $pageTitle       ?? 'Little Joys | Luxury Kids Salon, Hemingways Mall East London';
$pageDescription = $pageDescription ?? 'Luxury kids hair salon in Hemingways Mall, East London. Braids, knotless, goddess, lemonade and carrot braids, freehand styles and kids barber cuts.';
$activeNav       = $activeNav       ?? '';

$nav = [
    'index'    => 'Home',
    'services' => 'Services & Prices',
    'gallery'  => 'Gallery',
    'about'    => 'About',
    'contact'  => 'Contact',
];

$schema = [
    '@context'  => 'https://schema.org',
    '@type'     => 'HairSalon',
    'name'      => $config['site_name'] . ' – ' . $config['tagline'],
    'telephone' => $config['phone_tel'],
    'email'     => $config['email'],
    'address'   => [
        '@type'           => 'PostalAddress',
        'streetAddress'   => $config['address_line1'],
        'addressLocality' => $config['city'],
        'addressRegion'   => $config['province'],
        'addressCountry'  => 'ZA',
    ],
    'openingHoursSpecification' => [
        ['@type' => 'OpeningHoursSpecification', 'dayOfWeek' => ['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'], 'opens' => '09:00', 'closes' => '19:00'],
        ['@type' => 'OpeningHoursSpecification', 'dayOfWeek' => 'Sunday', 'opens' => '09:00', 'closes' => '17:00'],
    ],
    'areaServed' => $config['service_areas'],
    'priceRange' => 'R100 – R750',
    'logo'       => ($config['site_url'] ?: '') . '/assets/images/logo.png',
];
$schema['sameAs'] = array_values(array_column($config['social'], 'url'));
if ($config['site_url']) {
    $schema['url'] = $config['site_url'];
}
?>
<!DOCTYPE html>
<html lang="en-ZA">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= h($pageTitle) ?></title>
    <meta name="description" content="<?= h($pageDescription) ?>">
    <meta name="theme-color" content="#E2558E">
<?php if (!empty($config['noindex'])): ?>
    <meta name="robots" content="noindex, nofollow">
<?php endif; ?>

    <meta property="og:title" content="<?= h($pageTitle) ?>">
    <meta property="og:description" content="<?= h($pageDescription) ?>">
    <meta property="og:type" content="website">
    <meta property="og:image" content="<?= h(($config['site_url'] ?: '') . '/assets/images/logo.png') ?>">

    <link rel="icon" href="assets/images/favicon.png" type="image/png">
    <link rel="apple-touch-icon" href="assets/images/apple-touch-icon.png">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fredoka:wght@400;500;600;700&family=Nunito:wght@400;600;700;800&family=Dancing+Script:wght@600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="assets/css/style.css">

    <script type="application/ld+json"><?= json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?></script>
</head>
<body class="page-<?= h($activeNav ?: 'other') ?>">

<a class="skip-link" href="#main">Skip to content</a>

<header class="site-header" id="siteHeader">
    <div class="container header-inner">
        <a class="brand" href="<?= h(url('index')) ?>" aria-label="Little Joys home">
            <picture>
                <source srcset="assets/images/logo-header.webp" type="image/webp">
                <img class="brand-logo" src="assets/images/logo-header.png" alt="Little Joys – Luxury Kids Salon" width="180" height="180">
            </picture>
        </a>

        <button class="nav-toggle" id="navToggle" aria-expanded="false" aria-controls="siteNav">
            <span class="sr-only">Menu</span>
            <span class="bar"></span><span class="bar"></span><span class="bar"></span>
        </button>

        <nav class="site-nav" id="siteNav" aria-label="Main">
            <ul>
                <?php foreach ($nav as $key => $label): ?>
                    <li><a href="<?= h(url($key)) ?>"<?= $activeNav === $key ? ' class="active" aria-current="page"' : '' ?>><?= h($label) ?></a></li>
                <?php endforeach; ?>
                <li><a class="btn btn-primary btn-sm<?= $activeNav === 'booking' ? ' active' : '' ?>" href="<?= h(url('booking')) ?>">Book Now</a></li>
            </ul>
        </nav>
    </div>
</header>

<main id="main">
