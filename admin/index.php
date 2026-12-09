<?php
/**
 * Little Joys bookings admin: see each stylist's day, confirm bookings once payment
 * reflects, cancel (frees the time), and block time off (leave, breaks, walk-ins).
 * Password: ADMIN_PASSWORD secret in GitHub, hashed into includes/db.local.php on deploy.
 */
require __DIR__ . '/../includes/booking.php';

header('X-Robots-Tag: noindex, nofollow');
header('X-Frame-Options: DENY');
header('Cache-Control: no-store');

session_set_cookie_params([
    'lifetime' => 0,
    'path'     => dirname($_SERVER['SCRIPT_NAME']) . '/',
    'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'httponly' => true,
    'samesite' => 'Strict',
]);
session_name('lj_admin');
session_start();

$settings = booking_settings();
$self     = strtok($_SERVER['REQUEST_URI'], '?');
$flash    = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

function admin_redirect(string $query = ''): void
{
    global $self;
    header('Location: ' . $self . ($query !== '' ? '?' . $query : ''), true, 303);
    exit;
}

function admin_flash(string $msg): void
{
    $_SESSION['flash'] = $msg;
}

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}
$csrf     = $_SESSION['csrf'];
$loggedIn = !empty($_SESSION['admin']);

/* ------------------------------------------------------------------ actions */

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $settings) {
    if (!hash_equals($csrf, (string) ($_POST['csrf'] ?? ''))) {
        admin_flash('Your session expired. Please try again.');
        admin_redirect();
    }
    $action = (string) ($_POST['action'] ?? '');
    $back   = (string) ($_POST['back'] ?? '');

    if ($action === 'login') {
        $hash = (string) ($settings['admin_password_hash'] ?? '');
        if ($hash !== '' && password_verify((string) ($_POST['password'] ?? ''), $hash)) {
            session_regenerate_id(true);
            $_SESSION['admin'] = true;
            admin_redirect();
        }
        sleep(2); // slow down password guessing
        admin_flash('Wrong password.');
        admin_redirect();
    }

    if (!$loggedIn) {
        admin_redirect();
    }

    if ($action === 'logout') {
        $_SESSION = [];
        session_destroy();
        admin_redirect();
    }

    $pdo = db();

    if ($action === 'status') {
        $status = (string) ($_POST['status'] ?? '');
        if (in_array($status, ['pending', 'confirmed', 'cancelled'], true)) {
            $id = (int) ($_POST['id'] ?? 0);
            if ($status !== 'cancelled') {
                // Re-opening a cancelled booking: make sure the time is still free
                $b = $pdo->prepare('SELECT * FROM bookings WHERE id = ?');
                $b->execute([$id]);
                $row = $b->fetch();
                if ($row && $row['status'] === 'cancelled') {
                    $q = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE id <> ? AND staff_id = ? AND booking_date = ?
                                        AND status <> 'cancelled' AND start_min < ? AND end_min > ?");
                    $q->execute([$id, $row['staff_id'], $row['booking_date'], $row['end_min'], $row['start_min']]);
                    if ((int) $q->fetchColumn() > 0) {
                        admin_flash('That time has been booked by someone else since; the booking stays cancelled.');
                        admin_redirect($back);
                    }
                }
            }
            $pdo->prepare('UPDATE bookings SET status = ?, updated_at = NOW() WHERE id = ?')->execute([$status, $id]);
            admin_flash('Booking ' . ($status === 'confirmed' ? 'confirmed' : ($status === 'cancelled' ? 'cancelled — the time is free again' : 'set back to awaiting payment')) . '.');
        }
        admin_redirect($back);
    }

    if ($action === 'block_add') {
        $staffId = (string) ($_POST['staff_id'] ?? '');
        $date    = DateTimeImmutable::createFromFormat('!Y-m-d', (string) ($_POST['date'] ?? ''));
        $staff   = booking_staff();
        $ids     = $staffId === 'all' ? array_keys($staff) : [$staffId];
        if (!$date || ($staffId !== 'all' && !isset($staff[$staffId]))) {
            admin_flash('Please choose a stylist and date.');
            admin_redirect($back);
        }
        if (!empty($_POST['whole_day'])) {
            [$start, $end] = [0, 24 * 60];
        } else {
            $start = time_to_min((string) ($_POST['start'] ?? ''));
            $end   = time_to_min((string) ($_POST['end'] ?? ''));
            if ($start === null || $end === null || $end <= $start) {
                admin_flash('Please enter a start and end time (or tick whole day).');
                admin_redirect($back);
            }
        }
        $reason = mb_substr(trim((string) ($_POST['reason'] ?? '')), 0, 120);
        $ins = $pdo->prepare('INSERT INTO staff_blocks (staff_id, block_date, start_min, end_min, reason, created_at) VALUES (?, ?, ?, ?, ?, NOW())');
        foreach ($ids as $id) {
            $ins->execute([$id, $date->format('Y-m-d'), $start, $end, $reason ?: null]);
        }
        admin_flash('Time blocked. Clients can no longer book it.');
        admin_redirect('date=' . $date->format('Y-m-d'));
    }

    if ($action === 'block_delete') {
        $pdo->prepare('DELETE FROM staff_blocks WHERE id = ?')->execute([(int) ($_POST['id'] ?? 0)]);
        admin_flash('Block removed. That time can be booked again.');
        admin_redirect($back);
    }

    admin_redirect($back);
}

