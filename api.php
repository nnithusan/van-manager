<?php
/* Van Manager JSON API — every call needs a signed-in session; POST calls also need the CSRF token. */
require __DIR__ . '/db.php';
require __DIR__ . '/shared.php';

function out(array $a): void { header('Content-Type: application/json; charset=utf-8'); echo json_encode(['ok' => true] + $a); exit; }
function fail(string $m, int $code = 400): void { http_response_code($code); header('Content-Type: application/json; charset=utf-8'); echo json_encode(['ok' => false, 'error' => $m]); exit; }

header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');   // free hosts / phone browsers must never serve old data
if (!user()) { fail('Not signed in', 401); }

$action = $_GET['action'] ?? '';
$in = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) { fail('Session expired — please reload the page', 403); }
    $in = json_decode(file_get_contents('php://input'), true);
    if (!is_array($in)) { $in = []; }
}

const HIRE_TYPES   = ['Normal', 'PickMe', 'Family'];
const TRIP_STATUS  = ['done', 'booked', 'request'];   // done = counted in profit; booked = upcoming; request = sent from the customer page

/* ensure_schema() lives in shared.php (the public booking form uses it too) */
try { ensure_schema(); } catch (Throwable $e) { error_log('Van Manager DB error: ' . $e->getMessage()); fail('Database not reachable — try again in a minute', 503); }

/* ---------- row <-> item mapping ---------- */
function int_or_null($v) { return $v === null || $v === '' ? null : (int) $v; }

function trip_item(array $r): array {
    return [
        'id' => 't' . $r['id'], 'type' => 'trip', 'date' => $r['trip_date'], 'hire' => $r['hire_type'],
        'customer' => $r['customer'], 'from' => $r['from_place'], 'to' => $r['to_place'], 'round' => (bool) $r['round_trip'],
        'startKm' => int_or_null($r['start_km']), 'endKm' => int_or_null($r['end_km']),
        'km' => (float) $r['distance_km'], 'amount' => (float) $r['amount'], 'commission' => (float) $r['commission'],
        'cost' => (float) $r['other_cost'], 'paid' => (bool) $r['paid'], 'ts' => strtotime($r['created_at']) * 1000,
        'status' => $r['status'] ?? 'done', 'phone' => $r['phone'] ?? '', 'time' => $r['pickup_time'] ?? '',
        'advance' => (float) ($r['advance'] ?? 0), 'note' => $r['note'] ?? '',
    ];
}

function exp_item(array $r): array {
    return [
        'id' => 'e' . $r['id'], 'type' => 'exp', 'date' => $r['exp_date'], 'cat' => $r['category'],
        'amount' => (float) $r['amount'], 'litres' => (float) $r['litres'], 'price' => (float) $r['price_per_litre'],
        'odo' => int_or_null($r['odometer']), 'note' => $r['note'], 'ts' => strtotime($r['created_at']) * 1000,
    ];
}

function text(array $it, string $k, int $max): string {
    return mb_substr(trim((string) ($it[$k] ?? '')), 0, $max);
}
function money(array $it, string $k): float {
    $v = (float) ($it[$k] ?? 0);
    if ($v < 0 || $v > 99999999) { fail("Please check the amount ($k)"); }
    return round($v, 2);
}
function km_or_null(array $it, string $k): ?int {
    $v = $it[$k] ?? null;
    if ($v === null || $v === '' || (float) $v <= 0) { return null; }
    return min(9999999, (int) round((float) $v));
}

