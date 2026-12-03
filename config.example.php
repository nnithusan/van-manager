<?php
/* Copy this file to config.php and fill in your own values.
   config.php is in .gitignore — never commit real passwords. */
$isLocal = in_array(PHP_OS_FAMILY, ['Windows', 'Darwin'], true);
define('IS_LIVE', !$isLocal);

if ($isLocal) {            // XAMPP
    define('DB_HOST', 'localhost');
    define('DB_PORT', '3306');
    define('DB_NAME', 'van_manager');
    define('DB_USER', 'root');
    define('DB_PASS', '');
} else {                   // InfinityFree / live server
    define('DB_HOST', 'sqlXXX.infinityfree.com');
    define('DB_PORT', '3306');
    define('DB_NAME', 'if0_XXXXXXXX_vanmanager');
    define('DB_USER', 'if0_XXXXXXXX');
    define('DB_PASS', 'YOUR_PASSWORD_HERE');
}
define('APP_TZ_OFFSET', '+05:30');   // Sri Lanka time
