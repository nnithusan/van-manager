<?php
/* Public customer page: the van, its details, and a fare calculator that shows
   only the customer price. Your cost, profit and bargain limit never reach this page. */
require __DIR__ . '/db.php';
require __DIR__ . '/shared.php';

$state = db_state();
if ($state === 'down')  { db_down_page(); }
if ($state === 'empty') { header('Location: install.php'); exit; }
header('Cache-Control: no-cache');

$s      = get_settings();
$phone  = intl_phone((string) $s['phone']);
$feats  = array_values(array_filter(array_map('trim', explode(',', (string) $s['features']))));
$photos = [];
if (is_dir(__DIR__ . '/photos')) {
    foreach (scandir(__DIR__ . '/photos') as $f) {
        if (preg_match('/\.(jpe?g|png|webp)$/i', $f)) { $photos[] = 'photos/' . rawurlencode($f); }
    }
    natcasesort($photos);
    $photos = array_values($photos);
}
$title = $s['bizName'] ?: 'Van Hire';
$area  = $s['area'] ?: 'Sri Lanka';
$model = $s['vanModel'] ?: 'Van';
$sub   = trim($model . ($s['seats'] ? ' · ' . $s['seats'] . ' seats' : ''));
$v     = VM_VERSION . '.' . @filemtime(__DIR__ . '/assets/lang.js') . @filemtime(__DIR__ . '/assets/site.js') . @filemtime(__DIR__ . '/assets/app.css') . @filemtime(__DIR__ . '/assets/site.css') . @filemtime(__DIR__ . '/assets/fare.js') . @filemtime(__DIR__ . '/assets/planner.js');
$boot  = ['rates' => customer_rates($s), 'phone' => $phone, 'biz' => $title, 'van' => $sub, 'area' => $area,
          'home' => ['name' => $area, 'lat' => 8.5711, 'lon' => 81.2335]];
$rates = $boot['rates'];
$wa    = $phone ? 'https://wa.me/' . $phone . '?text=' . rawurlencode("Hi! I'd like to hire the $sub in $area.") : '';
$from  = fn(int $n) => 'Rs ' . number_format($n);
/* Full site address for link previews (WhatsApp / Facebook need https://… not photos/x.jpg) */
$host  = preg_replace('/[^a-z0-9.:\-]/i', '', $_SERVER['HTTP_HOST'] ?? '');
$base  = ($https ? 'https' : 'http') . '://' . $host . rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/') . '/';
$ogImg = $photos ? $base . $photos[0] : $base . 'assets/icon-512.png';

$tripsDone = trips_done();
$tripsBadge = $tripsDone >= 10 ? (int) (floor($tripsDone / 10) * 10) : 0;   // "120+ trips done" once there are 10 or more
/* Customer reviews from Settings → Customer page (one per line: "Name – what they said") */
$reviews = [];
foreach (preg_split('/\n+/', (string) $s['reviews']) as $line) {
    $line = trim($line);
    if ($line === '') { continue; }
    $parts = preg_split('/\s+[–—-]\s+|:\s+/u', $line, 2);
    $reviews[] = count($parts) === 2 ? ['who' => trim($parts[0]), 'text' => trim($parts[1])] : ['who' => '', 'text' => $line];
}
$reviews = array_slice($reviews, 0, 6);
/* Popular trips: tap → the calculator fills in the place and works out the road distance */
$popular = [
    ['name' => 'Airport (Katunayake)', 'lat' => 7.1808, 'lon' => 79.8841, 'type' => 'long', 'round' => 0, 'icon' => 'i-plane'],
    ['name' => 'Colombo',              'lat' => 6.9271, 'lon' => 79.8612, 'type' => 'long', 'round' => 0, 'icon' => 'i-city'],
    ['name' => 'Kandy',                'lat' => 7.2906, 'lon' => 80.6337, 'type' => 'long', 'round' => 1, 'icon' => 'i-route'],
    ['name' => 'Jaffna',               'lat' => 9.6615, 'lon' => 80.0255, 'type' => 'long', 'round' => 1, 'icon' => 'i-route'],
    ['name' => 'Sigiriya',             'lat' => 7.9570, 'lon' => 80.7603, 'type' => 'long', 'round' => 1, 'icon' => 'i-route'],
    ['name' => 'Anuradhapura',         'lat' => 8.3114, 'lon' => 80.4037, 'type' => 'long', 'round' => 1, 'icon' => 'i-route'],
    ['name' => 'Pasikudah',            'lat' => 7.9275, 'lon' => 81.5610, 'type' => 'long', 'round' => 1, 'icon' => 'i-sun'],
    ['name' => 'Nilaveli Beach',       'lat' => 8.6964, 'lon' => 81.1922, 'type' => 'city', 'round' => 1, 'icon' => 'i-sun'],
];
$boot['popular'] = $popular;
/* Text that changes with the language switch (English is the key; assets/lang.js has Tamil and Sinhala).
   tr('Hello {area}', ['area' => 'Trinco']) → <span data-tr="Hello {area}" data-trv='{"area":"Trinco"}'>Hello Trinco</span> */
