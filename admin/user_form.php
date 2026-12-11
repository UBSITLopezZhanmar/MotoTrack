<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/user_validation.php';
require_admin();

$me = current_user();
$id = (int) ($_GET['id'] ?? 0);
$u = null;

// Get user details when editing an account
if ($id) {
    $u = q(
        'SELECT user_id, username, email, firstname, lastname, address, role
         FROM users WHERE user_id = ?',
        [$id]
    )->fetch();

    if (!$u) {
        set_flash('danger', 'User not found.');
        redirect('admin/users.php');
    }
}

$v = $u ?: [
    'username' => '',
    'email' => '',
    'firstname' => '',
    'lastname' => '',
    'address' => '',
    'role' => 'user'
];

$err = [];

if (is_post()) {
    csrf_check();

    [$vals, $err] = validate_user_fields($id ?: null);

    $v = array_merge($v, $vals);
    $v['role'] = input('role') === 'admin' ? 'admin' : 'user';

    // Prevent the admin from changing their own role to user
    if ($u && $id === (int) $me['user_id'] && $v['role'] !== 'admin') {
        $err['role'] = 'You cannot remove your own admin role.';
    }

    $pw = (string) ($_POST['password'] ?? '');

    // Password is required when creating an account
    if (!$u) {
        if ($m = password_error($pw)) {
            $err['password'] = $m;
        }
    }

    if (!$err) {
        if ($u) {
            // Update existing user
            q(
                'UPDATE users SET username=?, email=?, firstname=?,
                 lastname=?, address=?, role=? WHERE user_id=?',
                [
                    $v['username'],
                    $v['email'],
                    $v['firstname'],
                    $v['lastname'],
                    $v['address'],
                    $v['role'],
                    $id
                ]
            );

            set_flash('success', 'User updated.');
        } else {
            // Create a new user
            q(
                'INSERT INTO users
                 (username, email, password_hash, firstname, lastname, address, role)
                 VALUES (?,?,?,?,?,?,?)',
                [
                    $v['username'],
                    $v['email'],
                    password_hash($pw, PASSWORD_DEFAULT),
                    $v['firstname'],
                    $v['lastname'],
                    $v['address'],
                    $v['role']
                ]
            );

            set_flash('success', 'User created.');
        }

        redirect('admin/users.php');
    }
}

$pageTitle = $u ? 'Edit user' : 'Add user';

require __DIR__ . '/../includes/header.php';
?>

<div class="page-head">
    <div>
        <h1><?= e($pageTitle) ?></h1>
    </div>
</div>

<div class="card" style="max-width:720px">
    <form method="post" novalidate>
        <?= csrf_field() ?>

        <div class="form-grid">
            <div class="<?= field_class($err, 'firstname') ?>">
                <label for="firstname">First name</label>

                <input type="text"
                       id="firstname"
                       name="firstname"
                       maxlength="50"
                       value="<?= e($v['firstname']) ?>">

                <?= field_error($err, 'firstname') ?>
            </div>

            <div class="<?= field_class($err, 'lastname') ?>">
                <label for="lastname">Last name</label>

                <input type="text"
                       id="lastname"
                       name="lastname"
                       maxlength="50"
                       value="<?= e($v['lastname']) ?>">

                <?= field_error($err, 'lastname') ?>
            </div>

            <div class="<?= field_class($err, 'username') ?>">
                <label for="username">Username</label>

                <input type="text"
                       id="username"
                       name="username"
                       maxlength="50"
                       value="<?= e($v['username']) ?>">

                <?= field_error($err, 'username') ?>
            </div>

            <div class="<?= field_class($err, 'email') ?>">
                <label for="email">Email</label>

                <input type="email"
                       id="email"
                       name="email"
                       maxlength="254"
                       value="<?= e($v['email']) ?>">

                <?= field_error($err, 'email') ?>
            </div>
        </div>

        <div class="<?= field_class($err, 'address') ?>">
            <label for="address">Address</label>

            <input type="text"
                   id="address"
                   name="address"
                   maxlength="150"
                   value="<?= e($v['address']) ?>">

            <?= field_error($err, 'address') ?>
        </div>

        <div class="form-grid">
            <div class="<?= field_class($err, 'role') ?>">
                <label for="role">Role</label>

                <select id="role" name="role">
                    <option value="user" <?= $v['role'] === 'user' ? 'selected' : '' ?>>
                        User
                    </option>

                    <option value="admin" <?= $v['role'] === 'admin' ? 'selected' : '' ?>>
                        Admin
                    </option>
                </select>

                <?= field_error($err, 'role') ?>
            </div>

            <?php if (!$u): ?>
                <div class="<?= field_class($err, 'password') ?>">
                    <label for="password">Initial password</label>

                    <input type="password"
                           id="password"
                           name="password"
                           autocomplete="new-password">

                    <?= field_error($err, 'password') ?>
                </div>
            <?php else: ?>
                <div class="field">
                    <label>Password</label>

                    <a class="btn btn-light"
                       href="<?= e(url('admin/reset_password.php?id=' . $id)) ?>">
                        Reset password…
                    </a>
                </div>
            <?php endif; ?>
        </div>

        <div class="actions">
            <button class="btn" type="submit">
                <?= $u ? 'Save changes' : 'Create user' ?>
            </button>

            <a class="btn btn-ghost" href="<?= e(url('admin/users.php')) ?>">
                Cancel
            </a>
        </div>
    </form>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>