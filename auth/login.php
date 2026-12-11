<?php
require_once __DIR__ . '/../includes/functions.php';
if (current_user()) {
    redirect('pages/dashboard.php');
}
$error = '';
$identity = '';
if (is_post()) {
    csrf_check();
    $identity = input('identity');
    $password = (string) ($_POST['password'] ?? '');

    // simple brute-force throttle: 5 failures -> 60 second lock per session
    $lockUntil = $_SESSION['login_lock'] ?? 0;
    if ($lockUntil > time()) {
        $error = 'Too many failed attempts. Try again in ' . ($lockUntil - time()) . ' seconds.';
    } elseif ($identity === '' || $password === '') {
        $error = 'Enter your username (or email) and password.';
    } else {
        $st = q('SELECT user_id, password_hash FROM users WHERE username = ? OR email = ? LIMIT 1',
                [$identity, $identity]);
        $row = $st->fetch();
        if ($row && password_verify($password, $row['password_hash'])) {
            unset($_SESSION['login_fails'], $_SESSION['login_lock']);
            login_user((int) $row['user_id']);
            set_flash('success', 'Welcome back!');
            redirect('pages/dashboard.php');
        }
        $_SESSION['login_fails'] = ($_SESSION['login_fails'] ?? 0) + 1;
        if ($_SESSION['login_fails'] >= 5) {
            $_SESSION['login_lock']  = time() + 60;
            $_SESSION['login_fails'] = 0;
        }
        $error = 'Incorrect username/email or password.';
    }
}
$pageTitle = 'Log in';
require __DIR__ . '/../includes/header.php';
?>
<div class="card form-narrow">
  <h1>Welcome back.</h1>
  <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
  <form method="post" novalidate>
    <?= csrf_field() ?>
    <div class="field">
      <label for="identity">Username or email</label>
      <input type="text" id="identity" name="identity" value="<?= e($identity) ?>" autocomplete="username" required autofocus>
    </div>
    <div class="field">
      <label for="password">Password</label>
      <div class="pw-wrap">
        <input type="password" id="password" name="password" autocomplete="current-password" required>
        <button type="button" data-toggle-password="password">Show</button>
      </div>
    </div>
    <div class="actions"><button class="btn" type="submit">Log in</button></div>
  </form>
  <p class="small muted" style="margin-top:16px">No account? <a href="<?= e(url('auth/register.php')) ?>">Sign up</a></p>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