/* ------------------------------------------------------------------ data for the page */

$day = DateTimeImmutable::createFromFormat('!Y-m-d', (string) ($_GET['date'] ?? '')) ?: new DateTimeImmutable('today');
$dayIso = $day->format('Y-m-d');
$staff  = booking_staff();
$dayBookings = $blocks = $pending = [];

if ($settings && $loggedIn) {
    $pdo = db();
    $q = $pdo->prepare('SELECT * FROM bookings WHERE booking_date = ? ORDER BY start_min');
    $q->execute([$dayIso]);
    foreach ($q as $r) {
        $dayBookings[$r['staff_id']][] = $r;
    }
    $q = $pdo->prepare('SELECT * FROM staff_blocks WHERE block_date = ? ORDER BY start_min');
    $q->execute([$dayIso]);
    foreach ($q as $r) {
        $blocks[$r['staff_id']][] = $r;
    }
    $q = $pdo->prepare("SELECT * FROM bookings WHERE status = 'pending' AND booking_date >= CURDATE() ORDER BY booking_date, start_min LIMIT 100");
    $q->execute();
    $pending = $q->fetchAll();
}

$statusLabels = ['pending' => 'Awaiting payment', 'confirmed' => 'Confirmed', 'cancelled' => 'Cancelled'];

function booking_time_range(array $r): string
{
    return min_to_time((int) $r['start_min']) . '–' . min_to_time(min(1439, (int) $r['end_min']));
}

function status_buttons(array $r, string $csrf, string $back): string
{
    $out = '';
    $buttons = [
        'confirmed' => ['Confirm (paid)', 'btn-ok'],
        'cancelled' => ['Cancel', 'btn-cancel'],
        'pending'   => ['Back to awaiting payment', 'btn-plain'],
    ];
    foreach ($buttons as $status => [$label, $class]) {
        if ($r['status'] === $status || ($status === 'pending' && $r['status'] === 'pending')) {
            continue;
        }
        $confirm = $status === 'cancelled' ? ' onclick="return confirm(\'Cancel booking ' . h($r['ref']) . '? The time becomes free for other clients.\')"' : '';
        $out .= '<form method="post" class="inline">'
            . '<input type="hidden" name="csrf" value="' . h($csrf) . '">'
            . '<input type="hidden" name="action" value="status">'
            . '<input type="hidden" name="id" value="' . (int) $r['id'] . '">'
            . '<input type="hidden" name="status" value="' . $status . '">'
            . '<input type="hidden" name="back" value="' . h($back) . '">'
            . '<button class="' . $class . '"' . $confirm . '>' . $label . '</button></form>';
    }
    return $out;
}