function tr(string $key, array $vars = [], string $tag = 'span', string $attrs = ''): string {
    $html = preg_replace_callback('/\{(\w+)\}/', fn($m) => h($vars[$m[1]] ?? ''), $key);
    return "<$tag$attrs data-tr=\"" . h($key) . '"' . ($vars ? " data-trv='" . h(json_encode($vars, JSON_UNESCAPED_UNICODE)) . "'" : '') . ">$html</$tag>";
}

/* Feature icon: picked from the words in Settings → Customer page → Features */
function feat_icon(string $f): string {
    $f = strtolower($f);
    if (preg_match('/\ba\/?c\b|air.?con/', $f))          return 'i-snow';
    if (preg_match('/driver/', $f))              return 'i-wheel';
    if (preg_match('/seat|comfort/', $f))        return 'i-seat';
    if (preg_match('/fuel|petrol/', $f))         return 'i-fuel';
    if (preg_match('/airport|trip|tour/', $f))   return 'i-route';
    if (preg_match('/safe|insur|clean/', $f))    return 'i-shield';
    return 'i-check';
}
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<meta name="theme-color" content="#0b1533">
<meta name="csrf" content="<?= h(csrf()) ?>">
<title><?= h($title) ?> · <?= h($area) ?></title>
<meta name="description" content="<?= h($sub . ' with driver in ' . $area . '. Check your fare instantly and book on WhatsApp.') ?>">
<meta property="og:type" content="website">
<meta property="og:url" content="<?= h($base) ?>">
<meta property="og:site_name" content="<?= h($title) ?>">
<meta property="og:title" content="<?= h($title . ' · ' . $area) ?>">
<meta property="og:description" content="<?= h($sub . ' with driver · Instant fare & WhatsApp booking') ?>">
<meta property="og:image" content="<?= h($ogImg) ?>">
<meta name="twitter:card" content="summary_large_image">
<link rel="canonical" href="<?= h($base) ?>">
<script>document.documentElement.classList.add('js')</script>
<link rel="icon" href="assets/icon-192.png">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/app.css?v=<?= h($v) ?>">
<link rel="stylesheet" href="assets/site.css?v=<?= h($v) ?>">
</head>
<body class="site">
<svg width="0" height="0" style="position:absolute" aria-hidden="true">
 <symbol id="i-van" viewBox="0 0 24 24"><path d="M2 16V7a2 2 0 0 1 2-2h11l5 5v6a1 1 0 0 1-1 1h-1"/><path d="M15 5v5h5"/><circle cx="6.5" cy="17" r="2"/><circle cx="16.5" cy="17" r="2"/><path d="M8.5 17h6"/></symbol>
 <symbol id="i-x" viewBox="0 0 24 24"><path d="M6 6l12 12M18 6L6 18"/></symbol>
 <symbol id="i-call" viewBox="0 0 24 24"><path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1 1 .4 1.9.7 2.8a2 2 0 0 1-.5 2.1L8 9.9a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.8.7a2 2 0 0 1 1.7 2z"/></symbol>
 <symbol id="i-chat" viewBox="0 0 24 24"><path d="M21 11.5a8.4 8.4 0 0 1-12.3 7.4L3 21l2-5.4A8.4 8.4 0 1 1 21 11.5z"/><path d="M8.5 11.5h.01M12 11.5h.01M15.5 11.5h.01"/></symbol>
 <symbol id="i-check" viewBox="0 0 24 24"><path d="M20 6L9 17l-5-5"/></symbol>
 <symbol id="i-snow" viewBox="0 0 24 24"><path d="M12 2v20M4.9 4.9l14.2 14.2M2 12h20M4.9 19.1L19.1 4.9"/><path d="M9 3.5l3 2.5 3-2.5M9 20.5l3-2.5 3 2.5M3.5 9l2.5 3-2.5 3M20.5 9L18 12l2.5 3"/></symbol>
 <symbol id="i-wheel" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><circle cx="12" cy="12" r="2.5"/><path d="M12 14.5V22M9.5 12H2.2M14.5 12h7.3"/></symbol>
 <symbol id="i-seat" viewBox="0 0 24 24"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.9M16 3.1a4 4 0 0 1 0 7.8"/></symbol>
 <symbol id="i-fuel" viewBox="0 0 24 24"><path d="M3 22V4a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v18M2 22h14M15 10h2a2 2 0 0 1 2 2v5a1.5 1.5 0 0 0 3 0V8l-3-3"/><path d="M6 7h6"/></symbol>
 <symbol id="i-route" viewBox="0 0 24 24"><circle cx="6" cy="19" r="3"/><circle cx="18" cy="5" r="3"/><path d="M9 19h8.5a3.5 3.5 0 0 0 0-7h-11a3.5 3.5 0 0 1 0-7H15"/></symbol>
 <symbol id="i-shield" viewBox="0 0 24 24"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="M9 12l2 2 4-4"/></symbol>
 <symbol id="i-city" viewBox="0 0 24 24"><path d="M3 21h18M5 21V7l6-4v18M19 21V11l-8-4"/><path d="M8 9h.01M8 12h.01M8 15h.01M8 18h.01M15 14h.01M15 17h.01"/></symbol>
 <symbol id="i-sun" viewBox="0 0 24 24"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></symbol>
 <symbol id="i-map" viewBox="0 0 24 24"><path d="M9 3L3 5.5V21l6-2.5 6 2.5 6-2.5V3l-6 2.5z"/><path d="M9 3v15.5M15 5.5V21"/></symbol>
 <symbol id="i-pin" viewBox="0 0 24 24"><path d="M20 10c0 6-8 12-8 12S4 16 4 10a8 8 0 0 1 16 0z"/><circle cx="12" cy="10" r="3"/></symbol>
 <symbol id="i-gps" viewBox="0 0 24 24"><circle cx="12" cy="12" r="7"/><circle cx="12" cy="12" r="2.5"/><path d="M12 1v4M12 19v4M1 12h4M19 12h4"/></symbol>
 <symbol id="i-search" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="M21 21l-4.3-4.3"/></symbol>
 <symbol id="i-arrow" viewBox="0 0 24 24"><path d="M5 12h14M13 6l6 6-6 6"/></symbol>
 <symbol id="i-left" viewBox="0 0 24 24"><path d="M15 18l-6-6 6-6"/></symbol>
 <symbol id="i-right" viewBox="0 0 24 24"><path d="M9 18l6-6-6-6"/></symbol>
 <symbol id="i-clock" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/></symbol>
 <symbol id="i-swap" viewBox="0 0 24 24"><path d="M17 2l4 4-4 4"/><path d="M3 12v-2a4 4 0 0 1 4-4h14"/><path d="M7 22l-4-4 4-4"/><path d="M21 12v2a4 4 0 0 1-4 4H3"/></symbol>
 <symbol id="i-tag" viewBox="0 0 24 24"><path d="M20.6 13.4l-7.2 7.2a2 2 0 0 1-2.8 0L2 12V2h10l8.6 8.6a2 2 0 0 1 0 2.8z"/><circle cx="7" cy="7" r="1.5"/></symbol>
 <symbol id="i-plane" viewBox="0 0 24 24"><path d="M17.8 19.2L16 11l3.5-3.5C21 6 21.5 4 21 3c-1-.5-3 0-4.5 1.5L13 8 4.8 6.2c-.5-.1-.9.1-1.1.5l-.3.5c-.2.5-.1 1 .3 1.3L9 12l-2 3H4l-1 1 3 2 2 3 1-1v-3l3-2 3.5 5.3c.3.4.8.5 1.3.3l.5-.2c.4-.3.6-.7.5-1.2z"/></symbol>
 <symbol id="i-quote" viewBox="0 0 24 24"><path d="M3 21c3 0 7-1 7-8V5c0-1.25-.756-2.017-2-2H4c-1.25 0-2 .75-2 1.972V11c0 1.25.75 2 2 2 1 0 1 0 1 1v1c0 1-1 2-2 2s-1 .008-1 1.031V20c0 1 0 1 1 1z"/><path d="M15 21c3 0 7-1 7-8V5c0-1.25-.757-2.017-2-2h-4c-1.25 0-2 .75-2 1.972V11c0 1.25.75 2 2 2h.75c0 2.25.25 4-2.75 4v3c0 1 0 1 1 1z"/></symbol>
 <symbol id="i-globe" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="M2 12h20M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></symbol>
 <symbol id="i-spark" viewBox="0 0 24 24"><path d="M12 3l1.9 5.6L19.5 10l-5.6 1.9L12 17.5l-1.9-5.6L4.5 10l5.6-1.4z"/><path d="M19 15l.8 2.2L22 18l-2.2.8L19 21l-.8-2.2L16 18l2.2-.8z"/></symbol>
 <symbol id="i-info" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4M12 8h.01"/></symbol>
