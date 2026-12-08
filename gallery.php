<?php
$pageTitle       = 'Gallery | Kids Braids & Hairstyles by Little Joys, East London';
$pageDescription = 'See our work: kids cornrows, braids with beads, afro puffs and more, done at Little Joys in Hemingways Mall, East London.';
$activeNav       = 'gallery';
$pageScripts     = ['assets/js/gallery.js'];
require __DIR__ . '/includes/header.php';
?>

<section class="page-hero">
    <div class="container">
        <p class="eyebrow">Our work</p>
        <h1>Little styles, <span class="script">big smiles</span></h1>
        <p class="lead">A few of the styles we've done for our little clients. Tap a photo to see it bigger.</p>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="gallery-grid" id="galleryGrid">
            <?php foreach ($gallery as $i => $g): ?>
                <?php if ($i === 2): ?>
                    <figure class="gallery-item gallery-video">
                        <video src="assets/images/gallery/<?= h($galleryVideo['file']) ?>.mp4" poster="assets/images/gallery/<?= h($galleryVideo['file']) ?>-poster.jpg"
                               muted loop playsinline preload="none" width="600" height="1066" aria-label="<?= h($galleryVideo['alt']) ?>"></video>
                        <figcaption><?= h($galleryVideo['tag']) ?></figcaption>
                    </figure>
                <?php endif; ?>
                <figure class="gallery-item">
                    <button type="button" class="gallery-open" data-full="assets/images/gallery/<?= h($g['file']) ?>.webp" data-alt="<?= h($g['alt']) ?>" aria-label="View larger: <?= h($g['alt']) ?>">
                        <picture>
                            <source srcset="assets/images/gallery/<?= h($g['file']) ?>-sm.webp" type="image/webp">
                            <img src="assets/images/gallery/<?= h($g['file']) ?>-sm.jpg" alt="<?= h($g['alt']) ?>" width="600" height="800" loading="lazy" decoding="async">
                        </picture>
                    </button>
                    <figcaption><?= h($g['tag']) ?></figcaption>
                </figure>
            <?php endforeach; ?>
        </div>

        <div class="gallery-follow">
            <p>See more of our work on social media</p>
            <div class="social-cards">
                <?php foreach ($config['social'] as $key => $s): ?>
                    <a class="social-card" href="<?= h($s['url']) ?>" target="_blank" rel="noopener">
                        <?= socialIcon($key, 52) ?>
                        <span><span class="contact-label"><?= h($s['name']) ?></span><strong><?= h($s['handle']) ?></strong></span>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</section>

<div class="lightbox" id="lightbox" hidden>
    <div class="lightbox-backdrop" data-close></div>
    <div class="lightbox-box" role="dialog" aria-modal="true" aria-label="Photo viewer">
        <img id="lightboxImg" src="" alt="">
        <p class="lightbox-caption" id="lightboxCaption"></p>
        <button type="button" class="lightbox-btn lightbox-close" data-close aria-label="Close">&times;</button>
        <button type="button" class="lightbox-btn lightbox-prev" id="lightboxPrev" aria-label="Previous photo">&#8249;</button>
        <button type="button" class="lightbox-btn lightbox-next" id="lightboxNext" aria-label="Next photo">&#8250;</button>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
