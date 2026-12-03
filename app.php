<?php
require __DIR__ . '/db.php';
require_login();
header('Cache-Control: no-store');   // page carries the CSRF token, so never cache it
// new CSS/JS after every upload: the file's change time is part of the link
$v = VM_VERSION . '.' . @filemtime(__DIR__ . '/private/owner.php') . @filemtime(__DIR__ . '/assets/app.css') . @filemtime(__DIR__ . '/assets/owner.css') . @filemtime(__DIR__ . '/assets/fare.js');
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<meta name="csrf" content="<?= h(csrf()) ?>">
<meta name="theme-color" content="#0b1533">
<link rel="manifest" href="manifest.json" crossorigin="use-credentials">
<link rel="apple-touch-icon" href="assets/icon-192.png">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-title" content="Van Manager">
<title>Van Manager</title>
<link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24'%3E%3Crect width='24' height='24' rx='6' fill='%232f54eb'/%3E%3Cpath d='M4 15V8a1 1 0 0 1 1-1h8l4 4v4M13 7v4h4' fill='none' stroke='white' stroke-width='1.6'/%3E%3Ccircle cx='7.5' cy='15.5' r='1.6' fill='white'/%3E%3Ccircle cx='15' cy='15.5' r='1.6' fill='white'/%3E%3C/svg%3E">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/app.css?v=<?= h($v) ?>">
<link rel="stylesheet" href="assets/owner.css?v=<?= h($v) ?>">
</head>
<body class="owner">
<svg width="0" height="0" style="position:absolute" aria-hidden="true">
 <symbol id="i-van" viewBox="0 0 24 24"><path d="M2 16V7a2 2 0 0 1 2-2h11l5 5v6a1 1 0 0 1-1 1h-1"/><path d="M15 5v5h5"/><circle cx="6.5" cy="17" r="2"/><circle cx="16.5" cy="17" r="2"/><path d="M8.5 17h6"/></symbol>
 <symbol id="i-phone" viewBox="0 0 24 24"><rect x="6" y="2" width="12" height="20" rx="2.5"/><path d="M11 18h2"/></symbol>
 <symbol id="i-home" viewBox="0 0 24 24"><path d="M3 11l9-7 9 7"/><path d="M5 10v10h14V10"/><path d="M10 20v-6h4v6"/></symbol>
 <symbol id="i-fuel" viewBox="0 0 24 24"><path d="M4 21V5a2 2 0 0 1 2-2h7a2 2 0 0 1 2 2v16"/><path d="M3 21h13"/><path d="M15 9h2a2 2 0 0 1 2 2v6a1.5 1.5 0 0 0 3 0V8l-3-3"/><path d="M7 7h5"/></symbol>
 <symbol id="i-wrench" viewBox="0 0 24 24"><path d="M14.7 6.3a4 4 0 0 0-5.4 5.4L3 18l3 3 6.3-6.3a4 4 0 0 0 5.4-5.4l-2.6 2.6-2.4-.6-.6-2.4z"/></symbol>
 <symbol id="i-list" viewBox="0 0 24 24"><path d="M8 6h13M8 12h13M8 18h13"/><circle cx="3.5" cy="6" r="1"/><circle cx="3.5" cy="12" r="1"/><circle cx="3.5" cy="18" r="1"/></symbol>
 <symbol id="i-chart" viewBox="0 0 24 24"><path d="M3 3v18h18"/><rect x="7" y="11" width="3" height="6"/><rect x="12" y="7" width="3" height="10"/><rect x="17" y="13" width="3" height="4"/></symbol>
 <symbol id="i-gear" viewBox="0 0 24 24"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-1.8-.3 1.7 1.7 0 0 0-1 1.5V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-1.1-1.5 1.7 1.7 0 0 0-1.8.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.7 1.7 0 0 0 .3-1.8 1.7 1.7 0 0 0-1.5-1H3a2 2 0 1 1 0-4h.1a1.7 1.7 0 0 0 1.5-1.1 1.7 1.7 0 0 0-.3-1.8l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 1.8.3H9a1.7 1.7 0 0 0 1-1.5V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 1 1.5 1.7 1.7 0 0 0 1.8-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0-.3 1.8V9a1.7 1.7 0 0 0 1.5 1H21a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1z"/></symbol>
 <symbol id="i-x" viewBox="0 0 24 24"><path d="M6 6l12 12M18 6L6 18"/></symbol>
 <symbol id="i-bell" viewBox="0 0 24 24"><path d="M6 8a6 6 0 1 1 12 0c0 7 3 8 3 8H3s3-1 3-8"/><path d="M10 20a2 2 0 0 0 4 0"/></symbol>
 <symbol id="i-calc" viewBox="0 0 24 24"><rect x="4" y="2" width="16" height="20" rx="2.5"/><path d="M8 6h8M8 11h.01M12 11h.01M16 11h.01M8 15h.01M12 15h.01M16 15v3M8 18.5h.01M12 18.5h.01"/></symbol>
 <symbol id="i-map" viewBox="0 0 24 24"><path d="M9 3L3 5.5V21l6-2.5 6 2.5 6-2.5V3l-6 2.5z"/><path d="M9 3v15.5M15 5.5V21"/></symbol>
 <symbol id="i-pin" viewBox="0 0 24 24"><path d="M20 10c0 6-8 12-8 12S4 16 4 10a8 8 0 0 1 16 0z"/><circle cx="12" cy="10" r="3"/></symbol>
 <symbol id="i-gps" viewBox="0 0 24 24"><circle cx="12" cy="12" r="7"/><circle cx="12" cy="12" r="2.5"/><path d="M12 1v4M12 19v4M1 12h4M19 12h4"/></symbol>
 <symbol id="i-search" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="M21 21l-4.3-4.3"/></symbol>
 <symbol id="i-route" viewBox="0 0 24 24"><circle cx="6" cy="19" r="3"/><circle cx="18" cy="5" r="3"/><path d="M9 19h8.5a3.5 3.5 0 0 0 0-7h-11a3.5 3.5 0 0 1 0-7H15"/></symbol>
 <symbol id="i-up" viewBox="0 0 24 24"><path d="M3 17l6-6 4 4 8-8"/><path d="M14 7h7v7"/></symbol>
 <symbol id="i-down" viewBox="0 0 24 24"><path d="M3 7l6 6 4-4 8 8"/><path d="M14 17h7v-7"/></symbol>
 <symbol id="i-gauge" viewBox="0 0 24 24"><path d="M12 14l4-4"/><path d="M3.3 19a10 10 0 1 1 17.4 0"/></symbol>
 <symbol id="i-cal" viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="18" rx="2.5"/><path d="M16 2v4M8 2v4M3 10h18"/></symbol>
 <symbol id="i-tag" viewBox="0 0 24 24"><path d="M20.6 13.4l-7.2 7.2a2 2 0 0 1-2.8 0L2 12V2h10l8.6 8.6a2 2 0 0 1 0 2.8z"/><circle cx="7" cy="7" r="1.5"/></symbol>
 <symbol id="i-pie" viewBox="0 0 24 24"><path d="M21.2 15.9A10 10 0 1 1 8 2.8"/><path d="M22 12A10 10 0 0 0 12 2v10z"/></symbol>
 <symbol id="i-user" viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></symbol>
 <symbol id="i-store" viewBox="0 0 24 24"><path d="M3 9l1.5-5h15L21 9"/><path d="M3 9a3 3 0 0 0 6 0 3 3 0 0 0 6 0 3 3 0 0 0 6 0"/><path d="M5 12v9h14v-9"/></symbol>
 <symbol id="i-cloud" viewBox="0 0 24 24"><path d="M17.5 19a4.5 4.5 0 1 0-1.4-8.8A6 6 0 1 0 6 17"/><path d="M12 13v8M9 18l3 3 3-3"/></symbol>
 <symbol id="i-swap" viewBox="0 0 24 24"><path d="M17 2l4 4-4 4"/><path d="M3 12v-2a4 4 0 0 1 4-4h14"/><path d="M7 22l-4-4 4-4"/><path d="M21 12v2a4 4 0 0 1-4 4H3"/></symbol>
 <symbol id="i-arrow" viewBox="0 0 24 24"><path d="M5 12h14M13 6l6 6-6 6"/></symbol>
 <symbol id="i-chev" viewBox="0 0 24 24"><path d="M9 18l6-6-6-6"/></symbol>
 <symbol id="i-copy" viewBox="0 0 24 24"><rect x="9" y="9" width="12" height="12" rx="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/></symbol>
 <symbol id="i-plus" viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></symbol>
 <symbol id="i-city" viewBox="0 0 24 24"><path d="M3 21h18M5 21V7l6-4v18M19 21V11l-8-4"/><path d="M8 9h.01M8 12h.01M8 15h.01M8 18h.01M15 14h.01M15 17h.01"/></symbol>
 <symbol id="i-sun" viewBox="0 0 24 24"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></symbol>
 <symbol id="i-cash" viewBox="0 0 24 24"><rect x="2" y="6" width="20" height="12" rx="2"/><circle cx="12" cy="12" r="2.5"/><path d="M6 12h.01M18 12h.01"/></symbol>
