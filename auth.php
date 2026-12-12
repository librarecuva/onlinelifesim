<?php
require __DIR__ . '/includes/boot.php';
require __DIR__ . '/includes/layout.php';

function login(int $id, string $name): void { session_regenerate_id(true); $_SESSION['uid'] = $id; $_SESSION['username'] = $name; header('Location: game.php'); exit; }

function google_verify(string $token): ?array {
    $url = 'https://oauth2.googleapis.com/tokeninfo?id_token=' . urlencode($token);
    if (function_exists('curl_init')) {
        $c = curl_init($url); curl_setopt_array($c, [CURLOPT_RETURNTRANSFER=>true, CURLOPT_TIMEOUT=>10]); $res = curl_exec($c);
    } else $res = @file_get_contents($url);
    $d = json_decode((string)$res, true);
    if (!$d || ($d['aud'] ?? '') !== GOOGLE_CLIENT_ID || ($d['email_verified'] ?? '') !== 'true'
        || !in_array($d['iss'] ?? '', ['accounts.google.com','https://accounts.google.com']) || ($d['exp'] ?? 0) < time()) return null;
    return $d;
}

if (isset($_GET['logout'])) {
    if (hash_equals($_SESSION['csrf'], $_GET['logout'])) { session_destroy(); header('Location: index.php'); exit; }
}
$error = ''; $mode = ($_POST['mode'] ?? $_GET['mode'] ?? 'register') === 'login' ? 'login' : 'register';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!hash_equals($_SESSION['csrf'], (string)($_POST['csrf'] ?? ''))) throw new DomainException('Your session expired. Please try again.');
        if (!empty($_POST['credential'])) {
            if (GOOGLE_CLIENT_ID === '' || !($g = google_verify((string)$_POST['credential']))) throw new DomainException('Google sign-in failed.');
            $u = q('SELECT * FROM users WHERE google_id=?', [$g['sub']])->fetch();
            if ($u) login($u['id'], $u['username']);
            // Do not link an existing password account automatically.
            if (q('SELECT 1 FROM users WHERE email=?', [$g['email']])->fetch()) throw new DomainException('This email is already registered. Sign in with your password.');
            $base = substr(preg_replace('/\W/', '', strstr($g['email'], '@', true)), 0, 20) ?: 'player';
            $name = $base; while (q('SELECT 1 FROM users WHERE username=?', [$name])->fetch()) $name = $base . random_int(10, 9999);
            q('INSERT INTO users (username,email,google_id) VALUES (?,?,?)', [$name, $g['email'], $g['sub']]);
            login((int)db()->lastInsertId(), $name);
        }
        $user = trim((string)($_POST['username'] ?? '')); $email = trim((string)($_POST['email'] ?? '')); $pass = (string)($_POST['password'] ?? '');
        if ($mode === 'register') {
            if (!preg_match('/^\w{3,30}$/', $user)) throw new DomainException('Username must be 3 to 30 letters, numbers, or underscores.');
            if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 120) throw new DomainException('Enter a valid email address.');
            if (strlen($pass) < 8) throw new DomainException('Password must be at least 8 characters.');
            if (q('SELECT 1 FROM users WHERE username=? OR email=?', [$user, $email])->fetch()) throw new DomainException('That username or email is already in use.');
            q('INSERT INTO users (username,email,password_hash) VALUES (?,?,?)', [$user, $email, password_hash($pass, PASSWORD_DEFAULT)]);
            login((int)db()->lastInsertId(), $user);
        }
        $u = q('SELECT * FROM users WHERE username=? AND email=?', [$user, $email])->fetch();
        if (!$u || !$u['password_hash'] || !password_verify($pass, $u['password_hash'])) { sleep(1); throw new DomainException('Incorrect username, email, or password.'); }
        login($u['id'], $u['username']);
    } catch (DomainException $ex) { $error = $ex->getMessage(); }
    catch (Throwable $ex) { error_log($ex); $error = 'The database is not ready. Import database.sql and check config.php.'; }
}
head($mode === 'login' ? 'Sign in' : 'Create an account'); ?>
<main class="auth card">
  <?php theme_toggle(); ?>
  <a class="brand" href="index.php">OnlineLifeSim</a>
  <h2><?= $mode === 'login' ? 'Sign in' : 'Create an account' ?></h2>
  <?php if ($error): ?><p class="error"><?= e($error) ?></p><?php endif ?>
  <form method="post" class="form">
    <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>"><input type="hidden" name="mode" value="<?= $mode ?>">
    <label>Username<input name="username" required maxlength="30" value="<?= e($_POST['username'] ?? '') ?>"></label>
    <label>Email<input type="email" name="email" required maxlength="120" value="<?= e($_POST['email'] ?? '') ?>"></label>
    <label>Password<input type="password" name="password" required <?= $mode === 'register' ? 'minlength="8"' : '' ?>></label>
    <button class="btn big"><?= $mode === 'login' ? 'Sign in' : 'Create account' ?></button>
  </form>
  <p><?= $mode === 'login' ? 'New here? <a href="auth.php?mode=register">Create an account</a>' : 'Already have an account? <a href="auth.php?mode=login">Sign in</a>' ?></p>
  <hr>
  <?php if (GOOGLE_CLIENT_ID): ?>
    <div id="gbtn"></div>
    <form method="post" id="gform"><input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>"><input type="hidden" name="credential" id="cred"></form>
    <script src="https://accounts.google.com/gsi/client" async onload="
      google.accounts.id.initialize({client_id: <?= e(json_encode(GOOGLE_CLIENT_ID)) ?>, callback: r => { document.getElementById('cred').value = r.credential; document.getElementById('gform').submit(); }});
      google.accounts.id.renderButton(document.getElementById('gbtn'), {theme:'outline', size:'large', text:'signin_with', width:300});"></script>
  <?php else: ?>
    <button class="btn ghost big" disabled>Sign in with Google</button>
    <small>Set GOOGLE_CLIENT_ID in config.php to enable Google sign-in.</small>
  <?php endif ?>
</main></body></html>
