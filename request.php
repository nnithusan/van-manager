<?php
/* Public booking request from the customer page.
   Saves the request so it shows in the owner app (Bookings → New requests),
   even if the customer's WhatsApp message never arrives.
   No login needed, but it needs the page's token, and a few limits stop spam. */
require __DIR__ . '/db.php';
require __DIR__ . '/shared.php';

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');
function reply(bool $ok, string $msg = '', int $code = 200): void {
    http_response_code($code);
    echo json_encode(['ok' => $ok] + ($msg !== '' ? ['error' => $msg] : []));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { reply(false, 'POST only', 405); }
if (!csrf_ok($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) { reply(false, 'Please reload the page and try again', 403); }

$in = json_decode(file_get_contents('php://input'), true);
if (!is_array($in)) { reply(false, 'Bad request', 400); }
if (!empty($in['website'])) { reply(true); }   // hidden field: only robots fill it in

// at most 5 requests per visitor per hour
$now = time();
$_SESSION['req'] = array_values(array_filter($_SESSION['req'] ?? [], fn($t) => $t > $now - 3600));
if (count($_SESSION['req']) >= 5) { reply(false, 'Too many requests — please call or WhatsApp us', 429); }

$t     = fn(string $k, int $max) => mb_substr(trim(preg_replace('/\s+/u', ' ', (string) ($in[$k] ?? ''))), 0, $max);
$name  = $t('name', 80);
$phone = preg_replace('/[^\d+]/', '', (string) ($in['phone'] ?? ''));
$from  = $t('from', 120);
$to    = $t('to', 120);
$date  = (string) ($in['date'] ?? '');
$time  = preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', (string) ($in['time'] ?? '')) ? $in['time'] : '';
$km    = max(0, min(5000, (float) ($in['km'] ?? 0)));
$fare  = max(0, min(10000000, (float) ($in['fare'] ?? 0)));
$note  = $t('details', 255);

$digits = strlen(preg_replace('/\D/', '', $phone));
if ($digits < 9 || $digits > 15) { reply(false, 'Please enter a valid phone number'); }
if ($from === '' || $to === '') { reply(false, 'Please enter pickup and destination'); }
$todayLk = (new DateTime('now', new DateTimeZone('Asia/Colombo')))->format('Y-m-d');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || !checkdate((int) substr($date, 5, 2), (int) substr($date, 8, 2), (int) substr($date, 0, 4)) || $date < $todayLk) {
    $date = $todayLk;   // no date chosen: the owner sees it as "today" and calls back
}

try {
    ensure_schema();
    // whole-site limit, in case someone sends many from different browsers
    $recent = (int) db()->query("SELECT COUNT(*) FROM trips WHERE status = 'request' AND created_at > NOW() - INTERVAL 1 HOUR")->fetchColumn();
    if ($recent >= 30) { reply(false, 'Too many requests right now — please call or WhatsApp us', 429); }
    // same request sent twice (double tap / back button): keep only one
    $dup = db()->prepare("SELECT id FROM trips WHERE status = 'request' AND phone = ? AND from_place = ? AND to_place = ? AND trip_date = ? LIMIT 1");
    $dup->execute([mb_substr($phone, 0, 20), $from, $to, $date]);
    if ($dup->fetch()) { reply(true); }
    $st = db()->prepare("INSERT INTO trips SET trip_date=?, pickup_time=?, hire_type='Normal', status='request', customer=?, phone=?,
        from_place=?, to_place=?, round_trip=?, distance_km=?, amount=?, paid=0, note=?");
    $st->execute([$date, $time, $name !== '' ? $name : 'Customer', mb_substr($phone, 0, 20), $from, $to, !empty($in['round']) ? 1 : 0, round($km, 1), round($fare), $note]);
} catch (Throwable $e) {
    error_log('Van Manager request error: ' . $e->getMessage());
    reply(false, 'Could not save — please send on WhatsApp', 503);
}
$_SESSION['req'][] = $now;
reply(true);
