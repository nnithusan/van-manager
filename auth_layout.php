<?php
/* Shared look for the sign-in and setup pages. */
function auth_top(string $title): void { ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= h($title) ?> · <?= h(APP_NAME) ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
<style>
:root{color-scheme:light dark;--bg:light-dark(#f2f4f8,#0e1014);--card:light-dark(#fff,#181b22);--ink:light-dark(#141824,#eef0f5);--mut:light-dark(#687083,#9aa1b2);--line:light-dark(#e5e8ef,#272b35);--soft:light-dark(#f4f6fa,#20242d);--brand:#2f54eb}
*{box-sizing:border-box}
body{margin:0;min-height:100vh;display:grid;place-items:center;background:var(--bg);color:var(--ink);font:15.5px/1.5 "Plus Jakarta Sans",system-ui,sans-serif;padding:20px}
.box{width:min(420px,100%);background:var(--card);border:1px solid var(--line);border-radius:24px;padding:30px 26px;box-shadow:0 20px 50px rgba(20,30,80,.08)}
.logo{width:56px;height:56px;border-radius:16px;background:var(--brand);color:#fff;display:grid;place-items:center;margin-bottom:16px}
.logo svg{width:32px;height:32px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}
h1{margin:0 0 4px;font-size:25px;font-weight:800}
p.sub{margin:0 0 22px;color:var(--mut)}
label{display:block;font-size:13px;font-weight:600;color:var(--mut);margin-bottom:14px}
input{display:block;width:100%;margin-top:5px;font:16px "Plus Jakarta Sans",system-ui,sans-serif;color:var(--ink);background:var(--soft);border:1px solid var(--line);border-radius:12px;padding:12px;min-height:48px}
input:focus,button:focus-visible{outline:3px solid color-mix(in srgb,var(--brand) 45%,transparent);outline-offset:1px}
button{width:100%;border:0;border-radius:14px;min-height:52px;background:var(--brand);color:#fff;font:700 16px "Plus Jakarta Sans",system-ui,sans-serif;cursor:pointer;margin-top:6px}
.err{background:color-mix(in srgb,#e2553f 14%,var(--card));color:light-dark(#b3321f,#ff8a76);border-radius:12px;padding:10px 12px;margin-bottom:16px;font-size:14px}
.ok{background:color-mix(in srgb,#0e9f5a 14%,var(--card));border-radius:12px;padding:10px 12px;margin-bottom:16px;font-size:14px}
a{color:var(--brand);font-weight:600}
.foot{color:var(--mut);font-size:12.5px;text-align:center;margin-top:18px}
</style>
</head>
<body>
<main class="box">
<div class="logo"><svg viewBox="0 0 24 24"><path d="M2 16V7a2 2 0 0 1 2-2h11l5 5v6a1 1 0 0 1-1 1h-1"/><path d="M15 5v5h5"/><circle cx="6.5" cy="17" r="2"/><circle cx="16.5" cy="17" r="2"/><path d="M8.5 17h6"/></svg></div>
<?php }
function auth_bottom(): void { ?>
<div class="foot"><?= h(APP_NAME) ?> v<?= h(VM_VERSION) ?></div>
</main>
</body>
</html>
<?php }
