<?php
require __DIR__ . '/config.php';
const VM_VERSION = '4.2';   // shown on the sign-in page; also part of the CSS/JS links (new files load after upload)

/* ---------- session ----------
   Shared hosts (InfinityFree) clear the common session folder every ~24 minutes,
   which would sign you out of the phone app all the time. So sessions are kept
   in our own protected folder (sessions/) and stay signed in for 30 days. */
const SESSION_DAYS = 30;
$sessDir = __DIR__ . '/sessions';
if ((is_dir($sessDir) || @mkdir($sessDir, 0700)) && is_writable($sessDir)) {
    session_save_path($sessDir);
    ini_set('session.gc_probability', '1');
    ini_set('session.gc_divisor', '100');
}
ini_set('session.gc_maxlifetime', (string) (SESSION_DAYS * 86400));
ini_set('session.use_strict_mode', '1');

$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || strtolower($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
session_set_cookie_params(['lifetime' => SESSION_DAYS * 86400, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax', 'secure' => $https]);
session_name('vanmgr');
session_start();

/** True while config.php still has the sample InfinityFree values. */
function config_missing(): bool {
    return IS_LIVE && (str_contains(DB_HOST, 'XXX') || str_contains(DB_NAME, 'XXX') || DB_PASS === 'YOUR_PASSWORD_HERE');
}

/** Shared PDO connection to the app database. */
function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        if (config_missing()) { throw new RuntimeException('config.php still has the sample MySQL values'); }
        $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::ATTR_TIMEOUT            => 8,
        ]);
        // InfinityFree's MySQL runs on a foreign clock — store times in Sri Lanka time.
        $pdo->exec("SET time_zone = '" . APP_TZ_OFFSET . "'");
    }
    return $pdo;
}

/** 'ok' = ready, 'empty' = database/tables/user not created yet, 'down' = cannot reach MySQL. */
function db_state(): string {
    static $state = null;
    if ($state !== null) { return $state; }
    if (config_missing()) { return $state = 'down'; }
    try {
        return $state = (int) db()->query('SELECT COUNT(*) FROM users')->fetchColumn() > 0 ? 'ok' : 'empty';
    } catch (PDOException $e) {
        $code = (int) ($e->errorInfo[1] ?? 0);
        if (!$code && preg_match('/\b(1049|1146)\b/', $e->getMessage(), $m)) { $code = (int) $m[1]; }
        // 1146 = table not created yet. 1049 = database missing: fine locally (setup creates it),
        // but online the database must already exist, so there it means a wrong DB_NAME.
        if ($code === 1146 || ($code === 1049 && !IS_LIVE)) { return $state = 'empty'; }
        error_log('Van Manager DB error: ' . $e->getMessage());
        return $state = 'down';
    } catch (Throwable $e) {
        error_log('Van Manager DB error: ' . $e->getMessage());
        return $state = 'down';
    }
}

/** True once the installer has created the tables and the first user. */
function installed(): bool {
    return db_state() === 'ok';
}

/** Friendly page when MySQL cannot be reached — never show the setup form then. */
function db_down_page(): void {
    http_response_code(503);
    header('Cache-Control: no-store');
    if (config_missing()) {
        $title = 'Almost there — fill in config.php';
        $tip = 'Open <b>config.php</b> in the InfinityFree File Manager and replace the 4 sample MySQL values '
             . '(hostname, database name, username, password) with the ones from your control panel → <b>MySQL Databases</b>. Then reload this page.';
    } else {
        $title = 'Database not reachable';
        $tip = IS_LIVE
            ? 'The database server is not answering right now. Please wait a minute and reload. If it keeps happening, check the 4 MySQL values in config.php (hostname, database name, username, password).'
            : 'MySQL is not running. Open the XAMPP Control Panel, press <b>Start</b> next to MySQL, then reload this page. Your records are safe.';
    }
    echo '<!DOCTYPE html><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>' . $title . '</title>'
       . '<body style="font:16px/1.5 system-ui,sans-serif;max-width:440px;margin:12vh auto;padding:20px;color:#141824">'
       . '<h1 style="font-size:22px">' . $title . '</h1><p>' . $tip . '</p>'
       . '<p><a href="" style="color:#2f54eb;font-weight:600">Reload</a></p></body>';
    exit;
}

function csrf(): string {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_ok(?string $token): bool {
    return is_string($token) && hash_equals(csrf(), $token);
}

function user(): ?array {
    return $_SESSION['user'] ?? null;
}

function require_login(): void {
    if (!user()) {
        if (db_state() === 'down') { db_down_page(); }
        header('Location: ' . (installed() ? 'login.php' : 'install.php'));
        exit;
    }
}

function h($s): string {
    return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
}
