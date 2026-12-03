<?php
require __DIR__ . '/db.php';
require __DIR__ . '/auth_layout.php';

if (db_state() === 'down') { db_down_page(); }
if (!installed()) { header('Location: install.php'); exit; }
header('Cache-Control: no-store');
if (user())       { header('Location: app.php');   exit; }

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fails = $_SESSION['login_fails'] ?? 0;
    // Slow down repeated guesses with a short lock (no sleep(): on shared hosting
    // a sleeping request holds one of the few allowed PHP processes).
    $wait = ($_SESSION['login_lock'] ?? 0) - time();

    if ($wait > 0) {
        $error = 'Too many wrong tries. Please wait ' . $wait . ' seconds and try again.';
    } elseif (!csrf_ok($_POST['csrf'] ?? null)) {
        $error = 'Page expired. Please try again.';
    } else {
        $st = db()->prepare('SELECT id, name, username, password_hash FROM users WHERE username = ?');
        $st->execute([trim($_POST['username'] ?? '')]);
        $u = $st->fetch();
        if ($u && password_verify($_POST['password'] ?? '', $u['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['user'] = ['id' => (int) $u['id'], 'name' => $u['name'], 'username' => $u['username']];
            $_SESSION['login_fails'] = 0;
            unset($_SESSION['login_lock']);
            unset($_SESSION['csrf']);
            header('Location: app.php');
            exit;
        }
        $_SESSION['login_fails'] = ++$fails;
        if ($fails >= 5) { $_SESSION['login_lock'] = time() + min(300, 30 * ($fails - 4)); }
        $error = 'Wrong username or password.';
    }
}

auth_top('Sign in'); ?>
  <h1>Welcome back</h1>
  <p class="sub">Sign in to manage your van.</p>
  <?php if ($error): ?><div class="err"><?= h($error) ?></div><?php endif; ?>
  <form method="post">
    <input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
    <label>Username<input name="username" required autofocus autocomplete="username" value="<?= h($_POST['username'] ?? '') ?>"></label>
    <label>Password<input type="password" name="password" required autocomplete="current-password"></label>
    <button type="submit">Sign in</button>
  </form>
<?php auth_bottom();