/** Insert or update one trip/expense. $insertOnly ignores incoming ids (used by restore). */
function save_item(array $it, bool $insertOnly = false): array {
    $date = (string) ($it['date'] ?? '');
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || !checkdate((int) substr($date, 5, 2), (int) substr($date, 8, 2), (int) substr($date, 0, 4))) {
        fail('Please choose a valid date');
    }
    $uid = user()['id'];
    $id  = (string) ($it['id'] ?? '');

    if (($it['type'] ?? '') === 'trip') {
        $hire = in_array($it['hire'] ?? '', HIRE_TYPES, true) ? $it['hire'] : 'Normal';
        $from = text($it, 'from', 120);
        $to   = text($it, 'to', 120);
        if ($from === '' || $to === '') { fail('Please enter where the trip started and ended'); }
        $km = (float) ($it['km'] ?? 0);
        if ($km < 0 || $km > 100000) { fail('Please check the distance'); }
        $status = in_array($it['status'] ?? '', TRIP_STATUS, true) && $hire === 'Normal' ? $it['status'] : 'done';
        $time   = preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', (string) ($it['time'] ?? '')) ? $it['time'] : '';
        $phone  = mb_substr(preg_replace('/[^\d+ ]/', '', (string) ($it['phone'] ?? '')), 0, 20);
        $amount = $hire === 'Family' ? 0 : money($it, 'amount');
        $row = [
            $date, $time, $hire, $status, text($it, 'customer', 150), trim($phone), $from, $to, !empty($it['round']) ? 1 : 0, km_or_null($it, 'startKm'), km_or_null($it, 'endKm'), round($km, 1),
            $amount, $hire === 'Normal' ? min($amount, money($it, 'advance')) : 0,
            $hire === 'PickMe' ? money($it, 'commission') : 0,
            $hire === 'Family' ? money($it, 'cost') : 0,
            ($hire === 'Family' || ($it['paid'] ?? true) !== false) ? 1 : 0,
            text($it, 'note', 255),
        ];
        $cols = 'trip_date=?, pickup_time=?, hire_type=?, status=?, customer=?, phone=?, from_place=?, to_place=?, round_trip=?, start_km=?, end_km=?, distance_km=?, amount=?, advance=?, commission=?, other_cost=?, paid=?, note=?';
        if (!$insertOnly && preg_match('/^t(\d+)$/', $id, $m)) {
            $st = db()->prepare("UPDATE trips SET $cols WHERE id=?");
            $st->execute([...$row, (int) $m[1]]);
            $newId = (int) $m[1];
        } else {
            $st = db()->prepare("INSERT INTO trips SET $cols, created_by=?");
            $st->execute([...$row, $uid]);
            $newId = (int) db()->lastInsertId();
        }
        $st = db()->prepare('SELECT * FROM trips WHERE id=?');
        $st->execute([$newId]);
        $r = $st->fetch();
        if (!$r) { fail('That record no longer exists', 404); }
        return trip_item($r);
    }

    if (($it['type'] ?? '') === 'exp') {
        $cat = text($it, 'cat', 60);
        if ($cat === '') { fail('Please choose an expense type'); }
        $isFuel = stripos($cat, 'Petrol') !== false;
        $row = [
            $date, $cat, money($it, 'amount'),
            $isFuel ? round((float) ($it['litres'] ?? 0), 2) : 0,
            $isFuel ? money($it, 'price') : 0,
            km_or_null($it, 'odo'), text($it, 'note', 255),
        ];
        if (!$insertOnly && preg_match('/^e(\d+)$/', $id, $m)) {
            $st = db()->prepare('UPDATE expenses SET exp_date=?, category=?, amount=?, litres=?, price_per_litre=?, odometer=?, note=? WHERE id=?');
            $st->execute([...$row, (int) $m[1]]);
            $newId = (int) $m[1];
        } else {
            $st = db()->prepare('INSERT INTO expenses (exp_date, category, amount, litres, price_per_litre, odometer, note, created_by) VALUES (?,?,?,?,?,?,?,?)');
            $st->execute([...$row, $uid]);
            $newId = (int) db()->lastInsertId();
        }
        $st = db()->prepare('SELECT * FROM expenses WHERE id=?');
        $st->execute([$newId]);
        $r = $st->fetch();
        if (!$r) { fail('That record no longer exists', 404); }
        return exp_item($r);
    }

    fail('Unknown record type');
}

function save_settings(array $in): void {
    $st = db()->prepare('INSERT INTO settings (skey, svalue) VALUES (?, ?) ON DUPLICATE KEY UPDATE svalue = VALUES(svalue)');
    foreach (SETTING_KEYS as $k) {
        if (!array_key_exists($k, $in)) { continue; }
        $v = $in[$k];
        if (in_array($k, NUM_SETTINGS, true)) {
            $v = max(0, min(99999999, (float) $v));
        } elseif (in_array($k, DATE_SETTINGS, true)) {
            $v = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $v) ? $v : '';
        } else {
            $v = mb_substr(trim(str_replace("\r", '', (string) $v)), 0, TEXT_MAX[$k] ?? 80);
        }
        $st->execute([$k, (string) $v]);
    }
}

