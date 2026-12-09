<?php
/**
 * Online booking backend: database, pricing, stylist availability.
 *
 * Database settings live in includes/db.local.php (never in git). The deploy workflow
 * writes it from GitHub secrets; see DEPLOY.md. Without it the booking form still works,
 * WhatsApp-only, and no availability is shown.
 *
 * Tables are created automatically on first use.
 */
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/data.php';

/* ------------------------------------------------------------------ settings & db */

function booking_settings(): ?array
{
    static $settings = false;
    if ($settings === false) {
        $file = __DIR__ . '/db.local.php';
        $settings = is_file($file) ? require $file : null;
        if (!is_array($settings) || empty($settings['db_name'])) {
            $settings = null;
        }
    }
    return $settings;
}

function booking_enabled(): bool
{
    return booking_settings() !== null;
}

function db(): PDO
{
    static $pdo = null;
    if ($pdo) {
        return $pdo;
    }
    $s = booking_settings();
    if (!$s) {
        throw new RuntimeException('Online booking is not configured.');
    }
    $dsn = sprintf('mysql:host=%s;dbname=%s;charset=utf8mb4', $s['db_host'] ?? 'localhost', $s['db_name']);
    $pdo = new PDO($dsn, $s['db_user'] ?? '', $s['db_pass'] ?? '', [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
    booking_install($pdo);
    return $pdo;
}

function booking_install(PDO $pdo): void
{
    $pdo->exec("CREATE TABLE IF NOT EXISTS bookings (
        id            INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        ref           VARCHAR(20)  NOT NULL UNIQUE,
        status        VARCHAR(12)  NOT NULL DEFAULT 'pending',  -- pending | confirmed | cancelled
        staff_id      VARCHAR(30)  NOT NULL,
        staff_name    VARCHAR(60)  NOT NULL,
        booking_date  DATE         NOT NULL,
        start_min     SMALLINT UNSIGNED NOT NULL,                -- minutes after midnight
        end_min       SMALLINT UNSIGNED NOT NULL,
        service_key   VARCHAR(60)  NOT NULL,
        service_name  VARCHAR(120) NOT NULL,
        items         TEXT         NOT NULL,                     -- JSON: [[label, amount], ...]
        total         INT UNSIGNED NOT NULL,
        pay_option    VARCHAR(10)  NOT NULL,                     -- deposit | full
        amount_due    INT UNSIGNED NOT NULL,
        parent_name   VARCHAR(100) NOT NULL,
        phone         VARCHAR(20)  NOT NULL,
        child_name    VARCHAR(100) NOT NULL,
        child_age     TINYINT UNSIGNED NULL,
        email         VARCHAR(150) NULL,
        notes         TEXT         NULL,
        ip_hash       CHAR(64)     NULL,
        created_at    DATETIME     NOT NULL,
        updated_at    DATETIME     NULL,
        KEY day_staff (booking_date, staff_id),
        KEY phone_created (phone, created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $pdo->exec("CREATE TABLE IF NOT EXISTS staff_blocks (
        id          INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        staff_id    VARCHAR(30)  NOT NULL,
        block_date  DATE         NOT NULL,
        start_min   SMALLINT UNSIGNED NOT NULL,
        end_min     SMALLINT UNSIGNED NOT NULL,
        reason      VARCHAR(120) NULL,
        created_at  DATETIME     NOT NULL,
        KEY day_staff (block_date, staff_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}

/* ------------------------------------------------------------------ staff */

/** id => ['name' => …, 'role' => 'stylist'|'barber'] */
function booking_staff(): array
{
    global $stylists, $barber;
    $staff = [];
    foreach ($stylists as $id => $name) {
        $staff[$id] = ['name' => $name, 'role' => 'stylist'];
    }
    $staff[$barber['id']] = ['name' => $barber['stylist'], 'role' => 'barber'];
    return $staff;
}

function booking_staff_for_role(string $role): array
{
    return array_filter(booking_staff(), fn ($s) => $s['role'] === $role);
}

/* ------------------------------------------------------------------ time helpers */

function min_to_time(int $min): string
{
    return sprintf('%02d:%02d', intdiv($min, 60), $min % 60);
}

function time_to_min(string $time): ?int
{
    if (!preg_match('/^([01]\d|2[0-3]):([0-5]\d)$/', $time, $m)) {
        return null;
    }
    return (int) $m[1] * 60 + (int) $m[2];
}

/** Valid booking date (Y-m-d, today … max_days_ahead) or null */
function booking_valid_date(string $date): ?DateTimeImmutable
{
    global $config;
    $d = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
    if (!$d || $d->format('Y-m-d') !== $date) {
        return null;
    }
    $today = new DateTimeImmutable('today');
    $max   = $today->modify('+' . (int) $config['booking']['max_days_ahead'] . ' days');
    return ($d < $today || $d > $max) ? null : $d;
}

/** [openMin, closeMin] for the date, or null when closed */
function booking_day_hours(DateTimeImmutable $day): ?array
{
    global $config;
    $h = $config['booking']['open_hours'][(int) $day->format('w')] ?? null;
    return $h ? [time_to_min($h[0]), time_to_min($h[1])] : null;
}

/* ------------------------------------------------------------------ services & pricing */

/**
 * Works out what is being booked from the form input. Prices and times always come
 * from data.php, never from the browser.
 *
 * Input keys: service ("hair:knotless" | "other:freehand-simple" | "barber:low-fade"),
 *             length, beads (packs), extras (list of add-on ids).
 * Returns ['error' => msg] or the resolved booking parts.
 */
function booking_resolve(array $in): array
{
    global $hairstyles, $lengths, $otherServices, $barber, $addOns;

    [$group, $id] = array_pad(explode(':', (string) ($in['service'] ?? ''), 2), 2, '');
    $lines   = [];
    $extrasOk = false;

    if ($group === 'hair') {
        $style = current(array_filter($hairstyles, fn ($s) => $s['id'] === $id));
        if (!$style) {
            return ['error' => 'Please choose a service.'];
        }
        $length = (string) ($in['length'] ?? '');
        if (!isset($lengths[$length], $style['prices'][$length])) {
            return ['error' => 'Please choose a length.'];
        }
        $name     = $style['name'];
        $lines[]  = [$style['name'] . ' (' . $lengths[$length] . ')', $style['prices'][$length]];
        $minutes  = $style['minutes'];
        $role     = 'stylist';
        $extrasOk = true;
    } elseif ($group === 'other' || $group === 'barber') {
        $list = $group === 'other' ? $otherServices : $barber['services'];
        $svc  = current(array_filter($list, fn ($s) => $s['id'] === $id));
        if (!$svc) {
            return ['error' => 'Please choose a service.'];
        }
        $name     = $svc['name'];
        $lines[]  = [$svc['name'], $svc['price']];
        $minutes  = $svc['minutes'];
        $role     = $group === 'barber' ? 'barber' : 'stylist';
        $extrasOk = !empty($svc['extras']);
    } else {
        return ['error' => 'Please choose a service.'];
    }

    if ($extrasOk) {
        $chosen = array_map('strval', (array) ($in['extras'] ?? []));
        foreach ($addOns as $a) {
            if ($a['qty']) {
                $qty = max(0, min(10, (int) ($in[$a['id']] ?? 0)));
                if ($qty > 0) {
                    $lines[]  = [$a['name'] . ' × ' . $qty, $qty * $a['price']];
                    $minutes += $a['minutes'];
                }
            } elseif (in_array($a['id'], $chosen, true)) {
                $lines[]  = [$a['name'], $a['price']];
                $minutes += $a['minutes'];
            }
        }
    }

    return [
        'service_key'  => $group . ':' . $id,
        'service_name' => $name,
        'role'         => $role,
        'lines'        => $lines,
        'total'        => array_sum(array_column($lines, 1)),
        'minutes'      => $minutes,
    ];
}

/* ------------------------------------------------------------------ availability */

/** staff_id => [[start, end], ...] taken by bookings (not cancelled) and blocked time */
function booking_busy(string $date): array
{
    $pdo  = db();
    $busy = [];
    $q = $pdo->prepare("SELECT staff_id, start_min, end_min FROM bookings WHERE booking_date = ? AND status <> 'cancelled'");
    $q->execute([$date]);
    foreach ($q as $r) {
        $busy[$r['staff_id']][] = [(int) $r['start_min'], (int) $r['end_min']];
    }
    $q = $pdo->prepare('SELECT staff_id, start_min, end_min FROM staff_blocks WHERE block_date = ?');
    $q->execute([$date]);
    foreach ($q as $r) {
        $busy[$r['staff_id']][] = [(int) $r['start_min'], (int) $r['end_min']];
    }
    return $busy;
}

/** Start times (minutes) when an appointment of $minutes fits for one staff member */
function booking_free_starts(DateTimeImmutable $day, int $minutes, array $busy): array
{
    global $config;
    $hours = booking_day_hours($day);
    if (!$hours) {
        return [];
    }
    [$open, $close] = $hours;
    $step  = (int) $config['booking']['slot_minutes'];
    $first = $open;

    if ($day->format('Y-m-d') === date('Y-m-d')) {
        $earliest = (int) date('G') * 60 + (int) date('i') + (int) $config['booking']['min_notice_minutes'];
        while ($first < $earliest) {
            $first += $step;
        }
    }

    $starts = [];
    for ($t = $first; $t + $minutes <= $close; $t += $step) {
        $clash = false;
        foreach ($busy as [$s, $e]) {
            if ($t < $e && $t + $minutes > $s) {
                $clash = true;
                break;
            }
        }
        if (!$clash) {
            $starts[] = $t;
        }
    }
    return $starts;
}

/** Per staff member of the role: name and free start times for the date */
function booking_availability(DateTimeImmutable $day, int $minutes, string $role): array
{
    $busy = booking_busy($day->format('Y-m-d'));
    $out  = [];
    foreach (booking_staff_for_role($role) as $id => $s) {
        $out[$id] = [
            'name'  => $s['name'],
            'times' => booking_free_starts($day, $minutes, $busy[$id] ?? []),
        ];
    }
    return $out;
}

/* ------------------------------------------------------------------ creating a booking */

function booking_normalise_phone(string $v): string
{
    $digits = preg_replace('/\D/', '', $v);
    if (str_starts_with($digits, '27')) {
        $digits = '0' . substr($digits, 2);
    }
    return $digits;
}

function booking_make_ref(string $childName): string
{
    $initials = '';
    foreach (preg_split('/\s+/', trim($childName)) as $w) {
        if (preg_match('/[A-Za-z]/', $w, $m)) {
            $initials .= strtoupper($m[0]);
        }
    }
    $initials = substr($initials, 0, 2) ?: 'LJ';
    return 'LJ' . date('dm') . $initials . random_int(100, 999);
}

/**
 * Validates and stores a booking. Returns ['ok' => true, ...] or
 * ['ok' => false, 'error' => msg, 'field' => id, 'status' => http code].
 */
function booking_create(array $in, string $ip = ''): array
{
    global $config;
    $fail = fn (string $msg, string $field = '', int $status = 422) => ['ok' => false, 'error' => $msg, 'field' => $field, 'status' => $status];

    // Honeypot: real people never see or fill this field
    if (!empty($in['website'])) {
        return $fail('Could not send the booking.', '', 400);
    }

    $svc = booking_resolve($in);
    if (isset($svc['error'])) {
        return $fail($svc['error'], str_contains($svc['error'], 'length') ? 'length' : 'service');
    }

    $day = booking_valid_date((string) ($in['date'] ?? ''));
    if (!$day) {
        return $fail('Please choose a date from today onwards.', 'date');
    }
    $start = time_to_min((string) ($in['time'] ?? ''));
    if ($start === null) {
        return $fail('Please choose a time.', 'time');
    }

    $parent = trim((string) ($in['parent_name'] ?? ''));
    $child  = trim((string) ($in['child_name'] ?? ''));
    $phone  = booking_normalise_phone((string) ($in['phone'] ?? ''));
    $email  = trim((string) ($in['email'] ?? ''));
    $notes  = trim((string) ($in['notes'] ?? ''));
    $age    = ($in['child_age'] ?? '') === '' ? null : (int) $in['child_age'];
    $pay    = ($in['payment'] ?? '') === 'full' ? 'full' : 'deposit';

    if (mb_strlen($parent) < 2 || mb_strlen($parent) > 100) return $fail('Please enter your name.', 'parentName');
    if (!preg_match('/^0[6-8]\d{8}$/', $phone))             return $fail('Enter a valid SA cellphone number, e.g. 082 123 4567.', 'phone');
    if (mb_strlen($child) < 2 || mb_strlen($child) > 100)   return $fail("Please enter your child's name.", 'childName');
    if ($email !== '' && (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150)) return $fail('Please enter a valid email address.', 'email');
    if ($age !== null && ($age < 0 || $age > 17))           $age = null;
    if (empty($in['agree']))                                return $fail('Please confirm you understand the payment terms.', 'agree');
    $notes = mb_substr($notes, 0, 1000);

    $staff     = booking_staff_for_role($svc['role']);
    $requested = (string) ($in['stylist'] ?? 'any');
    if ($requested !== 'any' && !isset($staff[$requested])) {
        return $fail('Please choose a stylist.', 'stylist');
    }

    // A time that never fits (outside opening hours, too close to closing, not on the half hour)
    if (!in_array($start, booking_free_starts($day, $svc['minutes'], []), true)) {
        return $fail("That time isn't available for this service. Please choose a time from the list.", 'time');
    }

    $pdo  = db();
    $date = $day->format('Y-m-d');

    // Anti-spam: limit bookings per phone number and per connection each day
    $limit = (int) $config['booking']['max_per_phone_day'];
    $ipHash = $ip !== '' ? hash('sha256', $ip . '|' . booking_settings()['db_name']) : null;
    $q = $pdo->prepare('SELECT COALESCE(SUM(phone = ?), 0) AS by_phone, COALESCE(SUM(ip_hash = ?), 0) AS by_ip
                        FROM bookings WHERE created_at >= ?');
    $q->execute([$phone, $ipHash, date('Y-m-d 00:00:00')]);
    $count = $q->fetch();
    if ((int) $count['by_phone'] >= $limit || (int) $count['by_ip'] >= $limit * 2) {
        return $fail('Too many bookings today. Please WhatsApp us to book.', '', 429);
    }

    // One booking at a time, so two clients can't take the same slot
    $pdo->query("SELECT GET_LOCK('littlejoys_booking', 10)");
    try {
        $busy = booking_busy($date);
        $candidates = $requested === 'any' ? array_keys($staff) : [$requested];
        $free = array_values(array_filter($candidates, fn ($id) =>
            in_array($start, booking_free_starts($day, $svc['minutes'], $busy[$id] ?? []), true)));

        if (!$free) {
            return $fail('Sorry, that time has just been taken. Please choose another time.', 'time', 409);
        }
        // "Any available": give it to whoever is least busy that day
        usort($free, fn ($a, $b) => count($busy[$a] ?? []) <=> count($busy[$b] ?? []));
        $staffId = $free[0];

        $due = $pay === 'full' ? $svc['total'] : (int) ceil($svc['total'] * $config['deposit_percent'] / 100);
        $insert = $pdo->prepare('INSERT INTO bookings
            (ref, status, staff_id, staff_name, booking_date, start_min, end_min, service_key, service_name, items,
             total, pay_option, amount_due, parent_name, phone, child_name, child_age, email, notes, ip_hash, created_at)
            VALUES (?, \'pending\', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())');

        for ($try = 0; ; $try++) {
            $ref = booking_make_ref($child);
            try {
                $insert->execute([
                    $ref, $staffId, $staff[$staffId]['name'], $date, $start, $start + $svc['minutes'],
                    $svc['service_key'], $svc['service_name'], json_encode($svc['lines'], JSON_UNESCAPED_UNICODE),
                    $svc['total'], $pay, $due, $parent, $phone, $child, $age, $email ?: null, $notes ?: null, $ipHash,
                ]);
                break;
            } catch (PDOException $e) {
                if ($try >= 4 || $e->getCode() !== '23000') {
                    throw $e; // not a duplicate reference
                }
            }
        }
    } finally {
        $pdo->query("SELECT RELEASE_LOCK('littlejoys_booking')");
    }

    return [
        'ok'       => true,
        'ref'      => $ref,
        'staff'    => $staff[$staffId]['name'],
        'role'     => $svc['role'],
        'date'     => $date,
        'time'     => min_to_time($start),
        'end'      => min_to_time($start + $svc['minutes']),
        'minutes'  => $svc['minutes'],
        'lines'    => $svc['lines'],
        'total'    => $svc['total'],
        'payment'  => $pay,
        'due'      => $due,
        'balance'  => $svc['total'] - $due,
    ];
}

/* ------------------------------------------------------------------ email alert */

/**
 * Builds the alert email for a new booking: [to, subject, body, headers, from].
 * $b is the result of booking_create(), $in the submitted form.
 */
function booking_alert_message(array $b, array $in): array
{
    global $config;
    $to   = $config['booking']['alert_to'];
    $from = $config['booking']['alert_from'];

    $day   = DateTimeImmutable::createFromFormat('!Y-m-d', $b['date']);
    $when  = $day->format('l j F Y') . ', ' . $b['time'] . '–' . $b['end'];
    $child = trim((string) ($in['child_name'] ?? ''));
    $age   = ($in['child_age'] ?? '') === '' ? '' : ' (' . (int) $in['child_age'] . ')';
    $email = trim((string) ($in['email'] ?? ''));
    $notes = trim((string) ($in['notes'] ?? ''));
    $phone = booking_normalise_phone((string) ($in['phone'] ?? ''));

    $lines = [];
    foreach ($b['lines'] as [$label, $amount]) {
        $lines[] = '  ' . $label . ': ' . rand_format((int) $amount);
    }

    $body = implode("\n", array_filter([
        'New online booking — awaiting payment',
        '',
        'Reference: ' . $b['ref'],
        'Stylist:   ' . $b['staff'],
        'When:      ' . $when . ' (about ' . duration_label((int) $b['minutes']) . ')',
        'Child:     ' . $child . $age,
        '',
        'Services:',
        implode("\n", $lines),
        'Total:     ' . rand_format((int) $b['total']),
        $b['payment'] === 'full'
            ? 'Paying:    in full, ' . rand_format((int) $b['due'])
            : 'Paying:    ' . $config['deposit_percent'] . '% deposit, ' . rand_format((int) $b['due']) . ' (balance ' . rand_format((int) $b['balance']) . ' at the salon)',
        '',
        'Parent:    ' . trim((string) ($in['parent_name'] ?? '')),
        'Cell:      ' . $phone . '  (WhatsApp: ' . whatsappLink('27' . substr($phone, 1)) . ')',
        $email !== '' ? 'Email:     ' . $email : null,
        $notes !== '' ? "\nNotes:\n" . $notes : null,
        '',
        'The time is held for the client. Confirm once the payment reflects, or cancel to free the slot:',
        rtrim($config['site_url'], '/') . '/admin/?date=' . $b['date'],
    ], fn ($l) => $l !== null));

    $subject = 'New booking ' . $b['ref'] . ': ' . $child . ', ' . $day->format('D j M') . ' ' . $b['time'] . ' with ' . $b['staff'];

    $headers = [
        'From'                      => $config['site_name'] . ' Bookings <' . $from . '>',
        'MIME-Version'              => '1.0',
        'Content-Type'              => 'text/plain; charset=UTF-8',
        'Content-Transfer-Encoding' => '8bit',
        'X-Mailer'                  => 'LittleJoys-Booking',
    ];
    if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $headers['Reply-To'] = $email; // reply goes straight to the parent
    }

    return [$to, '=?UTF-8?B?' . base64_encode($subject) . '?=', $body, $headers, $from];
}

/** Sends the alert. Never throws: a failed email must not fail the booking. */
function booking_send_alert(array $b, array $in): bool
{
    try {
        [$to, $subject, $body, $headers, $from] = booking_alert_message($b, $in);
        if (trim($to) === '') {
            return false;
        }
        $ok = @mail($to, $subject, $body, $headers, '-f' . $from); // @: a warning would corrupt the JSON reply
        if (!$ok) {
            error_log('Little Joys booking alert: mail() failed for ' . $b['ref']);
        }
        return $ok;
    } catch (Throwable $e) {
        error_log('Little Joys booking alert: ' . $e->getMessage());
        return false;
    }
}

/* ------------------------------------------------------------------ JSON responses */

function json_response(array $data, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    header('X-Robots-Tag: noindex');
    echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}
