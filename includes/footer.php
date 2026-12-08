</main>

<section class="cta-band">
    <div class="container cta-inner">
        <div>
            <h2>Ready for a little glow-up?</h2>
            <p>Book online, pay a <?= (int) $config['deposit_percent'] ?>% deposit or the full amount, and your spot is reserved.</p>
        </div>
        <div class="cta-actions">
            <a class="btn btn-primary" href="<?= h(url('booking')) ?>">Book an appointment</a>
            <a class="btn btn-whatsapp" href="<?= h(whatsappLink($config['whatsapp'], 'Hi Little Joys, I would like to make a booking.')) ?>" target="_blank" rel="noopener">WhatsApp us</a>
        </div>
    </div>
</section>

<footer class="site-footer">
    <div class="container footer-grid">
        <div>
            <picture>
                <source srcset="assets/images/logo-header.webp" type="image/webp">
                <img class="footer-logo" src="assets/images/logo-header.png" alt="Little Joys – Luxury Kids Salon" width="180" height="180" loading="lazy">
            </picture>
            <p class="muted">Luxury kids salon in <?= h($config['address_line1']) ?>, <?= h($config['city']) ?>. Gentle hands, beautiful styles, happy kids.</p>
        </div>
        <div>
            <h3>Visit us</h3>
            <p><?= h($config['address_line1']) ?><br><?= h($config['city']) ?>, <?= h($config['province']) ?></p>
            <p><a href="<?= h(mapsLink($config['maps_query'])) ?>" target="_blank" rel="noopener">Get directions</a></p>
        </div>
        <div>
            <h3>Opening hours</h3>
            <ul class="hours-list">
                <?php foreach ($config['hours'] as $row): ?>
                    <li><span><?= h($row['days']) ?></span><span><?= h($row['open']) ?> – <?= h($row['close']) ?></span></li>
                <?php endforeach; ?>
            </ul>
        </div>
        <div>
            <h3>Contact</h3>
            <p><a href="tel:<?= h($config['phone_tel']) ?>"><?= h($config['phone_display']) ?></a><br>
               <a href="mailto:<?= h($config['email']) ?>"><?= h($config['email']) ?></a></p>
            <div class="social-row" aria-label="Follow Little Joys">
                <?php foreach ($config['social'] as $key => $s): ?>
                    <a class="social-link" href="<?= h($s['url']) ?>" target="_blank" rel="noopener" aria-label="Little Joys on <?= h($s['name']) ?> (<?= h($s['handle']) ?>)"><?= socialIcon($key, 40) ?></a>
                <?php endforeach; ?>
            </div>
            <ul class="footer-links">
                <li><a href="<?= h(url('services')) ?>">Services &amp; Prices</a></li>
                <li><a href="<?= h(url('gallery')) ?>">Gallery</a></li>
                <li><a href="<?= h(url('booking')) ?>">Book Now</a></li>
                <li><a href="<?= h(url('about')) ?>">About</a></li>
            </ul>
        </div>
    </div>
    <div class="container footer-bottom">
        <p>&copy; <?= date('Y') ?> Little Joys – Luxury Kids Salon. All rights reserved.</p>
        <p>Website by <a href="https://mplai.co.za" target="_blank" rel="noopener">MPL AI</a></p>
    </div>
</footer>

<a class="wa-float" href="<?= h(whatsappLink($config['whatsapp'], 'Hi Little Joys, I have a question.')) ?>" target="_blank" rel="noopener" aria-label="Chat on WhatsApp">
    <svg viewBox="0 0 32 32" aria-hidden="true"><path fill="currentColor" d="M16 3C9 3 3.3 8.6 3.3 15.6c0 2.2.6 4.4 1.7 6.3L3 29l7.3-1.9c1.8 1 3.8 1.5 5.8 1.5 7 0 12.7-5.7 12.7-12.6S23 3 16 3zm0 23.1c-1.9 0-3.7-.5-5.3-1.4l-.4-.2-4.3 1.1 1.2-4.2-.3-.4c-1-1.6-1.5-3.5-1.5-5.4C5.4 9.8 10.2 5.1 16 5.1s10.6 4.7 10.6 10.5S21.8 26.1 16 26.1zm5.8-7.9c-.3-.2-1.9-.9-2.2-1s-.5-.2-.7.2-.8 1-1 1.2-.4.2-.7.1c-.3-.2-1.3-.5-2.5-1.6-.9-.8-1.6-1.8-1.7-2.1s0-.5.1-.6l.5-.6c.2-.2.2-.3.3-.6.1-.2 0-.4 0-.6l-1-2.4c-.3-.6-.5-.5-.7-.5h-.6c-.2 0-.6.1-.9.4s-1.2 1.1-1.2 2.7 1.2 3.1 1.3 3.3c.2.2 2.3 3.5 5.6 4.9.8.3 1.4.5 1.9.7.8.2 1.5.2 2.1.1.6-.1 1.9-.8 2.2-1.5.3-.7.3-1.4.2-1.5-.1-.2-.3-.3-.7-.4z"/></svg>
</a>

<script src="assets/js/nav.js" defer></script>
<?php if (!empty($pageScripts)): foreach ($pageScripts as $src): ?>
<script src="<?= h($src) ?>" defer></script>
<?php endforeach; endif; ?>
</body>
</html>
