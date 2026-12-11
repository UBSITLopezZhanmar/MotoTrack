<?php
require_once __DIR__ . '/../includes/functions.php';
require_login();
$me    = current_user();
$bikes = list_motorcycles();

$alerts = [];
foreach ($bikes as $b) {
    foreach (motorcycle_alerts($b) as $a) { $alerts[] = $a; }
}
$scope  = is_admin() ? '' : ' WHERE user_id = ?';
$sp     = is_admin() ? [] : [(int) $me['user_id']];
$totals = q('SELECT
    (SELECT COALESCE(SUM(cost),0) FROM maintenance r JOIN motorcycles m ON m.motorcycle_id=r.motorcycle_id' . ($scope ? ' WHERE m.user_id = ?' : '') . ') AS maint,
    (SELECT COALESCE(SUM(total_cost),0) FROM fuel_log r JOIN motorcycles m ON m.motorcycle_id=r.motorcycle_id' . ($scope ? ' WHERE m.user_id = ?' : '') . ') AS fuel,
    (SELECT COALESCE(SUM(distance_km),0) FROM usage_log r JOIN motorcycles m ON m.motorcycle_id=r.motorcycle_id' . ($scope ? ' WHERE m.user_id = ?' : '') . ') AS km',
    array_merge($sp, $sp, $sp))->fetch();
$recent = q('SELECT * FROM v_diary' . $scope . ' ORDER BY entry_date DESC, rid DESC LIMIT 6', $sp)->fetchAll();
$userCount = is_admin() ? (int) q('SELECT COUNT(*) FROM users')->fetchColumn() : 0;

$pageTitle = 'Dashboard';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
  <div><h1>Hello, <?= e($me['firstname']) ?></h1><p><?= is_admin() ? 'System overview across all riders.' : 'Here is where your motorcycles stand.' ?></p></div>
  <?php if ($bikes): ?><div class="actions" style="margin:0">
    <a class="btn" href="<?= e(url('pages/fuel_form.php')) ?>">+ Fuel</a>
    <a class="btn" href="<?= e(url('pages/maintenance_form.php')) ?>">+ Maintenance</a>
    <a class="btn" href="<?= e(url('pages/usage_form.php')) ?>">+ Ride</a></div><?php endif; ?>
</div>

<?php if (!$bikes): ?>
  <div class="card empty"><h2>Add your first motorcycle</h2><p>Register it to start tracking maintenance, fuel and rides.</p>
    <a class="btn" href="<?= e(url('pages/motorcycle_form.php')) ?>">Add motorcycle</a></div>
<?php else: ?>
<div class="grid grid-4" style="margin-bottom:20px">
  <div class="card stat"><div class="label">Motorcycles</div><div class="value"><?= count($bikes) ?></div><div class="sub"><?= is_admin() ? $userCount . ' users' : 'of 2 allowed' ?></div></div>
  <div class="card stat"><div class="label">Maintenance spend</div><div class="value"><?= e(peso($totals['maint'])) ?></div></div>
  <div class="card stat"><div class="label">Fuel spend</div><div class="value"><?= e(peso($totals['fuel'])) ?></div></div>
  <div class="card stat"><div class="label">Distance ridden</div><div class="value"><?= e(number_format((float) $totals['km'], 1)) ?></div><div class="sub">km logged</div></div>
</div>

<div class="grid grid-2">
  <div class="card">
    <h2>Reminders &amp; warnings</h2>
    <?php if (!$alerts): ?><div class="alert alert-success" style="margin:0">Nothing needs attention right now.</div>
    <?php else: foreach ($alerts as [$lvl, $txt]): ?><div class="alert alert-<?= e($lvl) ?>"><?= e($txt) ?></div><?php endforeach; endif; ?>
  </div>
  <div class="card">
    <h2>Recent activity</h2>
    <?php if (!$recent): ?><p class="muted">No activity yet.</p><?php else: ?>
    <ul class="timeline"><?php foreach ($recent as $r): ?>
      <li><div class="when"><?= e(fmt_date($r['entry_date'])) ?></div>
        <div class="what"><span class="badge badge-<?= e($r['kind']) ?>"><?= e(ucfirst($r['kind'])) ?></span> <?= e($r['title']) ?>
          <div class="small muted"><?= e($r['license_plate']) ?></div></div>
        <div class="amt"><?= $r['amount'] !== null ? e(peso($r['amount'])) : e(number_format((float) $r['quantity'], 1)) . ' km' ?></div></li>
    <?php endforeach; ?></ul>
    <a href="<?= e(url('pages/diary.php')) ?>">Open diary →</a><?php endif; ?>
  </div>
</div>

<h2 style="margin:26px 0 12px">Your motorcycles</h2>
<div class="grid grid-2">
<?php foreach ($bikes as $b): ?>
  <a class="card" href="<?= e(url('pages/motorcycle.php?id=' . $b['motorcycle_id'])) ?>" style="text-decoration:none;color:inherit;display:block;margin:0">
    <h3><?= e($b['brand'] . ' ' . $b['model']) ?> <span class="muted">· <?= e($b['license_plate']) ?></span></h3>
    <p class="muted" style="margin:0"><?= e(number_format((float) $b['current_mileage'], 1)) ?> km · <?= e($b['model_year']) ?><?= is_admin() ? ' · ' . e($b['owner']) : '' ?></p>
  </a>
<?php endforeach; ?>
</div>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
