<?php
/**
 * MotoTrack shared helpers: session, security, auth, data access, reminders.
 */
require_once __DIR__ . '/../config/database.php';

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

/* ------------------------------------------------------------ basics */
function e($v): string
{
    return htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $path = ''): string
{
    return BASE_URL . '/' . ltrim($path, '/');
}

function redirect(string $path)
{
    header('Location: ' . url($path));
    exit;
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST';
}

function input(string $key): string
{
    return trim((string) ($_POST[$key] ?? ''));
}

function peso($n): string
{
    return '₱' . number_format((float) $n, 2);
}

function fmt_date($d): string
{
    return $d ? date('M j, Y', strtotime($d)) : '—';
}

/** Run a query with typed binding (needed for LIMIT/OFFSET with native prepares). */
function q(string $sql, array $params = []): PDOStatement
{
    $st = db()->prepare($sql);
    foreach (array_values($params) as $i => $v) {
        $st->bindValue($i + 1, $v, $v === null ? PDO::PARAM_NULL : (is_int($v) ? PDO::PARAM_INT : PDO::PARAM_STR));
    }
    $st->execute();
    return $st;
}

/* ------------------------------------------------------- flash/CSRF */
function set_flash(string $type, string $msg): void
{
    $_SESSION['flash'][] = ['type' => $type, 'msg' => $msg];
}