</svg>

<?php if (user()): ?>
<div class="ownbar">You're signed in as the owner · <a href="app.php">Open your Van Manager →</a></div>
<?php endif; ?>

<header class="topbar" id="topbar">
 <div class="wrap tb">
  <a class="brand" href="#top" aria-label="<?= h($title) ?>">
   <span class="logo"><svg class="svg"><use href="#i-van"/></svg></span>
   <span><b><?= h($title) ?></b><small><?= h($area) ?> · <?= tr('with driver') ?></small></span>
  </a>
  <nav class="tnav" aria-label="Sections">
   <a href="#services"><?= tr('Services') ?></a><a href="#popular"><?= tr('Popular trips') ?></a><a href="#fare"><?= tr('Fare') ?></a><a href="#how"><?= tr('How to book') ?></a>
  </nav>
  <div class="lang" id="lang" role="group" aria-label="Language">
   <button type="button" data-lang="en" aria-pressed="true" aria-label="English">EN</button><button type="button" data-lang="ta" aria-pressed="false" lang="ta" aria-label="தமிழ்"><span class="lf">தமிழ்</span><span class="ls">த</span></button><button type="button" data-lang="si" aria-pressed="false" lang="si" aria-label="සිංහල"><span class="lf">සිංහල</span><span class="ls">සිං</span></button>
  </div>
  <?php if ($phone): ?>
  <a class="tbtn call" href="tel:+<?= h($phone) ?>" aria-label="Call <?= h($s['phone']) ?>"><svg class="svg"><use href="#i-call"/></svg><?= tr('Call') ?></a>
  <a class="tbtn wa" href="<?= h($wa) ?>" target="_blank" rel="noopener"><svg class="svg"><use href="#i-chat"/></svg><span>WhatsApp</span></a>
  <?php endif; ?>
 </div>
