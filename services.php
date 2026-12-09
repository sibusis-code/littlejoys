<?php
$pageTitle       = 'Services & Prices | Little Joys Kids Salon, East London';
$pageDescription = 'Kids braids price list: braids, knotless, goddess, Fulani, carrot and straight back from R430. Freehand styles, relaxer, treatment and kids barber fades at Hemingways Mall, East London.';
$activeNav       = 'services';
require __DIR__ . '/includes/header.php';
?>

<section class="page-hero">
    <div class="container">
        <p class="eyebrow">Price list</p>
        <h1>Services <span class="script">&amp;</span> Prices</h1>
        <p class="lead">All hairstyles include fibre and a complimentary wash.</p>
    </div>
</section>

<section class="section" id="braids">
    <div class="container">
        <div class="section-head left">
            <h2>Hairstyles</h2>
            <p class="muted">Price depends on the length of the braids. Braids take about <?= h(duration_label($hairstyleMinutes)) ?> (estimate).</p>
        </div>

        <div class="table-wrap">
            <table class="price-table">
                <thead>
                    <tr>
                        <th scope="col">Hairstyle</th>
                        <?php foreach ($lengths as $key => $label): ?>
                            <th scope="col" class="len-<?= h($key) ?>"><?= h($label) ?></th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($hairstyles as $style): ?>
                        <tr>
                            <th scope="row"><?= h($style['name']) ?></th>
                            <?php foreach ($lengths as $key => $label): ?>
                                <td data-label="<?= h($label) ?>"><?= rand_format($style['prices'][$key]) ?></td>
                            <?php endforeach; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</section>

<section class="section section-soft">
    <div class="container two-col">
        <div class="price-panel" id="other">
            <h2>Other services</h2>
            <ul class="price-list">
                <?php foreach ($otherServices as $s): ?>
                    <li><span><?= h($s['name']) ?><?= !empty($s['extras']) ? ' <small class="muted">(about ' . h(duration_label($s['minutes'])) . ')</small>' : '' ?></span><strong><?= rand_format($s['price']) ?></strong></li>
                <?php endforeach; ?>
            </ul>

            <h3 id="extras">Extras</h3>
            <p class="muted">Add to any hairstyle or freehand style.</p>
            <ul class="price-list">
                <?php foreach ($addOns as $a): ?>
                    <li><span><?= h($a['name']) ?></span><strong><?= rand_format($a['price']) ?><?= $a['unit'] ? ' <small>' . h($a['unit']) . '</small>' : '' ?></strong></li>
                <?php endforeach; ?>
            </ul>
        </div>

        <div class="price-panel tone-mint" id="barber">
            <h2>Barber <span class="script">– <?= h($barber['stylist']) ?></span></h2>
            <ul class="price-list">
                <?php foreach ($barber['services'] as $s): ?>
                    <li><span><?= h($s['name']) ?></span><strong><?= rand_format($s['price']) ?></strong></li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
</section>

<section class="section">
    <div class="container split">
        <div class="included-card">
            <p class="eyebrow">Good to know</p>
            <h2>Booking &amp; deposit</h2>
            <ul class="check-list">
                <li>Pay a <strong><?= (int) $config['deposit_percent'] ?>% deposit</strong> or the <strong>full amount</strong> to secure your booking.</li>
                <li>Send proof of payment on WhatsApp to <?= h($config['phone_display']) ?>.</li>
                <li>If you paid a deposit, the balance is settled at the salon.</li>
                <li>Fibre and a complimentary wash are included with every hairstyle.</li>
            </ul>
            <a class="btn btn-primary" href="<?= h(url('booking')) ?>">Book now</a>
        </div>
        <figure class="poster">
            <img src="assets/images/price-list.jpg" alt="Little Joys price list poster" width="853" height="1280" loading="lazy">
            <figcaption><a href="assets/images/price-list.jpg" download>Download the price list</a></figcaption>
        </figure>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