function get_flash(): array
{
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_check(): void
{
    $ok = isset($_POST['csrf'], $_SESSION['csrf'])
        && hash_equals($_SESSION['csrf'], (string) $_POST['csrf']);
    if (!$ok) {
        http_response_code(419);
        die('Your form session expired or the request was invalid. Go back, refresh the page and try again.');
    }
}

/* ------------------------------------------------------------- auth */
function current_user(): ?array
{
    static $user = false;
    if ($user !== false) {
        return $user;
    }
    if (empty($_SESSION['user_id'])) {
        return $user = null;
    }
    $st = q('SELECT user_id, username, email, firstname, lastname, address, role
               FROM users WHERE user_id = ?', [(int) $_SESSION['user_id']]);
    $user = $st->fetch() ?: null;
    if (!$user) {
        unset($_SESSION['user_id']);
    }
    return $user;
}

function is_admin(): bool
{
    $u = current_user();
    return $u && $u['role'] === 'admin';
}

function require_login(): void
{
    if (!current_user()) {
        set_flash('warning', 'Please log in to continue.');
        redirect('auth/login.php');
    }
}

function require_admin(): void
{
    require_login();
    if (!is_admin()) {
        http_response_code(403);
        $pageTitle = 'Access denied';
        require __DIR__ . '/header.php';
        echo '<div class="card empty"><h2>Access denied</h2>
              <p>This area is for administrators only.</p>
              <a class="btn" href="' . e(url('pages/dashboard.php')) . '">Back to dashboard</a></div>';
        require __DIR__ . '/footer.php';
        exit;
    }
}

function login_user(int $userId): void
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = $userId;
    unset($_SESSION['csrf']);
}

function password_error(string $pw): ?string
{
    if (strlen($pw) < 8) {
        return 'Password must be at least 8 characters.';
    }
    if (strlen($pw) > 72) {
        return 'Password must be 72 characters or fewer.';
    }
    if (!preg_match('/[A-Za-z]/', $pw) || !preg_match('/\d/', $pw)) {
        return 'Password must contain at least one letter and one number.';
    }
    return null;
}

/* ------------------------------------------------------ validation */
function valid_date(string $s): bool
{
    $d = DateTime::createFromFormat('Y-m-d', $s);
    return $d && $d->format('Y-m-d') === $s;
}

/** Returns float or null when not a plain non-negative number within range. */
function parse_number(string $s, float $min, float $max, ?int $maxDecimals = null): ?float
{
    if ($s === '' || !preg_match('/^\d+(\.\d+)?$/', $s)) {
        return null;
    }
    if ($maxDecimals !== null && strlen(explode('.', $s . '.')[1]) > $maxDecimals) {
        return null;
    }
    $n = (float) $s;
    return ($n < $min || $n > $max) ? null : $n;
}

/* ------------------------------------------------- motorcycle access */
function list_motorcycles(): array
{
    $sql = 'SELECT m.*, u.username AS owner FROM motorcycles m
              JOIN users u ON u.user_id = m.user_id';
    $p = [];
    if (!is_admin()) {
        $sql .= ' WHERE m.user_id = ?';
        $p[] = (int) current_user()['user_id'];
    }
    return q($sql . ' ORDER BY m.license_plate', $p)->fetchAll();
}

function get_motorcycle(int $id): ?array
{
    $sql = 'SELECT m.*, u.username AS owner FROM motorcycles m
              JOIN users u ON u.user_id = m.user_id WHERE m.motorcycle_id = ?';
    $p = [$id];
    if (!is_admin()) {
        $sql .= ' AND m.user_id = ?';
        $p[] = (int) current_user()['user_id'];
    }
    return q($sql, $p)->fetch() ?: null;
}

const RECORD_TABLES = [
    'maintenance' => 'maintenance_id',
    'fuel_log'    => 'fuel_log_id',
    'usage_log'   => 'usage_id',
];

/** Fetch a child record only if the current user may access its motorcycle. */
function get_record(string $table, int $id): ?array
{
    if (!isset(RECORD_TABLES[$table])) {
        return null;
    }
    $pk  = RECORD_TABLES[$table];
    $sql = "SELECT r.* FROM {$table} r JOIN motorcycles m ON m.motorcycle_id = r.motorcycle_id
             WHERE r.{$pk} = ?";
    $p = [$id];
    if (!is_admin()) {
        $sql .= ' AND m.user_id = ?';
        $p[] = (int) current_user()['user_id'];
    }
    return q($sql, $p)->fetch() ?: null;
}

/** Odometer readings only move current_mileage forward. */
function sync_mileage(int $motorcycleId, float $odometer): void
{
    q('UPDATE motorcycles SET current_mileage = GREATEST(current_mileage, ?)
        WHERE motorcycle_id = ?', [(string) $odometer, $motorcycleId]);
}

/* -------------------------------------- fuel efficiency & reminders */
/**
 * Fuel efficiency (km/L) between consecutive fill-ups, ordered by odometer:
 * km travelled since the previous fill-up / litres put in now (full-tank method).
 * Pairs with no forward distance or implausible values are skipped.
 */
function fuel_efficiency(int $motorcycleId): array
{
    $rows = q('SELECT log_date, odometer_reading, fuel_quantity_liters
                 FROM fuel_log WHERE motorcycle_id = ?
                ORDER BY odometer_reading, log_date', [$motorcycleId])->fetchAll();
    $segments = [];
    $km = 0.0;
    $litres = 0.0;
    for ($i = 1; $i < count($rows); $i++) {
        $dist = (float) $rows[$i]['odometer_reading'] - (float) $rows[$i - 1]['odometer_reading'];
        $l    = (float) $rows[$i]['fuel_quantity_liters'];
        if ($dist <= 0 || $l <= 0) {
            continue;
        }
        $kmpl = $dist / $l;
        if ($kmpl < 3 || $kmpl > 150) { // unsuitable data (missed fill-up / typo)
            continue;
        }
        $segments[] = ['date' => $rows[$i]['log_date'], 'distance' => $dist, 'liters' => $l, 'kmpl' => $kmpl];
        $km     += $dist;
        $litres += $l;
    }
    return [
        'enough'   => count($segments) >= 1,
        'average'  => $litres > 0 ? $km / $litres : null,
        'last'     => $segments ? end($segments)['kmpl'] : null,
        'segments' => $segments,
    ];
}

/** Predefined-rule recommendations/warnings for one motorcycle. */
function motorcycle_alerts(array $m): array
{
    $alerts  = [];
    $mid     = (int) $m['motorcycle_id'];
    $mileage = (float) $m['current_mileage'];
    $today   = new DateTime('today');
    $label   = $m['license_plate'];

    // 1. Oil change by oil_interval_km
    $oil = q("SELECT odometer_reading FROM maintenance
               WHERE motorcycle_id = ? AND LOWER(maintenance_type) = 'oil change'
               ORDER BY maintenance_date DESC, maintenance_id DESC LIMIT 1", [$mid])->fetch();
    $interval = (float) $m['oil_interval_km'];
    if ($oil) {
        $since     = $mileage - (float) $oil['odometer_reading'];
        $remaining = $interval - $since;
        if ($remaining <= 0) {
            $alerts[] = ['danger', "$label: oil change overdue by " . number_format(abs($remaining), 0) . ' km.'];
        } elseif ($remaining <= REMINDER_MILEAGE_KM) {
            $alerts[] = ['warning', "$label: oil change due in " . number_format($remaining, 0) . ' km.'];
        }
    } elseif ($mileage >= $interval) {
        $alerts[] = ['warning', "$label: no oil change recorded and mileage has passed the "
            . number_format($interval, 0) . ' km interval.'];
    }

    // 2. Latest record per maintenance type with a due date / mileage
    $seen = [];
    $rows = q('SELECT maintenance_type, next_due_date, next_due_mileage FROM maintenance
                WHERE motorcycle_id = ? ORDER BY maintenance_date DESC, maintenance_id DESC', [$mid])->fetchAll();
    foreach ($rows as $r) {
        $key = strtolower($r['maintenance_type']);
        if (isset($seen[$key])) {
            continue;
        }
        $seen[$key] = true;
        $type = $r['maintenance_type'];
        if ($r['next_due_date']) {
            $days = (int) $today->diff(new DateTime($r['next_due_date']))->format('%r%a');
            if ($days < 0) {
                $alerts[] = ['danger', "$label: $type was due on " . fmt_date($r['next_due_date']) . '.'];
            } elseif ($days <= REMINDER_DAYS) {
                $alerts[] = ['warning', "$label: $type is due " . ($days === 0 ? 'today' : "in $days day(s)") . '.'];
            }
        }
        if ($r['next_due_mileage'] !== null) {
            $left = (float) $r['next_due_mileage'] - $mileage;
            if ($left <= 0) {
                $alerts[] = ['danger', "$label: $type mileage limit passed (" . number_format((float) $r['next_due_mileage'], 0) . ' km).'];
            } elseif ($left <= REMINDER_MILEAGE_KM) {
                $alerts[] = ['warning', "$label: $type due in " . number_format($left, 0) . ' km.'];
            }
        }
    }

    // 3. Fuel efficiency
    $eff = fuel_efficiency($mid);
    if ($eff['enough'] && $eff['last'] !== null && $eff['last'] < MIN_FUEL_EFFICIENCY_KMPL) {
        $alerts[] = ['warning', "$label: low fuel efficiency (" . number_format($eff['last'], 1)
            . ' km/L, expected at least ' . MIN_FUEL_EFFICIENCY_KMPL . '). Check tire pressure, chain and riding style.'];
    }
    return $alerts;
}

const MAINTENANCE_TYPES = [
    'Oil Change', 'Chain Cleaning & Lubrication', 'Air Filter', 'Spark Plug',
    'Brake Service', 'Tire Replacement', 'Battery', 'General Check-up', 'Repair',
];

/** <select> of the motorcycles the current user may use. */
function motorcycle_select(array $bikes, int $selected, string $error = ''): string
{
    $h = '<div class="field' . ($error ? ' invalid' : '') . '"><label for="motorcycle_id">Motorcycle</label>'
       . '<select id="motorcycle_id" name="motorcycle_id" required><option value="">Select…</option>';
    foreach ($bikes as $b) {
        $h .= '<option value="' . (int) $b['motorcycle_id'] . '"' . ((int) $b['motorcycle_id'] === $selected ? ' selected' : '') . '>'
            . e($b['license_plate'] . ' — ' . $b['brand'] . ' ' . $b['model']) . '</option>';
    }
    return $h . '</select>' . ($error ? '<div class="error">' . e($error) . '</div>' : '') . '</div>';
}

function err_html(array $err, string $k): string
{
    return isset($err[$k]) ? '<div class="error">' . e($err[$k]) . '</div>' : '';
}
function fc(array $err, string $k): string
{
    return isset($err[$k]) ? 'field invalid' : 'field';
}

function get_fuel_types(bool $activeOnly = true): array
{
    return q('SELECT * FROM fuel_types' . ($activeOnly ? ' WHERE is_active = 1' : '') . ' ORDER BY fuel_type_id')->fetchAll();
}
