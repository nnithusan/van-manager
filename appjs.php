<?php
/* Owner app script. Served only to a signed-in owner, because it carries
   the running cost and bargain-floor rates that customers must not see. */
require __DIR__ . '/db.php';
require __DIR__ . '/shared.php';
header('Content-Type: application/javascript; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store');
if (!user()) { http_response_code(401); echo "location.href='login.php';"; exit; }
echo 'window.VM_RATE=' . json_encode(RATE) . ";\n";
define('VM_OWNER_JS', true);
include __DIR__ . '/private/owner.php';
