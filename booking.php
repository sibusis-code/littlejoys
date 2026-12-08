<?php
$pageTitle       = 'Book an Appointment | Little Joys Kids Salon, East London';
$pageDescription = 'Book your child\'s braids, freehand style or kids haircut at Little Joys, Hemingways Mall East London. Secure your slot with a 40% deposit or full payment.';
$activeNav       = 'booking';
$pageScripts     = ['assets/js/booking.js'];
require __DIR__ . '/includes/header.php';

// Data for the booking script (prices, hours, deposit) — one source with the price list
$bookingData = [
    'deposit'    => (int) $config['deposit_percent'],
    'whatsapp'   => $config['whatsapp'],
    'lengths'    => $lengths,
    'hairstyles' => $hairstyles,
    'other'      => $otherServices,
    'barber'     => $barber['services'],
    'addOns'     => $addOns,
    // 0 = Sunday … 6 = Saturday. Last start time leaves an hour before closing.
    'hours'      => [
        0 => ['open' => '09:00', 'lastStart' => '16:00'],
        1 => ['open' => '09:00', 'lastStart' => '18:00'],
        2 => ['open' => '09:00', 'lastStart' => '18:00'],
        3 => ['open' => '09:00', 'lastStart' => '18:00'],
        4 => ['open' => '09:00', 'lastStart' => '18:00'],
        5 => ['open' => '09:00', 'lastStart' => '18:00'],
        6 => ['open' => '09:00', 'lastStart' => '18:00'],
    ],
];
$bank = $config['bank'];
?>

<section class="page-hero">
    <div class="container">
        <p class="eyebrow">Bookings</p>
        <h1>Book an <span class="script">appointment</span></h1>
        <p class="lead">Fill in the form, pay a <?= (int) $config['deposit_percent'] ?>% deposit or the full amount, and send your proof of payment. We'll confirm your slot on WhatsApp.</p>
    </div>
</section>