<symbol id="i-chat" viewBox="0 0 24 24"><path d="M21 11.5a8.4 8.4 0 0 1-12.3 7.4L3 21l2-5.4A8.4 8.4 0 1 1 21 11.5z"/><path d="M8.5 11.5h.01M12 11.5h.01M15.5 11.5h.01"/></symbol>
 <symbol id="i-call" viewBox="0 0 24 24"><path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1 1 .4 1.9.7 2.8a2 2 0 0 1-.5 2.1L8 9.9a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.8.7a2 2 0 0 1 1.7 2z"/></symbol>
 <symbol id="i-check" viewBox="0 0 24 24"><path d="M20 6L9 17l-5-5"/></symbol>
 <symbol id="i-inbox" viewBox="0 0 24 24"><path d="M22 12h-6l-2 3h-4l-2-3H2"/><path d="M5.5 5.1L2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.5-6.9A2 2 0 0 0 16.8 4H7.2a2 2 0 0 0-1.7 1.1z"/></symbol>
 <symbol id="i-left" viewBox="0 0 24 24"><path d="M15 18l-6-6 6-6"/></symbol>
 <symbol id="i-right" viewBox="0 0 24 24"><path d="M9 18l6-6-6-6"/></symbol>
 <symbol id="i-receipt" viewBox="0 0 24 24"><path d="M4 2v20l3-2 3 2 2-2 2 2 3-2 3 2V2l-3 2-3-2-2 2-2-2-3 2z"/><path d="M8 9h8M8 13h8M8 17h5"/></symbol>
 <symbol id="i-clock" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/></symbol>
 <symbol id="i-users" viewBox="0 0 24 24"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.9M16 3.1a4 4 0 0 1 0 7.8"/></symbol>
 <symbol id="i-oil" viewBox="0 0 24 24"><path d="M12 2.7S6 9.3 6 14a6 6 0 0 0 12 0c0-4.7-6-11.3-6-11.3z"/></symbol>