</header>

<main id="top">
 <section class="hero2">
  <div class="wrap h2grid">
   <div class="htext rv">
    <span class="eyebrow"><i></i> <?= tr('Available for bookings · {area}', ['area' => $area]) ?></span>
    <?= tr('Comfortable A/C van hire,<br><em>driver included.</em>', [], 'h1') ?>
    <?= tr('Town rides, full-day hire and long trips across Sri Lanka in our {sub}. See your price in seconds and book on WhatsApp.', ['sub' => $sub], 'p', ' class="lead"') ?>
    <div class="hcta">
     <a class="cta pri" href="#fare"><svg class="svg"><use href="#i-tag"/></svg> <?= tr('Get your fare') ?></a>
     <?php if ($wa): ?><a class="cta wa2b" href="<?= h($wa) ?>" target="_blank" rel="noopener"><svg class="svg"><use href="#i-chat"/></svg> WhatsApp</a><?php endif; ?>
    </div>
    <ul class="trust">
     <?php if ($tripsBadge): ?><li><svg class="svg"><use href="#i-check"/></svg><?= tr('{n}+ trips done', ['n' => $tripsBadge]) ?></li><?php endif; ?>
     <li><svg class="svg"><use href="#i-wheel"/></svg><?= tr('Experienced driver') ?></li>
     <li><svg class="svg"><use href="#i-fuel"/></svg><?= tr('Fuel included') ?></li>
     <li><svg class="svg"><use href="#i-clock"/></svg><?= tr('Instant price') ?></li>
    </ul>
   </div>

   <div class="vcard rv">
    <div class="vmedia">
     <?php if ($photos): ?>
      <div class="gallery" id="gallery">
       <?php foreach ($photos as $i => $p): ?><img src="<?= h($p) ?>" alt="<?= h($sub) ?> photo <?= $i + 1 ?>" <?= $i ? 'loading="lazy"' : '' ?>><?php endforeach; ?>
      </div>
      <?php if (count($photos) > 1): ?>
       <button class="gnav prev" type="button" data-g="-1" aria-label="Previous photo"><svg class="svg"><use href="#i-left"/></svg></button>
       <button class="gnav next" type="button" data-g="1" aria-label="Next photo"><svg class="svg"><use href="#i-right"/></svg></button>
       <div class="gdots" id="gdots"><?php foreach ($photos as $i => $p): ?><button type="button" aria-label="Photo <?= $i + 1 ?>"<?= $i ? '' : ' class="on"' ?>></button><?php endforeach; ?></div>
      <?php endif; ?>
     <?php else: ?>
      <div class="vanart"><svg class="svg"><use href="#i-van"/></svg></div>
     <?php endif; ?>
     <?php if ($s['plate']): ?><span class="plate"><?= h($s['plate']) ?></span><?php endif; ?>
    </div>
    <div class="vbody">
     <div class="vtitle"><h2><?= h($model) ?></h2><?php if ($s['seats']): ?><span class="badge"><svg class="svg"><use href="#i-seat"/></svg><?= tr('{n} seats', ['n' => $s['seats']]) ?></span><?php endif; ?></div>
     <ul class="feats">
      <?php foreach ($feats as $f): ?><li><svg class="svg"><use href="#<?= feat_icon($f) ?>"/></svg><?= h($f) ?></li><?php endforeach; ?>
     </ul>
    </div>
   </div>
  </div>
 </section>

 <div class="wrap">
  <section class="sec" id="services">
   <div class="sechd rv"><?= tr('Services', [], 'span', ' class="kicker"') ?><?= tr('Pick the ride that suits you', [], 'h2') ?></div>
   <div class="svcs">
    <button type="button" class="svc rv" data-pick="city">
     <span class="sic"><svg class="svg"><use href="#i-city"/></svg></span>
     <?= tr('Town ride', [], 'b') ?><?= tr('Shopping, hospital, station or a quick drop around {area}.', ['area' => $area], 'small') ?>
     <?= tr('From <strong>{p}</strong>', ['p' => $from((int) $rates['city']['min'])], 'span', ' class="sfrom"') ?>
     <span class="sgo"><?= tr('Check fare') ?> <svg class="svg"><use href="#i-arrow"/></svg></span>
    </button>
    <button type="button" class="svc rv" data-pick="day">
     <span class="sic"><svg class="svg"><use href="#i-sun"/></svg></span>
     <?= tr('Full day', [], 'b') ?><?= tr('{hrs} hours and {km} km with the driver — family outings and events.', ['hrs' => (int) $rates['day']['hrs'], 'km' => (int) $rates['day']['km']], 'small') ?>
     <?= tr('From <strong>{p}</strong>', ['p' => $from((int) $rates['day']['price'])], 'span', ' class="sfrom"') ?>
     <span class="sgo"><?= tr('Check fare') ?> <svg class="svg"><use href="#i-arrow"/></svg></span>
    </button>
    <button type="button" class="svc rv" data-pick="long">
     <span class="sic"><svg class="svg"><use href="#i-route"/></svg></span>
     <?= tr('Long trip', [], 'b') ?><?= tr('Airport, Kandy, Colombo, Jaffna — return trips or one-way drops.', [], 'small') ?>
     <?= tr('<strong>{d}</strong> a day + {k} / km', ['d' => $from((int) $rates['long']['day']), 'k' => 'Rs ' . (int) $rates['long']['perKm']], 'span', ' class="sfrom"') ?>
     <span class="sgo"><?= tr('Check fare') ?> <svg class="svg"><use href="#i-arrow"/></svg></span>
    </button>
   </div>
   <!-- trip helper (assets/planner.js): a few questions → the best plan for this trip -->
   <button type="button" class="helper rv" data-plan>
    <span class="hic"><svg class="svg"><use href="#i-spark"/></svg></span>
    <span class="htx"><?= tr('Not sure which one to pick?', [], 'b') ?><?= tr('Answer a few quick questions — we show every plan for your trip, cheapest first.', [], 'small') ?></span>
    <span class="hgo"><?= tr('Find my best plan') ?> <svg class="svg"><use href="#i-arrow"/></svg></span>
   </button>
  </section>

  <section class="sec" id="popular">
   <div class="sechd rv"><?= tr('Popular trips', [], 'span', ' class="kicker"') ?><?= tr('Where are you going?', [], 'h2') ?><?= tr('Tap a place — the fare is worked out for you.', [], 'p', ' class="secsub"') ?></div>
   <div class="pops">
    <?php foreach ($popular as $i => $p): ?>
    <button type="button" class="pop rv" data-pop="<?= $i ?>">
     <span class="pic"><svg class="svg"><use href="#<?= h($p['icon']) ?>"/></svg></span>
     <span class="ptx"><?= tr($p['name'], [], 'b') ?><?= tr($p['type'] === 'city' ? 'Town ride' : ($p['round'] ? 'Return trip' : 'One-way drop'), [], 'small') ?></span>
     <svg class="svg pgo"><use href="#i-arrow"/></svg>
    </button>
    <?php endforeach; ?>
   </div>
  </section>

  <section class="sec" id="fare">
   <div class="sechd rv"><?= tr('Instant fare', [], 'span', ' class="kicker"') ?><?= tr('Check your price', [], 'h2') ?></div>
   <div class="grid sitegrid">
    <section class="card calc rv">
     <button type="button" class="helplink" data-plan><svg class="svg"><use href="#i-spark"/></svg><?= tr('Not sure? Let us find the best plan') ?><svg class="svg"><use href="#i-arrow"/></svg></button>
     <div class="seg" id="fType" role="group" aria-label="Trip type">
      <button type="button" data-t="city" aria-pressed="true"><svg class="svg"><use href="#i-city"/></svg><?= tr('Town ride') ?></button><button type="button" data-t="day" aria-pressed="false"><svg class="svg"><use href="#i-sun"/></svg><?= tr('Full day') ?></button><button type="button" data-t="long" aria-pressed="false"><svg class="svg"><use href="#i-route"/></svg><?= tr('Long trip') ?></button>
     </div>
     <form id="fareF" class="fg" autocomplete="off" onsubmit="return false"></form>
    </section>
    <div class="side">
     <section class="card fare-out rv" id="fareOut">
      <div class="fo-hd"><?= tr('Your fare (estimate)', [], 'small') ?><span class="live"><i></i><?= tr('Live') ?></span></div>
      <div class="fare-amt" id="fTotal" aria-live="polite">Rs 0</div>
      <div id="fLines"></div>
      <div class="btns">
       <button class="btn" type="button" id="fBook"><svg class="svg"><use href="#i-chat"/></svg> <?= tr('Book on WhatsApp') ?></button>
      </div>
      <?php if ($phone): ?><a class="btn ghost callwide" href="tel:+<?= h($phone) ?>"><svg class="svg"><use href="#i-call"/></svg> <?= tr('Call {phone}', ['phone' => $s['phone']]) ?></a><?php endif; ?>
     </section>
     <section class="card rv">
      <div class="ch"><?= tr('Good to know', [], 'h2') ?></div>
      <ul class="good">
       <li><svg class="svg"><use href="#i-fuel"/></svg><?= tr('Driver and fuel are included in the price.') ?></li>
       <li><svg class="svg"><use href="#i-clock"/></svg><?= tr('First 30 minutes of waiting is free on town rides.') ?></li>
       <li><svg class="svg"><use href="#i-route"/></svg><?= tr('Highway toll and parking are paid by the customer on long trips.') ?></li>
       <li><svg class="svg"><use href="#i-info"/></svg><?= tr('This is an estimate — we confirm the final price on WhatsApp before your trip.') ?></li>
      </ul>
     </section>
    </div>
   </div>
  </section>

  <?php if ($reviews): ?>
  <section class="sec" id="reviews">
   <div class="sechd rv"><?= tr('Reviews', [], 'span', ' class="kicker"') ?><?= tr('What customers say', [], 'h2') ?></div>
   <div class="revs">
    <?php foreach ($reviews as $r): ?>
    <figure class="rev rv"><svg class="svg"><use href="#i-quote"/></svg><blockquote><?= h($r['text']) ?></blockquote><?php if ($r['who'] !== ''): ?><figcaption><?= h($r['who']) ?></figcaption><?php endif; ?></figure>
    <?php endforeach; ?>
   </div>
  </section>
  <?php endif; ?>

  <section class="sec" id="how">
   <div class="sechd rv"><?= tr('How to book', [], 'span', ' class="kicker"') ?><?= tr('Three easy steps', [], 'h2') ?></div>
   <ol class="steps">
    <li class="rv"><span class="sn">1</span><svg class="svg"><use href="#i-pin"/></svg><?= tr('Enter your trip', [], 'b') ?><?= tr('Pickup, destination and date — the price shows up straight away.', [], 'small') ?></li>
    <li class="rv"><span class="sn">2</span><svg class="svg"><use href="#i-chat"/></svg><?= tr('Send on WhatsApp', [], 'b') ?><?= tr('One tap sends us the trip details and the estimate.', [], 'small') ?></li>
    <li class="rv"><span class="sn">3</span><svg class="svg"><use href="#i-shield"/></svg><?= tr('We confirm & pick you up', [], 'b') ?><?= tr('We reply with the final price and arrive on time.', [], 'small') ?></li>
   </ol>
  </section>
 </div>
