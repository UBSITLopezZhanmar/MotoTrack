<?php
require_once __DIR__ . '/../includes/functions.php';
require_admin();

$me = current_user();

// Delete a user account
if (is_post()) {
    csrf_check();

    $uid = (int) ($_POST['id'] ?? 0);

    $u = q(
        'SELECT user_id, username, role FROM users WHERE user_id = ?',
        [$uid]
    )->fetch();

    if (!$u) {
        set_flash('danger', 'User not found.');
    } elseif ($uid === (int) $me['user_id']) {
        set_flash('danger', 'You cannot delete your own account while logged in.');
    } elseif ($u['role'] === 'admin' && (int) q("SELECT COUNT(*) FROM users WHERE role='admin'")->fetchColumn() <= 1) {
        set_flash('danger', 'You cannot delete the last administrator.');
    } else {
        q('DELETE FROM users WHERE user_id = ?', [$uid]);

        set_flash(
            'success',
            'User ' . $u['username'] . ' and all their data were deleted.'
        );
    }

    redirect('admin/users.php');
}

$search = trim((string) ($_GET['q'] ?? ''));
$role = (string) ($_GET['role'] ?? '');

$where = [];
$p = [];

// Search users by name, username or email
if ($search !== '') {
    $like = '%' . addcslashes($search, '%_\\') . '%';

    $where[] = '(u.username LIKE ? OR u.email LIKE ? OR u.firstname LIKE ? OR u.lastname LIKE ?)';

    array_push($p, $like, $like, $like, $like);
}

// Filter users by role
if (in_array($role, ['user', 'admin'], true)) {
    $where[] = 'u.role = ?';
    $p[] = $role;
} else {
    $role = '';
}

$w = $where ? ' WHERE ' . implode(' AND ', $where) : '';

// Pagination
$total = (int) q(
    'SELECT COUNT(*) FROM users u' . $w,
    $p
)->fetchColumn();

$pages = max(1, (int) ceil($total / PER_PAGE));
$page = min(max(1, (int) ($_GET['page'] ?? 1)), $pages);

// Get users and their motorcycle count
$rows = q(
    'SELECT u.*, 
        (SELECT COUNT(*) FROM motorcycles m WHERE m.user_id = u.user_id) AS bikes
     FROM users u' . $w . '
     ORDER BY u.username LIMIT ? OFFSET ?',
    array_merge($p, [PER_PAGE, ($page - 1) * PER_PAGE])
)->fetchAll();

// Keep the search and filters when changing pages
$qs = function (array $x = []) {
    return http_build_query(
        array_filter(array_merge($_GET, $x), function ($v) {
            return $v !== '' && $v !== null;
        })
    );
};

$pageTitle = 'Manage users';

require __DIR__ . '/../includes/header.php';
?>

<div class="page-head">
    <div>
        <h1>Users</h1>

        <p>
            <?= e($total) ?> account<?= $total === 1 ? '' : 's' ?>
        </p>
    </div>

    <a class="btn" href="<?= e(url('admin/user_form.php')) ?>">
        + Add user
    </a>
</div>

<form class="filters" method="get">
    <div class="field">
        <label for="q">Search</label>

        <input type="text"
               id="q"
               name="q"
               value="<?= e($search) ?>"
               placeholder="Name, username or email">
    </div>

    <div class="field">
        <label for="role">Role</label>

        <select id="role" name="role">
            <option value="">All</option>

            <option value="user" <?= $role === 'user' ? 'selected' : '' ?>>
                User
            </option>

            <option value="admin" <?= $role === 'admin' ? 'selected' : '' ?>>
                Admin
            </option>
        </select>
    </div>

    <button class="btn btn-light" type="submit">
        Filter
    </button>

    <a class="btn btn-ghost" href="<?= e(url('admin/users.php')) ?>">
        Reset
    </a>
</form>

<?php if (!$rows): ?>
    <div class="card empty">
        <h2>No users found</h2>
    </div>
<?php else: ?>
    <div class="card">
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Username</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th class="right">Bikes</th>
                        <th></th>
                    </tr>
                </thead>

                <tbody>
                    <?php foreach ($rows as $u): ?>
                        <tr>
                            <td>
                                <?= e($u['firstname'] . ' ' . $u['lastname']) ?>
                            </td>

                            <td>
                                <?= e($u['username']) ?>
                            </td>

                            <td>
                                <?= e($u['email']) ?>
                            </td>

                            <td>
                                <span class="badge <?= $u['role'] === 'admin' ? 'badge-admin' : '' ?>">
                                    <?= e($u['role']) ?>
                                </span>
                            </td>

                            <td class="num">
                                <?= (int) $u['bikes'] ?>
                            </td>

                            <td>
                                <div class="row-actions">
                                    <a class="btn btn-light btn-sm"
                                       href="<?= e(url('admin/user_form.php?id=' . $u['user_id'])) ?>">
                                        Edit
                                    </a>

                                    <a class="btn btn-light btn-sm"
                                       href="<?= e(url('admin/reset_password.php?id=' . $u['user_id'])) ?>">
                                        Reset password
                                    </a>

                                    <form method="post"
                                          class="inline"
                                          data-confirm="Delete <?= e($u['username']) ?> and ALL their motorcycles and records?">

                                        <?= csrf_field() ?>

                                        <input type="hidden"
                                               name="id"
                                               value="<?= (int) $u['user_id'] ?>">

                                        <button class="btn btn-ghost btn-sm" type="submit">
                                            Delete
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <?php if ($pages > 1): ?>
        <nav class="pagination" aria-label="Pagination">

            <?php if ($page > 1): ?>
                <a href="?<?= e($qs(['page' => $page - 1])) ?>">
                    ‹ Prev
                </a>
            <?php endif; ?>

            <?php for ($i = max(1, $page - 2); $i <= min($pages, $page + 2); $i++): ?>
                <?php if ($i === $page): ?>
                    <span class="current"><?= $i ?></span>
                <?php else: ?>
                    <a href="?<?= e($qs(['page' => $i])) ?>">
                        <?= $i ?>
                    </a>
                <?php endif; ?>
            <?php endfor; ?>

            <?php if ($page < $pages): ?>
                <a href="?<?= e($qs(['page' => $page + 1])) ?>">
                    Next ›
                </a>
            <?php endif; ?>

        </nav>
    <?php endif; ?>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>