function all_items(): array {
    $items = [];
    foreach (db()->query('SELECT * FROM trips ORDER BY trip_date DESC, id DESC') as $r)    { $items[] = trip_item($r); }
    foreach (db()->query('SELECT * FROM expenses ORDER BY exp_date DESC, id DESC') as $r) { $items[] = exp_item($r); }
    return $items;
}

/* ---------- actions ---------- */
try {
    switch ($action) {
        case 'all':
            out(['items' => all_items(), 'settings' => get_settings(), 'user' => user()]);

        case 'save':
            out(['item' => save_item($in)]);

        case 'delete':
            if (!preg_match('/^([te])(\d+)$/', (string) ($in['id'] ?? ''), $m)) { fail('Unknown record'); }
            $table = $m[1] === 't' ? 'trips' : 'expenses';
            db()->prepare("DELETE FROM $table WHERE id = ?")->execute([(int) $m[2]]);
            out([]);

        case 'settings':
            save_settings($in);
            out(['settings' => get_settings()]);

        case 'password':
            $st = db()->prepare('SELECT password_hash FROM users WHERE id = ?');
            $st->execute([user()['id']]);
            if (!password_verify((string) ($in['current'] ?? ''), (string) $st->fetchColumn())) { fail('Current password is wrong'); }
            if (strlen((string) ($in['new'] ?? '')) < 6) { fail('New password must be at least 6 characters'); }
            db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([password_hash($in['new'], PASSWORD_DEFAULT), user()['id']]);
            out([]);

        case 'import':
            $data = $in['data'] ?? null;
            if (!is_array($data)) { fail('That backup file is not valid'); }
            db()->beginTransaction();
            $n = 0;
            foreach ($data as $it) {
                if (!is_array($it)) { continue; }
                if (($it['type'] ?? '') === 'settings') { save_settings($it); continue; }
                if (in_array($it['type'] ?? '', ['trip', 'exp'], true)) { save_item($it, true); $n++; }
            }
            db()->commit();
            out(['count' => $n]);

        case 'export_json':
            header('Content-Type: application/json; charset=utf-8');
            header('Content-Disposition: attachment; filename="van-manager-backup-' . date('Y-m-d') . '.json"');
            $data = all_items();
            $data[] = ['id' => 'settings', 'type' => 'settings'] + get_settings();
            echo json_encode(['app' => 'van-manager', 'v' => 3, 'exported' => date('c'), 'data' => $data], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
            exit;

        case 'export_csv':
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="van-manager-' . date('Y-m-d') . '.csv"');
            $f = fopen('php://output', 'w');
            fwrite($f, "\xEF\xBB\xBF"); // so Excel reads Tamil/Unicode text correctly
            fputcsv($f, ['Date', 'Kind', 'Trip', 'Category', 'From', 'To', 'Customer / Note', 'Km', 'Litres', 'Price per litre', 'Amount', 'Commission', 'Paid', 'Status', 'Phone', 'Advance', 'Time'], ',', '"', '');
            $items = all_items();
            usort($items, fn($a, $b) => strcmp($b['date'], $a['date']));
            foreach ($items as $i) {
                fputcsv($f, $i['type'] === 'trip'
                    ? [$i['date'], $i['hire'] === 'Family' ? 'Family trip' : 'Hire', $i['round'] ? 'Return' : 'One way', $i['hire'], $i['from'], $i['to'], $i['customer'], $i['km'], '', '', $i['hire'] === 'Family' ? $i['cost'] : $i['amount'], $i['commission'], $i['paid'] ? 'Yes' : 'No', ['done' => 'Done', 'booked' => 'Booking', 'request' => 'Request'][$i['status']] ?? 'Done', $i['phone'], $i['advance'] ?: '', $i['time']]
                    : [$i['date'], 'Expense', '', $i['cat'], '', '', $i['note'], '', $i['litres'] ?: '', $i['price'] ?: '', $i['amount'], '', ''], ',', '"', '');
            }
            fclose($f);
            exit;

        default:
            fail('Unknown action', 404);
    }
} catch (PDOException $e) {
    try { if (db()->inTransaction()) { db()->rollBack(); } } catch (Throwable $x) { /* connection already gone */ }
    error_log('Van Manager DB error: ' . $e->getMessage());
    fail('Database not reachable — please try again in a minute', 503);
}