</main>

<footer class="sfoot">
 <div class="wrap sfgrid">
  <div class="brand"><span class="logo"><svg class="svg"><use href="#i-van"/></svg></span><span><b><?= h($title) ?></b><small><?= h($sub) ?> · <?= h($area) ?></small></span></div>
  <?php if ($phone): ?><div class="sfc"><a href="tel:+<?= h($phone) ?>"><svg class="svg"><use href="#i-call"/></svg><?= h($s['phone']) ?></a><a href="<?= h($wa) ?>" target="_blank" rel="noopener"><svg class="svg"><use href="#i-chat"/></svg>WhatsApp</a></div><?php endif; ?>
 </div>
 <div class="wrap sfcopy">© <?= date('Y') ?> <?= h($title) ?> · <?= h($area) ?></div>
</footer>

<div class="mbar" id="mbar">
 <div class="mb-amt"><?= tr('Your fare', [], 'small') ?><b id="mbTotal" data-tr="Get a price">Get a price</b></div>
 <?php if ($phone): ?><a class="mb-call" href="tel:+<?= h($phone) ?>" aria-label="Call"><svg class="svg"><use href="#i-call"/></svg></a><?php endif; ?>
 <button class="mb-book" type="button" id="mbBook"><svg class="svg"><use href="#i-chat"/></svg><?= tr('Book') ?></button>
