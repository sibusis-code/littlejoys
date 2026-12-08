/* Gallery: lightbox for photos + autoplay of the short clip when in view */
(function () {
    'use strict';

    const grid = document.getElementById('galleryGrid');
    const box = document.getElementById('lightbox');
    if (!grid || !box) return; // not on this page

    const img = document.getElementById('lightboxImg');
    const caption = document.getElementById('lightboxCaption');
    const items = Array.from(grid.querySelectorAll('.gallery-open'));
    let index = 0;
    let lastFocus = null;

    function show(i) {
        index = (i + items.length) % items.length;
        const btn = items[index];
        img.src = btn.getAttribute('data-full');
        img.alt = btn.getAttribute('data-alt') || '';
        caption.textContent = btn.getAttribute('data-alt') || '';
    }

    function open(i) {
        lastFocus = document.activeElement;
        show(i);
        box.hidden = false;
        document.body.classList.add('modal-open');
        const close = box.querySelector('.lightbox-close');
        if (close) close.focus();
    }

    function close() {
        box.hidden = true;
        document.body.classList.remove('modal-open');
        img.src = '';
        if (lastFocus) lastFocus.focus();
    }

    items.forEach((btn, i) => btn.addEventListener('click', () => open(i)));
    box.querySelectorAll('[data-close]').forEach((el) => el.addEventListener('click', close));
    const prev = document.getElementById('lightboxPrev');
    const next = document.getElementById('lightboxNext');
    if (prev) prev.addEventListener('click', () => show(index - 1));
    if (next) next.addEventListener('click', () => show(index + 1));

    document.addEventListener('keydown', (e) => {
        if (box.hidden) return;
        if (e.key === 'Escape') close();
        else if (e.key === 'ArrowLeft') show(index - 1);
        else if (e.key === 'ArrowRight') show(index + 1);
    });

    // Swipe on phones
    let startX = null;
    box.addEventListener('touchstart', (e) => { startX = e.touches[0].clientX; }, { passive: true });
    box.addEventListener('touchend', (e) => {
        if (startX === null) return;
        const dx = e.changedTouches[0].clientX - startX;
        if (Math.abs(dx) > 50) show(index + (dx < 0 ? 1 : -1));
        startX = null;
    });

    // Play the clip only while it is on screen, and not for reduced-motion users
    const video = grid.querySelector('video');
    const calm = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (video && !calm && 'IntersectionObserver' in window) {
        const io = new IntersectionObserver((entries) => {
            entries.forEach((en) => {
                if (en.isIntersecting) video.play().catch(() => {});
                else video.pause();
            });
        }, { threshold: 0.4 });
        io.observe(video);
    } else if (video) {
        video.setAttribute('controls', '');
    }
})();
