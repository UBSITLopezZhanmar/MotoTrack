<?php
require_once __DIR__ . '/../includes/functions.php';
require_admin();

$id = (int) ($_GET['id'] ?? 0);

$u = q(
    'SELECT user_id, username, firstname, lastname FROM users WHERE user_id = ?',
    [$id]
)->fetch();

if (!$u) {
    set_flash('danger', 'User not found.');
    redirect('admin/users.php');
}

$err = [];

if (is_post()) {
    csrf_check();

    $pw = (string) ($_POST['password'] ?? '');

    // Check the new password
    if ($m = password_error($pw)) {
        $err['password'] = $m;
    } elseif ($pw !== (string) ($_POST['password2'] ?? '')) {
        $err['password2'] = 'Passwords do not match.';
    }

    if (!$err) {
        q(
            'UPDATE users SET password_hash = ? WHERE user_id = ?',
            [password_hash($pw, PASSWORD_DEFAULT), $id]
        );

        set_flash('success', 'Password reset for ' . $u['username'] . '.');
        redirect('admin/users.php');
    }
}

$pageTitle = 'Reset password';

require __DIR__ . '/../includes/header.php';
?>

<div class="page-head">
    <div>
        <h1>Reset password</h1>
        <p>
            For <?= e($u['firstname'] . ' ' . $u['lastname']) ?>
            (<?= e($u['username']) ?>)
        </p>
    </div>
</div>

<div class="card" style="max-width:460px">
    <form method="post" novalidate>
        <?= csrf_field() ?>

        <div class="<?= $err && isset($err['password']) ? 'field invalid' : 'field' ?>">
            <label for="password">New password</label>

            <input type="password"
                   id="password"
                   name="password"
                   autocomplete="new-password">

            <div class="hint">
                At least 8 characters with a letter and a number.
            </div>

            <?= err_html($err, 'password') ?>
        </div>

        <div class="<?= isset($err['password2']) ? 'field invalid' : 'field' ?>">
            <label for="password2">Confirm password</label>

            <input type="password"
                   id="password2"
                   name="password2"
                   autocomplete="new-password">

            <?= err_html($err, 'password2') ?>
        </div>

        <div class="actions">
            <button class="btn" type="submit">
                Reset password
            </button>

            <a class="btn btn-ghost" href="<?= e(url('admin/users.php')) ?>">
                Cancel
            </a>
        </div>
    </form>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>