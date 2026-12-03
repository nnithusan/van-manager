<?php
require __DIR__ . '/db.php';
require __DIR__ . '/auth_layout.php';

header('Cache-Control: no-store');
$error = '';
$done  = false;

// Can't reach MySQL? Explain that instead of offering a fresh setup.
// (Locally a missing database is 'empty', so first-time setup still works.)
if (db_state() === 'down') { db_down_page(); }

if (installed()) {
    auth_top('Setup');
    echo '<h1>Already set up</h1><p class="sub">Van Manager is installed and ready.</p><a href="login.php">Go to sign in →</a>';
    auth_bottom();
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name     = trim($_POST['name'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm'] ?? '';

    if (!csrf_ok($_POST['csrf'] ?? null)) {
        $error = 'Page expired. Please try again.';
    } elseif (IS_LIVE && !hash_equals(DB_PASS, (string) ($_POST['setup_key'] ?? ''))) {
        // Online the setup page is public until the owner account exists,
        // so only someone who knows the MySQL password (you) may finish it.
        $error = 'Setup key is wrong. Use the MySQL password from config.php.';
    } elseif ($name === '' || $username === '') {
        $error = 'Please enter your name and a username.';
    } elseif (!preg_match('/^[A-Za-z0-9_.]{3,50}$/', $username)) {
        $error = 'Username: 3–50 letters, numbers, dot or underscore.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters.';
    } elseif ($password !== $confirm) {
        $error = 'The two passwords do not match.';
    } else {
        try {
            // 1. Create the database if it does not exist.
            //    Online hosts (InfinityFree) do not allow this — there you create the
            //    database in the control panel first, so this step is skipped.
            if (!IS_LIVE) {
                $root = new PDO('mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';charset=utf8mb4', DB_USER, DB_PASS,
                    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
                $root->exec('CREATE DATABASE IF NOT EXISTS `' . str_replace('`', '', DB_NAME) . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
            }

            // 2. Create the tables
            $sql = file_get_contents(__DIR__ . '/database.sql');
            $sql = preg_replace('/^\s*--.*$/m', '', $sql);
            foreach (array_filter(array_map('trim', explode(';', $sql))) as $stmt) {
                db()->exec($stmt);
            }

            // 3. First user + default settings
            $st = db()->prepare('INSERT INTO users (name, username, password_hash) VALUES (?, ?, ?)');
            $st->execute([$name, $username, password_hash($password, PASSWORD_DEFAULT)]);

            $defaults = ['name' => 'My Van', 'plate' => '', 'pmPct' => '15', 'svcEvery' => '5000', 'lastSvc' => '0',
                         'target' => '0', 'good' => '20', 'renew' => '', 'fuelPrice' => '0'];
            $st = db()->prepare('INSERT IGNORE INTO settings (skey, svalue) VALUES (?, ?)');
            foreach ($defaults as $k => $v) { $st->execute([$k, $v]); }

            $done = true;
        } catch (Throwable $e) {
            error_log('Van Manager install error: ' . $e->getMessage());
            $error = IS_LIVE
                ? 'Could not set up the database. Check the 4 MySQL values in config.php (hostname, database name, username, password) match your InfinityFree control panel → MySQL Databases.'
                : 'Could not set up the database: ' . $e->getMessage()
                  . ' — check that MySQL is started in the XAMPP Control Panel and the login in config.php is right.';
        }
    }
}

auth_top('Setup');
if ($done): ?>
  <h1>All set!</h1>
  <div class="ok">Database <b><?= h(DB_NAME) ?></b> and your account were created.</div>
  <p class="sub">Sign in with the username and password you just chose.</p>
  <a href="login.php">Go to sign in →</a>
<?php else: ?>
  <h1>Set up Van Manager</h1>
  <p class="sub">One-time setup: creates the database and your owner account.</p>
  <?php if ($error): ?><div class="err"><?= h($error) ?></div><?php endif; ?>
  <form method="post" autocomplete="off">
    <input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
    <?php if (IS_LIVE): ?>
    <label>Setup key (your MySQL password from config.php)<input type="password" name="setup_key" required autocomplete="off"></label>
    <?php endif; ?>
    <label>Your name<input name="name" required value="<?= h($_POST['name'] ?? '') ?>" placeholder="Nithusan"></label>
    <label>Username<input name="username" required value="<?= h($_POST['username'] ?? '') ?>" placeholder="admin"></label>
    <label>Password<input type="password" name="password" required minlength="6" autocomplete="new-password"></label>
    <label>Confirm password<input type="password" name="confirm" required minlength="6" autocomplete="new-password"></label>
    <button type="submit">Create database & account</button>
  </form>
<?php endif;
auth_bottom();
