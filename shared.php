<?php
/* Shared by the owner app (api.php, appjs.php) and the public customer page (index.php).
   Needs db.php loaded first. */

const SETTING_KEYS = ['name', 'plate', 'pmPct', 'svcEvery', 'lastSvc', 'target', 'good', 'renew', 'fuelPrice',
                      'insRenew', 'emiRenew', 'oilEvery', 'lastOil',
                      'bizName', 'area', 'vanModel', 'seats', 'features', 'phone', 'reviews'];
const NUM_SETTINGS  = ['pmPct', 'svcEvery', 'lastSvc', 'target', 'good', 'fuelPrice', 'oilEvery', 'lastOil'];
const DATE_SETTINGS = ['renew', 'insRenew', 'emiRenew'];            // revenue licence, insurance, emission test
const TEXT_MAX      = ['features' => 300, 'reviews' => 1000];        // others: 80 characters

const SETTING_DEFAULTS = [
    'name' => 'My Van', 'plate' => '', 'pmPct' => 15, 'svcEvery' => 5000, 'lastSvc' => 0, 'target' => 0,
    'good' => 20, 'renew' => '', 'fuelPrice' => 0,
    'insRenew' => '', 'emiRenew' => '', 'oilEvery' => 5000, 'lastOil' => 0,
    // shown on the public customer page
    'bizName'  => 'Toyota TownAce A/C Van Hire',
    'area'     => 'Trincomalee',
    'vanModel' => 'Toyota TownAce',
    'seats'    => '7',
    'features' => 'A/C, With driver, Comfortable seating',
    'phone'    => '0754414849',
    'reviews'  => '',   // one per line: "Name – what they said" (real customers only)
];

/* ---------- keep older databases up to date (runs once per session) ---------- */
const SCHEMA_V = 3;
function ensure_schema(): void {
    if (($_SESSION['schema'] ?? 0) >= SCHEMA_V) { return; }
    // SHOW COLUMNS works on shared hosting too (information_schema can be restricted there)
    $add = [
        'round_trip'  => 'TINYINT(1) NOT NULL DEFAULT 0 AFTER to_place',
        // v4: bookings, customer requests, customer phone, pickup time, advance, note
        'status'      => "ENUM('done','booked','request') NOT NULL DEFAULT 'done' AFTER hire_type",
        'phone'       => "VARCHAR(20) NOT NULL DEFAULT '' AFTER customer",
        'pickup_time' => "VARCHAR(5) NOT NULL DEFAULT '' AFTER trip_date",
        'advance'     => 'DECIMAL(12,2) NOT NULL DEFAULT 0 AFTER amount',
        'note'        => "VARCHAR(255) NOT NULL DEFAULT '' AFTER paid",
    ];
    foreach ($add as $col => $def) {
        if (!db()->query("SHOW COLUMNS FROM trips LIKE '$col'")->fetch()) {
            db()->exec("ALTER TABLE trips ADD COLUMN $col $def");
        }
    }
    $_SESSION['schema'] = SCHEMA_V;
}

/** Finished hires (for the "trips done" badge on the customer page). */
function trips_done(): int {
    try {
        return (int) db()->query("SELECT COUNT(*) FROM trips WHERE hire_type <> 'Family' AND status = 'done'")->fetchColumn();
    } catch (Throwable $e) { return 0; }
}

function get_settings(): array {
    $s = SETTING_DEFAULTS;
    foreach (db()->query('SELECT skey, svalue FROM settings') as $r) {
        if (in_array($r['skey'], SETTING_KEYS, true)) {
            $s[$r['skey']] = in_array($r['skey'], NUM_SETTINGS, true) ? (float) $r['svalue'] : $r['svalue'];
        }
    }
    return $s;
}

/* ---------- hire rates ----------
   Kept on the server. The owner app gets all of it after sign-in;
   the public page gets only the customer prices (no running cost, no bargain floor).
   Rates are set for petrol at Rs 424/L; per-km prices move with the fuel price in Settings. */
const RATE = [
    'basePetrol' => 424, 'runCost' => 18, 'cityKmL' => 8, 'longKmL' => 12,
    // v4.2 (2 Dec 2026): town + full day priced for 8 km/L, so every km leaves a margin over petrol + running cost
    'city' => ['min' => 1800, 'minKm' => 10, 'perKm' => 110, 'freeWait' => 0.5, 'waitHr' => 400, 'floorKm' => 95, 'returnKm' => 70],
    'day'  => ['price' => 11000, 'hrs' => 8, 'km' => 80, 'perKm' => 110, 'extraHr' => 500],
    // long trip = day charge (van + driver for the day) + per km (petrol + running cost + small margin) + night stay
    'long' => ['day' => 7000, 'perKm' => 60, 'minKmDay' => 100, 'returnKm' => 60, 'batta' => 2500, 'floorDay' => 5500, 'floorKm' => 55],
];

function fuel_price(array $s): float {
    return (float) $s['fuelPrice'] > 0 ? (float) $s['fuelPrice'] : RATE['basePetrol'];
}

/** Customer prices only, already adjusted for today's fuel price. */
function customer_rates(array $s): array {
    $fuel = fuel_price($s);
    $adj = fn(float $kmL) => ($fuel - RATE['basePetrol']) / $kmL;
    $r5  = fn(float $n) => max(0, (int) (round($n / 5) * 5));
    $C = RATE['city']; $D = RATE['day']; $L = RATE['long'];
    $cityKm = $r5($C['perKm'] + $adj(RATE['cityKmL']));
    return [
        'city' => ['min' => $C['min'], 'minKm' => $C['minKm'], 'perKm' => $cityKm, 'freeWait' => $C['freeWait'], 'waitHr' => $C['waitHr'],
                   'returnKm' => $r5($C['returnKm'] + $adj(RATE['cityKmL']))],
        'day'  => ['price' => $D['price'], 'hrs' => $D['hrs'], 'km' => $D['km'], 'perKm' => $cityKm, 'extraHr' => $D['extraHr']],
        'long' => ['day' => $L['day'], 'perKm' => $r5($L['perKm'] + $adj(RATE['longKmL'])), 'minKmDay' => $L['minKmDay'],
                   'returnKm' => $r5($L['returnKm'] + $adj(RATE['longKmL'])), 'batta' => $L['batta']],
    ];
}

/** 0754414849 -> 94754414849 (for wa.me / tel: links) */
function intl_phone(string $p): string {
    $d = preg_replace('/\D+/', '', $p);
    if (str_starts_with($d, '0')) { $d = '94' . substr($d, 1); }
    return $d;
}