function booking_card(array $r, string $csrf, string $back, bool $showDate = false): string
{
    global $statusLabels;
    $items = json_decode($r['items'], true) ?: [];
    $wa = whatsappLink('27' . substr($r['phone'], 1));
    ob_start(); ?>
    <article class="bk status-<?= h($r['status']) ?>">
        <header>
            <strong class="bk-time"><?= $showDate ? h(date('D j M', strtotime($r['booking_date']))) . ' · ' : '' ?><?= h(booking_time_range($r)) ?></strong>
            <span class="badge"><?= h($statusLabels[$r['status']] ?? $r['status']) ?></span>
        </header>
        <p class="bk-main"><?= h($r['child_name']) ?><?= $r['child_age'] !== null ? ' (' . (int) $r['child_age'] . ')' : '' ?> — <?= h($r['service_name']) ?><?= $showDate ? ' · ' . h($r['staff_name']) : '' ?></p>
        <ul class="bk-items">
            <?php foreach ($items as [$label, $amount]): ?>
                <li><?= h($label) ?> <span><?= rand_format((int) $amount) ?></span></li>
            <?php endforeach; ?>
        </ul>
        <p class="bk-money">Total <?= rand_format((int) $r['total']) ?> · <?= $r['pay_option'] === 'full' ? 'paying in full' : 'deposit' ?> <?= rand_format((int) $r['amount_due']) ?> · ref <strong><?= h($r['ref']) ?></strong></p>
        <p class="bk-contact"><?= h($r['parent_name']) ?> · <a href="<?= h($wa) ?>" target="_blank" rel="noopener"><?= h($r['phone']) ?></a><?= $r['email'] ? ' · ' . h($r['email']) : '' ?></p>
        <?php if ($r['notes']): ?><p class="bk-notes"><?= nl2br(h($r['notes'])) ?></p><?php endif; ?>
        <div class="bk-actions"><?= status_buttons($r, $csrf, $back) ?></div>
    </article>
    <?php return ob_get_clean();
}