</svg>

<nav class="bn" id="nav">
 <div class="sbrand"><span class="logo"><svg class="svg"><use href="#i-van"/></svg></span><span><b>Van Manager</b><small>Owner app</small></span></div>
 <button data-v="home" aria-current="page"><svg class="svg"><use href="#i-home"/></svg>Home</button>
 <button data-v="bookings"><svg class="svg"><use href="#i-cal"/></svg>Bookings<span class="nbadge" id="navBadge" hidden></span></button>
 <button data-v="fare"><svg class="svg"><use href="#i-calc"/></svg>Fare</button>
 <button data-v="records"><svg class="svg"><use href="#i-list"/></svg>Records</button>
 <button data-v="reports"><svg class="svg"><use href="#i-chart"/></svg>Reports</button>
 <button data-v="settings"><svg class="svg"><use href="#i-gear"/></svg>Settings</button>
 <a class="sside" href="./" target="_blank" rel="noopener"><svg class="svg"><use href="#i-store"/></svg>Customer page</a>
</nav>

<div class="wrap">
 <header class="hd">
  <div class="logo"><svg class="svg"><use href="#i-van"/></svg></div>
  <div class="hdt"><small class="greet"><span id="greet">Welcome</span>, <?= h(user()['name']) ?><span class="wave"> 👋</span></small><h1 id="vanName">My Van</h1><small id="vanPlate">Hire business tracker</small></div>
  <div class="odo"><svg class="svg"><use href="#i-gauge"/></svg><span>Odometer<b id="odoNow">– km</b></span></div>
 </header>
 <div class="chips" id="chips">
  <button class="chip" data-p="today">Today</button>
  <button class="chip" data-p="week">Last 7 days</button>
  <select id="month" aria-label="Month"></select>
  <button class="chip" data-p="all">All time</button>
 </div>

 <!-- HOME -->
 <main id="v-home">
  <div class="grid">
   <div>
    <section class="hero">
     <div class="hrow"><small id="hLbl">Net profit · this month</small><button class="hadd" type="button" data-k="Normal" aria-label="Add hire"><svg class="svg"><use href="#i-plus"/></svg><span>Add hire</span></button></div>
     <div class="amt" id="hProfit">Rs 0</div>
     <span class="pill" id="hPill"><i></i><span>No records yet</span></span>
     <div class="trio">
      <div><small><svg class="svg"><use href="#i-up"/></svg>Income</small><b id="hInc">Rs 0</b></div>
      <div><small><svg class="svg"><use href="#i-down"/></svg>Expenses</small><b id="hExp">Rs 0</b></div>
      <div><small><svg class="svg"><use href="#i-route"/></svg>Hire km</small><b id="hKm">0</b></div>
     </div>
     <div class="tgt" id="hTgt" hidden></div>
    </section>
    <div class="qa" id="qa">
     <button data-k="Normal" style="--c:var(--brand)"><span class="ic"><svg class="svg"><use href="#i-van"/></svg></span>Hire</button>
     <button data-k="PickMe" style="--c:var(--pm)"><span class="ic"><svg class="svg"><use href="#i-phone"/></svg></span>PickMe</button>
     <button data-k="Family" style="--c:var(--fam)"><span class="ic"><svg class="svg"><use href="#i-home"/></svg></span>Family</button>
     <button data-k="fuel" style="--c:var(--exp)"><span class="ic"><svg class="svg"><use href="#i-fuel"/></svg></span>Fuel</button>
     <button data-k="exp" style="--c:#7a5af8"><span class="ic"><svg class="svg"><use href="#i-wrench"/></svg></span>Expense</button>
    </div>
    <section class="card">
     <div class="ch"><h2><svg class="svg hic"><use href="#i-chart"/></svg>Income, fuel & expenses</h2><span class="legend" style="margin:0;justify-content:flex-end"><span><i style="background:var(--inc)"></i>Income</span><span><i style="background:var(--exp)"></i>Fuel</span><span><i style="background:#7a5af8"></i>Other expenses</span></span></div>
     <div class="fig" id="fig"><svg id="chart"></svg><div class="ctip" id="ctip" hidden></div></div>
    </section>
   </div>
   <div>
    <section class="card upc" id="upCard">
     <div class="ch"><h2><svg class="svg hic"><use href="#i-cal"/></svg>Coming up</h2><button class="link" data-go="bookings">Calendar</button></div>
     <div id="upReq"></div>
     <div id="upList"></div>
     <button class="btn ghost addbk" type="button" data-addbk><svg class="svg"><use href="#i-plus"/></svg> Add booking</button>
    </section>
    <section class="card">
     <div class="ch"><h2><svg class="svg hic"><use href="#i-gauge"/></svg>How the van is doing</h2></div>
     <div class="ins">
      <div style="--c:var(--inc)"><span class="iic"><svg class="svg"><use href="#i-cash"/></svg></span><small>Earned per km</small><b id="iPk">–</b></div>
      <div style="--c:var(--brand)"><span class="iic"><svg class="svg"><use href="#i-up"/></svg></span><small>Profit per km</small><b id="iNpk">–</b></div>
      <div style="--c:var(--exp)"><span class="iic"><svg class="svg"><use href="#i-down"/></svg></span><small>Cost per km</small><b id="iCpk">–</b></div>
      <div style="--c:var(--pm)"><span class="iic"><svg class="svg"><use href="#i-fuel"/></svg></span><small>Mileage</small><b id="iMil">–</b></div>
      <div style="--c:#7a5af8"><span class="iic"><svg class="svg"><use href="#i-tag"/></svg></span><small>Average per hire</small><b id="iAvg">–</b></div>
      <div style="--c:var(--fam)"><span class="iic"><svg class="svg"><use href="#i-cal"/></svg></span><small>Days worked</small><b id="iDays">0</b></div>
     </div>
     <div id="alerts"></div>
    </section>
    <section class="card">
     <div class="ch"><h2><svg class="svg hic"><use href="#i-pie"/></svg>Where income came from</h2></div>
     <div id="incSplit"></div>
    </section>
    <section class="card">
     <div class="ch"><h2><svg class="svg hic"><use href="#i-wrench"/></svg>Where money went</h2></div>
     <div class="bars" id="catBars"></div>
    </section>
   </div>
  </div>
  <section class="card" style="margin-top:16px">
   <div class="ch"><h2><svg class="svg hic"><use href="#i-list"/></svg>Recent</h2><button class="link" data-go="records">See all</button></div>
   <div id="recent"></div>
  </section>
 </main>

 <!-- BOOKINGS: customer requests, calendar, upcoming hires -->
 <main id="v-bookings" hidden>
  <section class="card reqcard" id="reqBox" hidden>
   <div class="ch"><h2><svg class="svg hic"><use href="#i-inbox"/></svg>New requests from the website</h2></div>
   <p class="sub">Customers sent these from your customer page. Call or WhatsApp them, then tap <b>Accept</b> or <b>Decline</b>.</p>
   <div id="reqList"></div>
  </section>
  <section class="card" id="lateBox" hidden>
   <div class="ch"><h2><svg class="svg hic" style="--brand:var(--exp)"><use href="#i-bell"/></svg>Finished? Tap "Trip done"</h2></div>
   <p class="sub">These bookings are in the past. Mark them done (so they count in your profit) or delete them.</p>
   <div id="lateList"></div>
  </section>
  <div class="grid">
   <section class="card">
    <div class="calhd"><button class="x" type="button" id="calPrev" aria-label="Previous month"><svg class="svg"><use href="#i-left"/></svg></button><h2 id="calTitle">Month</h2><button class="x" type="button" id="calNext" aria-label="Next month"><svg class="svg"><use href="#i-right"/></svg></button></div>
    <div class="cal" id="cal"></div>
    <div class="legend callg"><span><i style="background:var(--brand)"></i>Booking</span><span><i style="background:var(--inc)"></i>Trip done</span><span><i style="background:var(--pm)"></i>Request</span></div>
   </section>
   <section class="card">
    <div class="ch"><h2 id="dayTitle"><svg class="svg hic"><use href="#i-cal"/></svg>Upcoming</h2><button class="link" id="dayAll" hidden>Show all</button></div>
    <div id="dayList"></div>
    <button class="btn addbk" type="button" data-addbk><svg class="svg"><use href="#i-plus"/></svg> <span id="addBkLbl">Add booking</span></button>
   </section>
  </div>
 </main>

 <!-- FARE CALCULATOR: the same calculator as the customer page (assets/fare.js) + your cost, profit, bargain limit -->
 <main id="v-fare" hidden>
  <div class="grid sitegrid">
   <section class="card calc">
    <div class="ch"><h2><svg class="svg hic"><use href="#i-calc"/></svg>Customer quote · கட்டணம்</h2></div>
    <div class="seg" id="fType" role="group" aria-label="Trip type">
     <button type="button" data-t="city" aria-pressed="true"><svg class="svg"><use href="#i-city"/></svg><span>Town ride</span></button><button type="button" data-t="day" aria-pressed="false"><svg class="svg"><use href="#i-sun"/></svg><span>Full day</span></button><button type="button" data-t="long" aria-pressed="false"><svg class="svg"><use href="#i-route"/></svg><span>Long trip</span></button>
    </div>
    <form id="fareF" class="fg" autocomplete="off" onsubmit="return false"></form>
   </section>
   <div class="side">
    <section class="card fare-out">
     <div class="fo-hd"><small>Your fare (estimate) · customer-kku sollum vilai</small><span class="live"><i></i>Live</span></div>
     <div class="fare-amt" id="fTotal" aria-live="polite">Rs 0</div>
     <div id="fLines"></div>
     <div class="btns"><button class="btn ghost" type="button" id="fCopy"><svg class="svg"><use href="#i-copy"/></svg> Copy for WhatsApp</button><button class="btn" type="button" id="fBook"><svg class="svg"><use href="#i-plus"/></svg> Book this hire</button></div>
    </section>
    <section class="card mine">
     <div class="ch"><h2><svg class="svg hic"><use href="#i-user"/></svg>Ungalukku mattum</h2><span class="lock">Customer-kku theriyaathu</span></div>
     <div id="fMine"></div>
     <div id="fNote"></div>
    </section>
   </div>
  </div>
 </main>

 <!-- RECORDS -->
 <main id="v-records" hidden>
  <section class="card">
   <div class="tools"><label class="srch"><svg class="svg"><use href="#i-search"/></svg><input id="q" placeholder="Search place, customer, note" aria-label="Search"></label></div>
   <div class="chips" id="fchips" style="padding-bottom:0">
    <button class="chip" data-f="" aria-pressed="true">All</button><button class="chip" data-f="Normal">Hire</button><button class="chip" data-f="PickMe">PickMe</button><button class="chip" data-f="Family">Family</button><button class="chip" data-f="fuel">Fuel</button><button class="chip" data-f="exp">Other expenses</button><button class="chip" data-f="pending">Payment pending</button>
   </div>
   <div id="list"></div>
  </section>
 </main>

 <!-- REPORTS -->
 <main id="v-reports" hidden>
  <section class="card">
   <p class="printhead">Report printed <?= h(date('d M Y, h:i A')) ?> · <?= h(user()['name']) ?></p>
  <div class="ch"><h2><svg class="svg hic"><use href="#i-chart"/></svg>Month by month</h2><span style="display:flex;gap:16px"><a class="link" href="api.php?action=export_csv">Download Excel (CSV)</a><button class="link" id="printBtn">Print report</button></span></div>
   <p class="scroll-hint">Table-a pakkavaattula thallunga →</p>
   <div class="scroll" id="monthly"></div>
  </section>
  <section class="card">
   <div class="ch"><h2><svg class="svg hic"><use href="#i-cal"/></svg><span id="dailyTitle">Day by day</span></h2></div>
   <p class="scroll-hint">Table-a pakkavaattula thallunga →</p>
   <div class="scroll" id="daily"></div>
  </section>
  <section class="card">
   <div class="ch"><h2><svg class="svg hic"><use href="#i-users"/></svg>Customers</h2><span class="sub" style="margin:0">All time · most money first</span></div>
   <p class="scroll-hint">Table-a pakkavaattula thallunga →</p>
   <div class="scroll" id="custTable"></div>
  </section>
 </main>

 <!-- (customers card is inside reports) -->
 <!-- SETTINGS -->
 <main id="v-settings" hidden>
  <section class="card">
   <div class="ch"><h2><svg class="svg hic"><use href="#i-van"/></svg>Van & business</h2></div>
   <form id="setForm" class="fg">
    <label>Van name<input name="name" placeholder="My Van"></label>
    <label>Number plate<input name="plate" placeholder="EP PH-1234"></label>
    <label>Monthly profit target (Rs)<input type="number" name="target" min="0" step="500" inputmode="numeric" placeholder="e.g. 80000"></label>
    <label>Service every (km)<input type="number" name="svcEvery" min="0" step="500" inputmode="numeric"></label>
    <label>Last service at (km)<input type="number" name="lastSvc" min="0" step="1" inputmode="numeric"></label>
    <label>"Good profit" margin from (%)<input type="number" name="good" min="0" max="100" step="1" inputmode="numeric"></label>
    <label>Fuel price per litre (Rs)<input type="number" name="fuelPrice" min="0" step="0.01" inputmode="decimal" placeholder="e.g. 299"></label>
    <p class="full setsub"><svg class="svg"><use href="#i-bell"/></svg> Reminders — Home-la 30 naalukku munnaadi / 500 km-ku munnaadi varum</p>
    <label>Revenue licence renew date<input type="date" name="renew"></label>
    <label>Insurance renew date<input type="date" name="insRenew"></label>
    <label>Emission test date<input type="date" name="emiRenew"></label>
    <label>Oil change every (km)<input type="number" name="oilEvery" min="0" step="500" inputmode="numeric" placeholder="5000"></label>
    <label>Last oil change at (km)<input type="number" name="lastOil" min="0" step="1" inputmode="numeric"></label>
    <div class="btns full" style="margin-top:4px"><button class="btn" type="submit">Save settings</button></div>
    <div class="btns full" style="margin-top:0"><button class="btn ghost" type="button" id="svcNow" style="flex:1">Serviced today</button><button class="btn ghost" type="button" id="oilNow" style="flex:1">Oil changed today</button></div>
   </form>
  </section>
  <section class="card">
   <div class="ch"><h2><svg class="svg hic"><use href="#i-store"/></svg>Customer page</h2><a class="link" href="./" target="_blank" rel="noopener">Open customer page ↗</a></div>
   <p style="margin:0 0 12px;color:var(--mut);font-size:14px">Customers see these details and the fare calculator (customer price only — never your cost, profit or bargain limit). Photos: put .jpg files in the <b>photos</b> folder.</p>
   <form id="bizForm" class="fg">
    <label class="full">Business name<input name="bizName" maxlength="80" placeholder="Toyota TownAce A/C Van Hire"></label>
    <label>Area<input name="area" maxlength="80" placeholder="Trincomalee"></label>
    <label>Phone / WhatsApp<input name="phone" maxlength="80" inputmode="tel" placeholder="0754414849"></label>
    <label>Van model<input name="vanModel" maxlength="80" placeholder="Toyota TownAce"></label>
    <label>Seats<input name="seats" maxlength="80" inputmode="numeric" placeholder="7"></label>
    <label class="full">Features (comma separated)<input name="features" maxlength="300" placeholder="A/C, With driver, Comfortable seating"></label>
    <label class="full">Customer reviews — real customers only, one per line<textarea name="reviews" maxlength="1000" rows="4" placeholder="Kumar, Trincomalee – Very safe driving and on time.&#10;Fathima – Clean van, fair price."></textarea></label>
    <div class="btns full" style="margin-top:4px"><button class="btn" type="submit">Save customer page</button></div>
   </form>
  </section>
  <section class="card">
   <div class="ch"><h2><svg class="svg hic"><use href="#i-cloud"/></svg>Backup</h2></div>
   <p style="margin:0 0 12px;color:var(--mut);font-size:14px">All records are stored in your MySQL database. Download a backup file now and then and keep it on a pen drive or Google Drive.</p>
   <a class="btn ghost" href="api.php?action=export_json" style="width:100%">Download backup file</a>
   <div class="file"><input type="file" id="bkFile" accept=".json,application/json" aria-label="Backup file"><button class="btn del" id="bkRestore">Restore</button></div>
   <p style="margin:8px 0 0;color:var(--mut);font-size:13px">Restore adds the records from a backup file. It also works with the backup copied from the earlier online version.</p>
  </section>
  <section class="card">
   <div class="ch"><h2><svg class="svg hic"><use href="#i-user"/></svg>Account</h2></div>
   <div class="acct"><span>Signed in as <b><?= h(user()['name']) ?></b> (<?= h(user()['username']) ?>)</span>
    <form method="post" action="logout.php" style="margin:0"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><button class="btn ghost" type="submit">Sign out</button></form></div>
   <form id="pwForm" class="fg" style="margin-top:14px">
    <label>Current password<input type="password" name="current" required autocomplete="current-password"></label>
    <label>New password<input type="password" name="new" required minlength="6" autocomplete="new-password"></label>
    <div class="btns full" style="margin-top:0"><button class="btn" type="submit">Change password</button></div>
   </form>
  </section>
 </main>
 <div class="foot" id="storeNote">Loading…</div>
</div>

<div class="ov" id="ov"><div class="sheet" role="dialog" aria-modal="true" aria-labelledby="shTitle">
 <div class="sh"><span class="ic" id="shIc"></span><h3 id="shTitle">Add</h3><button class="x" id="shX" aria-label="Close"><svg class="svg"><use href="#i-x"/></svg></button></div>
 <div class="seg" id="shSeg"><button data-k="Normal">Hire</button><button data-k="PickMe">PickMe</button><button data-k="Family">Family</button></div>
 <form id="f" class="fg" autocomplete="off"></form>
 <datalist id="custList"></datalist>
</div></div>
<div class="toast" id="toast"></div>

<script src="assets/fare.js?v=<?= h($v) ?>"></script>
<script src="appjs.php?v=<?= h($v) ?>"></script>
</body>
</html>
