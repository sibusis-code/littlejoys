<?php
$pageTitle       = 'Contact Us | Little Joys Kids Salon, Hemingways Mall East London';
$pageDescription = 'Visit Little Joys at Shop G-54A, Hemingways Mall, East London. Call or WhatsApp 079 227 2493. Open Mon–Sat 09:00–19:00, Sun 09:00–17:00.';
$activeNav       = 'contact';
require __DIR__ . '/includes/header.php';
?>

<section class="page-hero">
    <div class="container">
        <p class="eyebrow">Get in touch</p>
        <h1>Come say <span class="script">hello</span></h1>
        <p class="lead">Find us inside Hemingways Mall, East London.</p>
    </div>
</section>

<section class="section">
    <div class="container contact-grid">
        <div class="contact-cards">
            <a class="contact-card tone-mint" href="<?= h(whatsappLink($config['whatsapp'], 'Hi Little Joys, I have a question.')) ?>" target="_blank" rel="noopener">
                <span class="contact-label">WhatsApp</span>
                <strong><?= h($config['phone_display']) ?></strong>
                <span class="muted">Fastest way to reach us</span>
            </a>
            <a class="contact-card tone-lilac" href="tel:<?= h($config['phone_tel']) ?>">
                <span class="contact-label">Call</span>
                <strong><?= h($config['phone_display']) ?></strong>
                <span class="muted">During opening hours</span>
            </a>
            <a class="contact-card tone-pink" href="mailto:<?= h($config['email']) ?>">
                <span class="contact-label">Email</span>
                <strong class="break"><?= h($config['email']) ?></strong>
                <span class="muted">For general questions</span>
            </a>
            <div class="contact-card tone-yellow">
                <span class="contact-label">Address</span>
                <strong><?= h($config['address_line1']) ?></strong>
                <span class="muted"><?= h($config['city']) ?>, <?= h($config['province']) ?></span>
            </div>
        </div>

        <div class="card hours-card">
            <h2>Opening hours</h2>
            <ul class="hours-list big">
                <?php foreach ($config['hours'] as $row): ?>
                    <li><span><?= h($row['days']) ?></span><span><?= h($row['open']) ?> – <?= h($row['close']) ?></span></li>
                <?php endforeach; ?>
            </ul>
            <p class="hint">Public holiday hours may differ. WhatsApp us to check.</p>
            <a class="btn btn-primary btn-block" href="<?= h(url('booking')) ?>">Book an appointment</a>
        </div>
    </div>

    <div class="container">
        <div class="follow-block">
            <h2>Follow our little clients' glow-ups</h2>
            <p class="muted">See our latest braids, fades and happy faces.</p>
            <div class="social-cards">
                <?php foreach ($config['social'] as $key => $s): ?>
                    <a class="social-card" href="<?= h($s['url']) ?>" target="_blank" rel="noopener">
                        <?= socialIcon($key, 52) ?>
                        <span><span class="contact-label"><?= h($s['name']) ?></span><strong><?= h($s['handle']) ?></strong></span>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
        <div class="map-wrap">
            <iframe
                title="Map to Little Joys, Hemingways Mall East London"
                src="https://www.google.com/maps?q=<?= rawurlencode($config['maps_query']) ?>&output=embed"
                loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe>
        </div>
        <p class="center"><a class="btn btn-ghost" href="<?= h(mapsLink($config['maps_query'])) ?>" target="_blank" rel="noopener">Open in Google Maps</a></p>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