$back = 'date=' . $dayIso;
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>Bookings admin | Little Joys</title>
<link rel="icon" href="../assets/images/favicon.png">
<style>
    :root { --navy:#1F2F5C; --pink:#C93573; --pink-soft:#FDEAF2; --mint:#2E8B63; --mint-soft:#E3F6EE; --line:#E7EAF1; --ink:#1F2433; --soft:#5B6680; --yellow-soft:#FFF5D6; }
    * { box-sizing: border-box; }
    body { margin: 0; font: 15px/1.45 system-ui, -apple-system, "Segoe UI", sans-serif; color: var(--ink); background: #F7F8FB; }
    header.top { display: flex; align-items: center; justify-content: space-between; gap: 1rem; padding: .8rem 1.2rem; background: var(--navy); color: #fff; }
    header.top h1 { font-size: 1.1rem; margin: 0; }
    main { max-width: 1400px; margin: 0 auto; padding: 1.2rem; }
    h2 { font-size: 1.15rem; color: var(--navy); margin: 1.6rem 0 .7rem; }
    a { color: var(--pink); }
    .flash { background: var(--mint-soft); border: 1px solid #BFE6D3; padding: .6rem .9rem; border-radius: 10px; font-weight: 600; }
    .daynav { display: flex; flex-wrap: wrap; gap: .5rem; align-items: center; }
    .daynav h2 { margin: 0 .5rem 0 0; }
    .daynav a, button, .daynav input { font: inherit; }
    .daynav a { padding: .35rem .7rem; border: 1px solid var(--line); border-radius: 8px; background: #fff; text-decoration: none; color: var(--navy); font-weight: 600; }
    input, select { padding: .4rem .5rem; border: 1px solid #CDD3E0; border-radius: 8px; font: inherit; }
    button { cursor: pointer; border: 0; border-radius: 8px; padding: .4rem .75rem; font-weight: 700; }
    .btn-main { background: var(--navy); color: #fff; }
    .btn-ok { background: var(--mint); color: #fff; }
    .btn-cancel { background: #fff; color: var(--pink); border: 1px solid var(--pink); }
    .btn-plain { background: #fff; color: var(--soft); border: 1px solid var(--line); }
    .btn-link { background: none; color: #fff; text-decoration: underline; padding: 0; }
    .columns { display: grid; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); gap: 1rem; align-items: start; }
    .col { background: #fff; border: 1px solid var(--line); border-radius: 14px; padding: .8rem; }
    .col h3 { margin: 0 0 .6rem; color: var(--navy); display: flex; justify-content: space-between; align-items: baseline; }
    .col h3 small { color: var(--soft); font-weight: 600; font-size: .8rem; }
    .empty { color: var(--soft); margin: .2rem 0; }
    .bk { border: 1px solid var(--line); border-left: 5px solid #F2B705; border-radius: 10px; padding: .6rem .7rem; margin-bottom: .6rem; background: var(--yellow-soft); }
    .bk.status-confirmed { border-left-color: var(--mint); background: var(--mint-soft); }
    .bk.status-cancelled { border-left-color: #AAB; background: #F3F4F7; opacity: .75; }
    .bk header { display: flex; justify-content: space-between; gap: .5rem; align-items: baseline; }
    .badge { font-size: .75rem; font-weight: 700; color: var(--soft); text-transform: uppercase; letter-spacing: .03em; }
    .bk p { margin: .25rem 0; }
    .bk-main { font-weight: 700; }
    .bk-items { list-style: none; padding: 0; margin: .2rem 0; font-size: .88rem; color: var(--soft); }
    .bk-items li { display: flex; justify-content: space-between; }
    .bk-money, .bk-contact, .bk-notes { font-size: .88rem; }
    .bk-notes { background: #fff; padding: .35rem .5rem; border-radius: 6px; }
    .bk-actions { display: flex; flex-wrap: wrap; gap: .35rem; margin-top: .4rem; }
    form.inline { display: inline; margin: 0; }
    .block { display: flex; justify-content: space-between; gap: .5rem; align-items: center; background: #EEF0F5; border-radius: 8px; padding: .4rem .6rem; margin-bottom: .5rem; font-size: .9rem; }
    .blockform { display: flex; flex-wrap: wrap; gap: .5rem; align-items: center; background: #fff; border: 1px solid var(--line); border-radius: 14px; padding: .8rem; }
    .pending-list { display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: .8rem; }
    .login { max-width: 360px; margin: 12vh auto; background: #fff; padding: 1.5rem; border-radius: 16px; border: 1px solid var(--line); }
    .login input { width: 100%; margin: .5rem 0 1rem; }
    .login button { width: 100%; padding: .6rem; }
</style>
</head>
<body>

<?php if (!$settings): ?>
    <div class="login">
        <h1>Bookings admin</h1>
        <p>The booking database isn't set up yet. See DEPLOY.md, "Online bookings".</p>
    </div>

<?php elseif (!$loggedIn): ?>
    <form class="login" method="post">
        <h1>Little Joys bookings</h1>
        <?php if ($flash): ?><p class="flash"><?= h($flash) ?></p><?php endif; ?>
        <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
        <input type="hidden" name="action" value="login">
        <label for="password">Password</label>
        <input type="password" id="password" name="password" autocomplete="current-password" required autofocus>
        <button class="btn-main">Log in</button>
    </form>

<?php else: ?>
    <header class="top">
        <h1>Little Joys · Bookings</h1>
        <form method="post" class="inline">
            <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
            <input type="hidden" name="action" value="logout">
            <button class="btn-link">Log out</button>
        </form>
    </header>
    <main>
        <?php if ($flash): ?><p class="flash"><?= h($flash) ?></p><?php endif; ?>

        <div class="daynav">
            <h2><?= h($day->format('l j F Y')) ?></h2>
            <a href="?date=<?= h($day->modify('-1 day')->format('Y-m-d')) ?>">← Previous</a>
            <a href="?date=<?= h(date('Y-m-d')) ?>">Today</a>
            <a href="?date=<?= h($day->modify('+1 day')->format('Y-m-d')) ?>">Next →</a>
            <form method="get" class="inline"><input type="date" name="date" value="<?= h($dayIso) ?>" onchange="this.form.submit()"></form>
        </div>

        <div class="columns" style="margin-top:1rem">
            <?php foreach ($staff as $id => $s):
                $list = $dayBookings[$id] ?? [];
                $active = array_filter($list, fn ($r) => $r['status'] !== 'cancelled');
                $hours = booking_day_hours($day);
                $free = $hours ? booking_free_starts($day, 30, array_merge(
                    array_map(fn ($r) => [(int) $r['start_min'], (int) $r['end_min']], array_values($active)),
                    array_map(fn ($b) => [(int) $b['start_min'], (int) $b['end_min']], $blocks[$id] ?? [])
                )) : [];
            ?>
                <section class="col">
                    <h3><?= h($s['name']) ?> <small><?= $s['role'] === 'barber' ? 'Barber · ' : '' ?><?= count($active) ?> booking<?= count($active) === 1 ? '' : 's' ?><?= $hours && !$free ? ' · fully booked' : '' ?></small></h3>
                    <?php foreach ($blocks[$id] ?? [] as $b): ?>
                        <div class="block">
                            <span><strong><?= $b['start_min'] == 0 && $b['end_min'] >= 1440 ? 'Whole day' : h(booking_time_range($b)) ?></strong> blocked<?= $b['reason'] ? ' · ' . h($b['reason']) : '' ?></span>
                            <form method="post" class="inline">
                                <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
                                <input type="hidden" name="action" value="block_delete">
                                <input type="hidden" name="id" value="<?= (int) $b['id'] ?>">
                                <input type="hidden" name="back" value="<?= h($back) ?>">
                                <button class="btn-plain">Remove</button>
                            </form>
                        </div>
                    <?php endforeach; ?>
                    <?php if (!$list): ?><p class="empty">No bookings.</p><?php endif; ?>
                    <?php foreach ($list as $r) echo booking_card($r, $csrf, $back); ?>
                </section>
            <?php endforeach; ?>
        </div>

        <h2>Block time off</h2>
        <form method="post" class="blockform">
            <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
            <input type="hidden" name="action" value="block_add">
            <input type="hidden" name="back" value="<?= h($back) ?>">
            <select name="staff_id" required>
                <option value="">Who…</option>
                <option value="all">Everyone (salon closed)</option>
                <?php foreach ($staff as $id => $s): ?><option value="<?= h($id) ?>"><?= h($s['name']) ?></option><?php endforeach; ?>
            </select>
            <input type="date" name="date" value="<?= h($dayIso) ?>" required>
            <label><input type="checkbox" name="whole_day" value="1" checked onchange="this.form.start.disabled=this.form.end.disabled=this.checked"> Whole day</label>
            <input type="time" name="start" value="09:00" step="1800" disabled aria-label="From">
            <input type="time" name="end" value="12:00" step="1800" disabled aria-label="To">
            <input type="text" name="reason" placeholder="Reason (optional), e.g. leave" maxlength="120">
            <button class="btn-main">Block</button>
        </form>

        <h2>Awaiting payment (<?= count($pending) ?>)</h2>
        <?php if (!$pending): ?>
            <p class="empty">Nothing waiting. New online bookings show up here until you confirm or cancel them.</p>
        <?php else: ?>
            <div class="pending-list">
                <?php foreach ($pending as $r) echo booking_card($r, $csrf, 'date=' . $r['booking_date'], true); ?>
            </div>
        <?php endif; ?>
    </main>
<?php endif; ?>
</body>
</html>
