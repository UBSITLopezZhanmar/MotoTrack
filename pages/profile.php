<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/user_validation.php';
require_login();
$me  = current_user();
$v   = $me;
$err = [];
$pwErr = [];

if (is_post()) {
    csrf_check();
    if (input('action') === 'password') {
        $row = q('SELECT password_hash FROM users WHERE user_id = ?', [(int) $me['user_id']])->fetch();
        $new = (string) ($_POST['new_password'] ?? '');
        if (!password_verify((string) ($_POST['current_password'] ?? ''), $row['password_hash'])) {
            $pwErr['current_password'] = 'Current password is incorrect.';
        } elseif ($m = password_error($new)) {
            $pwErr['new_password'] = $m;
        } elseif ($new !== (string) ($_POST['new_password2'] ?? '')) {
            $pwErr['new_password2'] = 'Passwords do not match.';
        }
        if (!$pwErr) {
            q('UPDATE users SET password_hash = ? WHERE user_id = ?', [password_hash($new, PASSWORD_DEFAULT), (int) $me['user_id']]);
            session_regenerate_id(true);
            set_flash('success', 'Password changed.');
            redirect('pages/profile.php');
        }
    } else {
        [$v, $err] = validate_user_fields((int) $me['user_id']);
        if (!$err) {
            q('UPDATE users SET username=?, email=?, firstname=?, lastname=?, address=? WHERE user_id=?',
              [$v['username'], $v['email'], $v['firstname'], $v['lastname'], $v['address'], (int) $me['user_id']]);
            set_flash('success', 'Profile updated.');
            redirect('pages/profile.php');
        }
    }
}
$pageTitle = 'Profile';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head"><div><h1>Your profile</h1><p>Role: <span class="badge badge-<?= $me['role'] === 'admin' ? 'admin' : 'usage' ?>"><?= e($me['role']) ?></span></p></div></div>
<div class="grid grid-2" style="align-items:start">
  <div class="card"><h2>Account details</h2>
    <form method="post" novalidate><?= csrf_field() ?><input type="hidden" name="action" value="profile">
      <div class="form-grid">
        <div class="<?= field_class($err, 'firstname') ?>"><label for="firstname">First name</label><input type="text" id="firstname" name="firstname" maxlength="50" value="<?= e($v['firstname']) ?>"><?= field_error($err, 'firstname') ?></div>
        <div class="<?= field_class($err, 'lastname') ?>"><label for="lastname">Last name</label><input type="text" id="lastname" name="lastname" maxlength="50" value="<?= e($v['lastname']) ?>"><?= field_error($err, 'lastname') ?></div>
      </div>
      <div class="<?= field_class($err, 'username') ?>"><label for="username">Username</label><input type="text" id="username" name="username" maxlength="50" value="<?= e($v['username']) ?>"><?= field_error($err, 'username') ?></div>
      <div class="<?= field_class($err, 'email') ?>"><label for="email">Email</label><input type="email" id="email" name="email" maxlength="254" value="<?= e($v['email']) ?>"><?= field_error($err, 'email') ?></div>
      <div class="<?= field_class($err, 'address') ?>"><label for="address">Address</label><input type="text" id="address" name="address" maxlength="150" value="<?= e($v['address']) ?>"><?= field_error($err, 'address') ?></div>
      <div class="actions"><button class="btn" type="submit">Save profile</button></div>
    </form></div>
  <div class="card"><h2>Change password</h2>
    <form method="post" novalidate><?= csrf_field() ?><input type="hidden" name="action" value="password">
      <div class="<?= field_class($pwErr, 'current_password') ?>"><label for="current_password">Current password</label><input type="password" id="current_password" name="current_password" autocomplete="current-password"><?= field_error($pwErr, 'current_password') ?></div>
      <div class="<?= field_class($pwErr, 'new_password') ?>"><label for="new_password">New password</label><input type="password" id="new_password" name="new_password" autocomplete="new-password"><?= field_error($pwErr, 'new_password') ?></div>
      <div class="<?= field_class($pwErr, 'new_password2') ?>"><label for="new_password2">Confirm new password</label><input type="password" id="new_password2" name="new_password2" autocomplete="new-password"><?= field_error($pwErr, 'new_password2') ?></div>
      <div class="actions"><button class="btn" type="submit">Change password</button></div>
    </form></div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