<section class="section">
    <div class="container booking-layout">

        <form class="booking-form card" id="bookingForm" novalidate>
            <!-- When the backend is added: action="booking-submit.php" method="post" -->

            <fieldset>
                <legend>1. Choose a service</legend>

                <div class="field">
                    <label for="service">Service <span class="req">*</span></label>
                    <select id="service" name="service" required>
                        <option value="">Select a service…</option>
                        <optgroup label="Hairstyles (fibre &amp; wash included)">
                            <?php foreach ($hairstyles as $s): ?>
                                <option value="hair:<?= h($s['id']) ?>"><?= h($s['name']) ?></option>
                            <?php endforeach; ?>
                        </optgroup>
                        <optgroup label="Other services">
                            <?php foreach ($otherServices as $s): ?>
                                <option value="other:<?= h($s['id']) ?>"><?= h($s['name']) ?> – <?= rand_format($s['price']) ?></option>
                            <?php endforeach; ?>
                        </optgroup>
                        <optgroup label="Barber – <?= h($barber['stylist']) ?>">
                            <?php foreach ($barber['services'] as $s): ?>
                                <option value="barber:<?= h($s['id']) ?>"><?= h($s['name']) ?> – <?= rand_format($s['price']) ?></option>
                            <?php endforeach; ?>
                        </optgroup>
                    </select>
                    <p class="error" data-error-for="service"></p>
                </div>

                <div class="field" id="lengthField" hidden>
                    <span class="label">Length <span class="req">*</span></span>
                    <div class="pill-group" role="radiogroup" aria-label="Length">
                        <?php foreach ($lengths as $key => $label): ?>
                            <label class="pill">
                                <input type="radio" name="length" value="<?= h($key) ?>">
                                <span><?= h($label) ?> <small data-length-price="<?= h($key) ?>"></small></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                    <p class="error" data-error-for="length"></p>
                </div>

                <div class="field-row" id="addOnFields" hidden>
                    <div class="field">
                        <label for="beads">Beads <small class="muted">(R20 per pack)</small></label>
                        <select id="beads" name="beads">
                            <?php for ($i = 0; $i <= 10; $i++): ?>
                                <option value="<?= $i ?>"><?= $i === 0 ? 'No beads' : $i . ($i === 1 ? ' pack' : ' packs') ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    <div class="field">
                        <span class="label">Extras</span>
                        <label class="check">
                            <input type="checkbox" name="curls" id="curls" value="1">
                            <span>Add curls (+R50)</span>
                        </label>
                    </div>
                </div>
            </fieldset>

            <fieldset>
                <legend>2. Date &amp; time</legend>
                <div class="field-row">
                    <div class="field">
                        <label for="date">Date <span class="req">*</span></label>
                        <input type="date" id="date" name="date" required>
                        <p class="error" data-error-for="date"></p>
                    </div>
                    <div class="field">
                        <label for="time">Time <span class="req">*</span></label>
                        <select id="time" name="time" required disabled>
                            <option value="">Pick a date first</option>
                        </select>
                        <p class="error" data-error-for="time"></p>
                    </div>
                </div>
                <p class="hint">Open Mon–Sat 09:00–19:00 and Sun 09:00–17:00. Longer braid styles are best booked in the morning.</p>
            </fieldset>

            <fieldset>
                <legend>3. Payment</legend>
                <div class="pay-options" role="radiogroup" aria-label="Payment option">
                    <label class="pay-option">
                        <input type="radio" name="payment" value="deposit" checked>
                        <span><strong>Pay <?= (int) $config['deposit_percent'] ?>% deposit</strong><small>Settle the balance at the salon</small><em data-pay="deposit">R0</em></span>
                    </label>
                    <label class="pay-option">
                        <input type="radio" name="payment" value="full">
                        <span><strong>Pay in full</strong><small>Nothing to pay on the day</small><em data-pay="full">R0</em></span>
                    </label>
                </div>
            </fieldset>

            <fieldset>
                <legend>4. Your details</legend>
                <div class="field-row">
                    <div class="field">
                        <label for="parentName">Parent / guardian name <span class="req">*</span></label>
                        <input type="text" id="parentName" name="parent_name" autocomplete="name" required>
                        <p class="error" data-error-for="parentName"></p>
                    </div>
                    <div class="field">
                        <label for="phone">Cellphone (WhatsApp) <span class="req">*</span></label>
                        <input type="tel" id="phone" name="phone" autocomplete="tel" placeholder="e.g. 082 123 4567" required>
                        <p class="error" data-error-for="phone"></p>
                    </div>
                </div>
                <div class="field-row">
                    <div class="field">
                        <label for="childName">Child's name <span class="req">*</span></label>
                        <input type="text" id="childName" name="child_name" required>
                        <p class="error" data-error-for="childName"></p>
                    </div>
                    <div class="field">
                        <label for="childAge">Child's age</label>
                        <input type="number" id="childAge" name="child_age" min="0" max="17" inputmode="numeric">
                    </div>
                </div>
                <div class="field">
                    <label for="email">Email <small class="muted">(optional)</small></label>
                    <input type="email" id="email" name="email" autocomplete="email">
                    <p class="error" data-error-for="email"></p>
                </div>
                <div class="field">
                    <label for="notes">Notes <small class="muted">(colour of fibre, hair length, special requests)</small></label>
                    <textarea id="notes" name="notes" rows="3"></textarea>
                </div>
                <label class="check">
                    <input type="checkbox" id="agree" name="agree" required>
                    <span>I understand a <?= (int) $config['deposit_percent'] ?>% deposit or full payment is needed to secure the booking, and that the booking is confirmed once proof of payment is received.</span>
                </label>
                <p class="error" data-error-for="agree"></p>
            </fieldset>

            <button type="submit" class="btn btn-primary btn-lg btn-block">Request booking</button>
        </form>

        <aside class="booking-aside">
            <div class="summary card" id="summary" aria-live="polite">
                <h2>Booking summary</h2>
                <ul class="summary-lines" id="summaryLines">
                    <li class="muted">Choose a service to see your total.</li>
                </ul>
                <div class="summary-totals">
                    <div><span>Total</span><strong id="sumTotal">R0</strong></div>
                    <div class="deposit"><span id="sumDueLabel">Pay now (<?= (int) $config['deposit_percent'] ?>% deposit)</span><strong id="sumDeposit">R0</strong></div>
                    <div><span>Balance at salon</span><strong id="sumBalance">R0</strong></div>
                </div>
            </div>

            <div class="bank card">
                <h2>Deposit bank details</h2>
                <dl class="bank-list">
                    <div><dt>Bank</dt><dd><?= h($bank['bank_name']) ?></dd></div>
                    <div><dt>Account holder</dt><dd><?= h($bank['account_holder']) ?></dd></div>
                    <div><dt>Account number</dt><dd><span id="accNumber"><?= h($bank['account_number']) ?></span> <button type="button" class="copy-btn" data-copy="<?= h($bank['account_number']) ?>">Copy</button></dd></div>
                    <div><dt>Branch code</dt><dd><?= h($bank['branch_code']) ?></dd></div>
                    <div><dt>Account type</dt><dd><?= h($bank['account_type']) ?></dd></div>
                    <div><dt>Reference</dt><dd>Your booking reference</dd></div>
                </dl>
                <p class="hint">Send your proof of payment on WhatsApp to <a href="<?= h(whatsappLink($config['whatsapp'])) ?>" target="_blank" rel="noopener"><?= h($config['phone_display']) ?></a>.</p>
            </div>
        </aside>
    </div>
</section>

<!-- Confirmation shown after the form is submitted -->
<div class="modal" id="confirmModal" hidden>
    <div class="modal-backdrop" data-close></div>
    <div class="modal-box card" role="dialog" aria-modal="true" aria-labelledby="confirmTitle">
        <button type="button" class="modal-close" data-close aria-label="Close">&times;</button>
        <p class="eyebrow">Almost done</p>
        <h2 id="confirmTitle">Your booking request</h2>
        <p>Reference: <strong class="ref" id="confirmRef"></strong></p>
        <ul class="summary-lines" id="confirmLines"></ul>
        <div class="deposit-callout">
            <span id="confirmDueLabel">Pay deposit</span>
            <strong id="confirmDeposit"></strong>
        </div>
        <ol class="next-steps">
            <li>EFT <strong id="confirmDueAmount"></strong> to <strong><?= h($bank['bank_name']) ?></strong>, account <strong><?= h($bank['account_number']) ?></strong> (branch <?= h($bank['branch_code']) ?>), using reference <strong class="ref-inline"></strong>.</li>
            <li>Tap the button below to send your booking and proof of payment on WhatsApp.</li>
            <li>We'll confirm your slot once the payment reflects.</li>
        </ol>
        <a class="btn btn-whatsapp btn-lg btn-block" id="confirmWhatsApp" href="#" target="_blank" rel="noopener">Send booking on WhatsApp</a>
    </div>
</div>

<script type="application/json" id="bookingData"><?= json_encode($bookingData, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?></script>

<?php require __DIR__ . '/includes/footer.php'; ?>
