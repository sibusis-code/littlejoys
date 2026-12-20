<?php
$pageTitle       = 'Little Joys | Luxury Kids Hair Salon in Hemingways Mall, East London';
$pageDescription = 'Kids braids, knotless, goddess, lemonade and carrot braids, freehand styles and kids barber cuts at Hemingways Mall, East London. Fibre and a complimentary wash included. Book online.';
$activeNav       = 'index';
require __DIR__ . '/includes/header.php';

$fromBraids = min(array_map(fn($s) => min($s['prices']), $hairstyles));
$fromBarber = min(array_column($barber['services'], 'price'));
$fromOther  = min(array_column($otherServices, 'price'));
?>

<section class="hero">
    <div class="container hero-grid">
        <div class="hero-copy">
            <p class="eyebrow">Hemingways Mall · East London</p>
            <h1>Where little ones <span class="script">sparkle</span></h1>
            <p class="lead">A luxury kids salon for braids, freehand styles and fresh fades. Gentle hands, a calm space and styles your child will love showing off.</p>
            <div class="hero-actions">
                <a class="btn btn-primary btn-lg" href="<?= h(url('booking')) ?>">Book an appointment</a>
                <a class="btn btn-ghost btn-lg" href="<?= h(url('services')) ?>">See prices</a>
            </div>
            <ul class="hero-points">
                <li>Fibre &amp; complimentary wash included</li>
                <li>Open 7 days a week</li>
            </ul>
        </div>

        <div class="hero-art" aria-hidden="true">
            <div class="blob blob-pink"></div>
            <div class="blob blob-mint"></div>
            <div class="blob blob-yellow"></div>
            <div class="hero-logo-wrap">
                <picture>
                    <source srcset="assets/images/logo.webp" type="image/webp">
                    <img class="hero-logo" src="assets/images/logo.png" alt="" width="520" height="520">
                </picture>
            </div>
            <ul class="hero-prices">
                <li><span>Braids</span><strong>from <?= rand_format($fromBraids) ?></strong></li>
                <li><span>Freehand</span><strong>from <?= rand_format(300) ?></strong></li>
                <li><span>Kids cuts</span><strong>from <?= rand_format($fromBarber) ?></strong></li>
            </ul>
            <div class="hero-card hero-chip chip-1">Knotless</div>
            <div class="hero-card hero-chip chip-2">Goddess</div>
            <div class="hero-card hero-chip chip-3">Fades</div>
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="section-head">
            <p class="eyebrow">What we do</p>
            <h2>Styles for every little personality</h2>
        </div>

        <div class="card-grid">
            <article class="service-card tone-lilac">
                <div class="service-icon" aria-hidden="true">
                    <svg viewBox="0 0 40 40"><path d="M14 6c0 10 4 14 4 28M22 6c0 10-4 14-4 28M10 10c2 8 6 12 6 22M30 10c-2 8-6 12-6 22" stroke="currentColor" stroke-width="2.5" fill="none" stroke-linecap="round"/></svg>
                </div>
                <h3>Braids</h3>
                <p>Classic, knotless, goddess, lemonade, carrot and straight up / straight back. Medium, long and extra long.</p>
                <p class="price-from">From <?= rand_format($fromBraids) ?></p>
                <a class="link-arrow" href="<?= h(url('services')) ?>#braids">View braid prices</a>
            </article>

            <article class="service-card tone-pink">
                <div class="service-icon" aria-hidden="true">
                    <svg viewBox="0 0 40 40"><path d="M20 34c-8-5-13-10-13-17a7 7 0 0 1 13-3.5A7 7 0 0 1 33 17c0 7-5 12-13 17z" stroke="currentColor" stroke-width="2.5" fill="none" stroke-linejoin="round"/></svg>
                </div>
                <h3>Freehand &amp; care</h3>
                <p>Freehand styled or simple, relaxer, treatment and undoing. Add beads or curls to finish the look.</p>
                <p class="price-from">From <?= rand_format($fromOther) ?></p>
                <a class="link-arrow" href="<?= h(url('services')) ?>#other">View other services</a>
            </article>

            <article class="service-card tone-mint">
                <div class="service-icon" aria-hidden="true">
                    <svg viewBox="0 0 40 40"><circle cx="11" cy="28" r="5" stroke="currentColor" stroke-width="2.5" fill="none"/><circle cx="29" cy="28" r="5" stroke="currentColor" stroke-width="2.5" fill="none"/><path d="M14 24 L30 6 M26 24 L10 6" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"/></svg>
                </div>
                <h3>Kids barber</h3>
                <p>Low, mid, high and taper fades plus buzz cuts with our barber <?= h($barber['stylist']) ?>.</p>
                <p class="price-from">From <?= rand_format($fromBarber) ?></p>
                <a class="link-arrow" href="<?= h(url('services')) ?>#barber">View barber prices</a>
            </article>
        </div>
    </div>
