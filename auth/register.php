<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/user_validation.php';
if (current_user()) {
    redirect('pages/dashboard.php');
}
$v = ['username' => '', 'email' => '', 'firstname' => '', 'lastname' => '', 'address' => ''];
$err = [];
if (is_post()) {
    csrf_check();
    [$v, $err] = validate_user_fields();
    $pw = (string) ($_POST['password'] ?? '');
    if ($e = password_error($pw)) {
        $err['password'] = $e;
    } elseif ($pw !== (string) ($_POST['password2'] ?? '')) {
        $err['password2'] = 'Passwords do not match.';
    }
    if (!$err) {
        try {
            q("INSERT INTO users (username, email, password_hash, firstname, lastname, address, role)
               VALUES (?, ?, ?, ?, ?, ?, 'user')",
              [$v['username'], $v['email'], password_hash($pw, PASSWORD_DEFAULT),
               $v['firstname'], $v['lastname'], $v['address']]);
            login_user((int) db()->lastInsertId());
            set_flash('success', 'Account created. Add your first motorcycle to get started.');
            redirect('pages/motorcycle_form.php');
        } catch (PDOException $ex) {
            error_log($ex->getMessage());
            $err['form'] = ($ex->getCode() === '23000')
                ? 'That username or email is already registered.'
                : 'Could not create your account. Please try again.';
        }
    }
}
$pageTitle = 'Sign up';
require __DIR__ . '/../includes/header.php';
?>
<div class="card" style="max-width:640px;margin:10px auto">
  <h1>Create your account</h1>
  <?php if (isset($err['form'])): ?><div class="alert alert-danger"><?= e($err['form']) ?></div><?php endif; ?>
  <form method="post" novalidate>
    <?= csrf_field() ?>
    <div class="form-grid">
      <div class="<?= field_class($err, 'firstname') ?>"><label for="firstname">First name</label>
        <input type="text" id="firstname" name="firstname" maxlength="50" value="<?= e($v['firstname']) ?>" required><?= field_error($err, 'firstname') ?></div>
      <div class="<?= field_class($err, 'lastname') ?>"><label for="lastname">Last name</label>
        <input type="text" id="lastname" name="lastname" maxlength="50" value="<?= e($v['lastname']) ?>" required><?= field_error($err, 'lastname') ?></div>
      <div class="<?= field_class($err, 'username') ?>"><label for="username">Username</label>
        <input type="text" id="username" name="username" maxlength="50" value="<?= e($v['username']) ?>" autocomplete="username" required><?= field_error($err, 'username') ?></div>
      <div class="<?= field_class($err, 'email') ?>"><label for="email">Email</label>
        <input type="email" id="email" name="email" maxlength="254" value="<?= e($v['email']) ?>" autocomplete="email" required><?= field_error($err, 'email') ?></div>
    </div>
    <div class="<?= field_class($err, 'address') ?>"><label for="address">Address</label>
      <input type="text" id="address" name="address" maxlength="150" value="<?= e($v['address']) ?>" required><?= field_error($err, 'address') ?></div>
    <div class="form-grid">
      <div class="<?= field_class($err, 'password') ?>"><label for="password">Password</label>
        <div class="pw-wrap"><input type="password" id="password" name="password" autocomplete="new-password" required>
        <button type="button" data-toggle-password="password">Show</button></div>
        <div class="hint">At least 8 characters with a letter and a number.</div><?= field_error($err, 'password') ?></div>
      <div class="<?= field_class($err, 'password2') ?>"><label for="password2">Confirm password</label>
        <input type="password" id="password2" name="password2" autocomplete="new-password" required><?= field_error($err, 'password2') ?></div>
    </div>
    <div class="actions"><button class="btn" type="submit">Create account</button></div>
  </form>
  <p class="small muted" style="margin-top:16px">Already registered? <a href="<?= e(url('auth/login.php')) ?>">Log in</a></p>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
