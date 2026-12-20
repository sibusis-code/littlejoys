<?php
$pageTitle       = 'About Us | Little Joys Luxury Kids Salon, Hemingways Mall';
$pageDescription = 'Little Joys is a luxury kids salon in Hemingways Mall, East London, made for children: patient stylists, a calm space and beautiful braids, freehand styles and fades.';
$activeNav       = 'about';
require __DIR__ . '/includes/header.php';
?>

<section class="page-hero">
    <div class="container">
        <p class="eyebrow">Our story</p>
        <h1>A salon made for <span class="script">little ones</span></h1>
        <p class="lead">Hair time should feel like a treat, not a chore.</p>
    </div>
</section>

<section class="section">
    <div class="container split">
        <div class="prose">
            <h2>Hello from Little Joys</h2>
            <p>Little Joys is a luxury kids salon in Hemingways Mall, East London. We created a space where children feel comfortable, parents can relax, and every little one leaves feeling like royalty.</p>
            <p>From neat straight backs for school to goddess and lemonade braids for special occasions, our stylists take their time, work gently and keep the experience fun. Boys are looked after too, with fresh fades and buzz cuts from our barber, <?= h($barber['stylist']) ?>.</p>
            <?php $names = array_values($stylists); ?>
            <p>Our stylists are <?= h(implode(', ', array_slice($names, 0, -1)) . ' and ' . end($names)) ?>. When you <a href="<?= h(url('booking')) ?>">book online</a> you can see who is free on the day and choose your stylist.</p>
            <p>Every hairstyle includes fibre and a complimentary wash, so the price you see is the price you pay for the basics.</p>
        </div>
        <div class="values">
            <div class="value tone-lilac">
                <h3>Gentle hands</h3>
                <p>We're patient with tender heads and nervous first-timers.</p>
            </div>
            <div class="value tone-pink">
                <h3>Neat, lasting styles</h3>
                <p>Clean partings and tidy braids that stay looking good.</p>
            </div>
            <div class="value tone-mint">
                <h3>Kid-friendly space</h3>
                <p>A bright, calm salon where kids can relax.</p>
            </div>
            <div class="value tone-yellow">
                <h3>Clear prices</h3>
                <p>Fibre and a wash included, with no surprise extras.</p>
            </div>
        </div>
    </div>
</section>

<section class="section section-soft">
    <div class="container">
        <div class="section-head">
            <p class="eyebrow">Questions</p>
            <h2>Parents often ask</h2>
        </div>
        <div class="faq">
            <details>
                <summary>Do I need to book?</summary>
                <p>Booking is the best way to get the time you want, especially on weekends and school holidays. A <?= (int) $config['deposit_percent'] ?>% deposit or full payment secures your slot.</p>
            </details>
            <details>
                <summary>How do I pay?</summary>
                <p>Pay the deposit or the full amount by EFT using the bank details on our booking page and your booking reference, then send your proof of payment on WhatsApp to <?= h($config['phone_display']) ?>. If you paid a deposit, the balance is settled at the salon.</p>
            </details>
            <details>
                <summary>Is fibre included?</summary>
                <p>Yes. All hairstyles include fibre and a complimentary wash.</p>
            </details>
            <details>
                <summary>What's the difference between medium, long and extra long?</summary>
                <p>It's the length of the finished braids. If you're unsure, add a note to your booking or send us a picture of the style on WhatsApp and we'll advise.</p>
            </details>
            <details>
                <summary>Can I stay with my child?</summary>
                <p>Of course. Parents and guardians are welcome to stay during the appointment.</p>
            </details>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