</section>

<section class="section section-soft">
    <div class="container">
        <div class="section-head">
            <p class="eyebrow">Our work</p>
            <h2>Fresh from the chair</h2>
        </div>
        <div class="work-strip">
            <?php foreach (array_slice($gallery, 0, 4) as $g): ?>
                <a href="<?= h(url('gallery')) ?>" class="work-thumb">
                    <picture>
                        <source srcset="assets/images/gallery/<?= h($g['file']) ?>-sm.webp" type="image/webp">
                        <img src="assets/images/gallery/<?= h($g['file']) ?>-sm.jpg" alt="<?= h($g['alt']) ?>" width="600" height="800" loading="lazy" decoding="async">
                    </picture>
                </a>
            <?php endforeach; ?>
        </div>
        <div class="center"><a class="btn btn-ghost" href="<?= h(url('gallery')) ?>">View the gallery</a></div>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="section-head">
            <p class="eyebrow">Booking made easy</p>
            <h2>How to book your spot</h2>
        </div>
        <ol class="steps">
            <li>
                <span class="step-num">1</span>
                <h3>Choose a style</h3>
                <p>Pick the service and length from our price list.</p>
            </li>
            <li>
                <span class="step-num">2</span>
                <h3>Pick a date &amp; time</h3>
                <p>Fill in the booking form with your child's details.</p>
            </li>
            <li>
                <span class="step-num">3</span>
                <h3>Pay deposit or in full</h3>
                <p>EFT <?= (int) $config['deposit_percent'] ?>% or the full amount using your booking reference.</p>
            </li>
            <li>
                <span class="step-num">4</span>
                <h3>Send proof of payment</h3>
                <p>WhatsApp your proof of payment and we confirm your booking.</p>
            </li>
        </ol>
        <div class="center">
            <a class="btn btn-primary" href="<?= h(url('booking')) ?>">Start your booking</a>
        </div>
    </div>
</section>

<section class="section">
    <div class="container split">
        <div class="included-card">
            <p class="eyebrow">Always included</p>
            <h2>Every hairstyle comes with fibre <span class="script">&amp;</span> a complimentary wash</h2>
            <p>No hidden extras for the basics. The price you see on our list includes the fibre for braids and a gentle wash before we start.</p>
            <a class="btn btn-ghost" href="<?= h(url('services')) ?>">Full price list</a>
        </div>
        <div class="visit-card">
            <h3>Find us</h3>
            <p class="visit-address"><?= h($config['address_line1']) ?><br><?= h($config['city']) ?></p>
            <ul class="hours-list">
                <?php foreach ($config['hours'] as $row): ?>
                    <li><span><?= h($row['days']) ?></span><span><?= h($row['open']) ?> – <?= h($row['close']) ?></span></li>
                <?php endforeach; ?>
            </ul>
            <div class="visit-actions">
                <a class="btn btn-sm btn-primary" href="tel:<?= h($config['phone_tel']) ?>">Call <?= h($config['phone_display']) ?></a>
                <a class="btn btn-sm btn-ghost" href="<?= h(mapsLink($config['maps_query'])) ?>" target="_blank" rel="noopener">Directions</a>
            </div>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
