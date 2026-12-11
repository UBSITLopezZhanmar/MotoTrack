<?php
require_once __DIR__ . '/../includes/functions.php';
require_login();

if (is_post()) {
    csrf_check();
    $m = get_motorcycle((int) ($_POST['id'] ?? 0));
    if ($m) {
        q('DELETE FROM motorcycles WHERE motorcycle_id = ?', [(int) $m['motorcycle_id']]);
        set_flash('success', 'Motorcycle ' . $m['license_plate'] . ' and all its records were deleted.');
    } else {
        set_flash('danger', 'Motorcycle not found or you do not have access.');
    }
    redirect('pages/motorcycles.php');
}

$search = trim((string) ($_GET['q'] ?? ''));
$bikes = list_motorcycles();
if ($search !== '') {
    $bikes = array_values(array_filter($bikes, function ($b) use ($search) {
        return stripos($b['license_plate'] . ' ' . $b['brand'] . ' ' . $b['model'] . ' ' . $b['owner'], $search) !== false;
    }));
}
$count = (int) q('SELECT COUNT(*) FROM motorcycles WHERE user_id = ?', [(int) current_user()['user_id']])->fetchColumn();
$canAdd = is_admin() || $count < 2;

$pageTitle = 'Motorcycles';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
  <div><h1>Motorcycles</h1>
    <p><?= is_admin() ? 'All registered motorcycles.' : 'You can register up to two motorcycles (' . $count . '/2 used).' ?></p></div>
  <?php if ($canAdd): ?><a class="btn" href="<?= e(url('pages/motorcycle_form.php')) ?>">+ Add motorcycle</a><?php endif; ?>
</div>

<form class="filters" method="get">
  <div class="field"><label for="q">Search</label>
    <input type="text" id="q" name="q" value="<?= e($search) ?>" placeholder="Plate, brand, model<?= is_admin() ? ', owner' : '' ?>"></div>
  <button class="btn btn-light" type="submit">Search</button>
  <?php if ($search !== ''): ?><a class="btn btn-ghost" href="<?= e(url('pages/motorcycles.php')) ?>">Clear</a><?php endif; ?>
</form>

<?php if (!$bikes): ?>
  <div class="card empty">
    <h2><?= $search !== '' ? 'No matches' : 'No motorcycles yet' ?></h2>
    <p><?= $search !== '' ? 'Try a different search term.' : 'Add your motorcycle to start logging maintenance, fuel and rides.' ?></p>
    <?php if ($canAdd && $search === ''): ?><a class="btn" href="<?= e(url('pages/motorcycle_form.php')) ?>">Add your first motorcycle</a><?php endif; ?>
  </div>
<?php else: ?>
<div class="card">
  <div class="table-wrap">
  <table>
    <thead><tr><th>Plate</th><th>Motorcycle</th><th>Year</th><th class="right">Engine</th><th class="right">Mileage</th><th class="right">Oil interval</th><?php if (is_admin()): ?><th>Owner</th><?php endif; ?><th></th></tr></thead>
    <tbody>
    <?php foreach ($bikes as $b): ?>
      <tr>
        <td><a href="<?= e(url('pages/motorcycle.php?id=' . $b['motorcycle_id'])) ?>"><strong><?= e($b['license_plate']) ?></strong></a></td>
        <td><?= e($b['brand'] . ' ' . $b['model']) ?></td>
        <td><?= e($b['model_year']) ?></td>
        <td class="num"><?= e(rtrim(rtrim(number_format((float) $b['engine_cc'], 2), '0'), '.')) ?> cc</td>
        <td class="num"><?= e(number_format((float) $b['current_mileage'], 1)) ?> km</td>
        <td class="num"><?= e(number_format((int) $b['oil_interval_km'])) ?> km</td>
        <?php if (is_admin()): ?><td><?= e($b['owner']) ?></td><?php endif; ?>
        <td><div class="row-actions">
          <a class="btn btn-light btn-sm" href="<?= e(url('pages/motorcycle.php?id=' . $b['motorcycle_id'])) ?>">View</a>
          <a class="btn btn-light btn-sm" href="<?= e(url('pages/motorcycle_form.php?id=' . $b['motorcycle_id'])) ?>">Edit</a>
          <form method="post" class="inline" data-confirm="Delete <?= e($b['license_plate']) ?> and ALL its maintenance, fuel and usage records?">
            <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $b['motorcycle_id'] ?>">
            <button class="btn btn-ghost btn-sm" type="submit">Delete</button>
          </form>
        </div></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>
</div>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