</div>

<!-- booking: name + phone, then WhatsApp. The request is also saved for the owner app. -->
<div class="ov" id="bkOv"><div class="sheet bksheet" role="dialog" aria-modal="true" aria-labelledby="bkTitle">
 <div class="sh"><?= tr('Almost done', [], 'h3', ' id="bkTitle"') ?><button class="x" type="button" data-bkclose aria-label="Close"><svg class="svg"><use href="#i-x"/></svg></button></div>
 <div class="bksum" id="bkSum"></div>
 <form id="bkF" class="fg" autocomplete="on" novalidate>
  <label class="full"><?= tr('Your name') ?><input name="name" maxlength="80" autocomplete="name"></label>
  <label class="full"><?= tr('Phone number') ?><input name="phone" type="tel" inputmode="tel" maxlength="20" autocomplete="tel" placeholder="07X XXX XXXX" required></label>
  <label class="full"><?= tr('Date') ?><input name="date" type="date"></label>
  <label class="full"><?= tr('Pickup time') ?><input name="time" type="time"></label>
  <input name="website" tabindex="-1" autocomplete="off" class="hp" aria-hidden="true">
  <div class="btns full"><button class="btn wabtn" type="submit"><svg class="svg"><use href="#i-chat"/></svg> <?= tr('Send on WhatsApp') ?></button></div>
  <?= tr('Your request is also saved with us, so we can call you back.', [], 'p', ' class="full bknote"') ?>
 </form>
</div></div>

<div class="toast" id="toast"></div>
<script>window.VM_SITE=<?= json_encode($boot, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;</script>
<script src="assets/lang.js?v=<?= h($v) ?>"></script>
<script src="assets/fare.js?v=<?= h($v) ?>"></script>
<script src="assets/site.js?v=<?= h($v) ?>"></script>
<script src="assets/planner.js?v=<?= h($v) ?>"></script>
</body>
</html>
