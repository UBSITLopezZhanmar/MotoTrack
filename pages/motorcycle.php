<?php
require_once __DIR__ . '/../includes/functions.php';
require_login();
$id = (int) ($_GET['id'] ?? 0);
$b = get_motorcycle($id);
if (!$b) {
    set_flash('danger', 'Motorcycle not found or you do not have access.');
    redirect('pages/motorcycles.php');
}
$alerts = motorcycle_alerts($b);
$eff    = fuel_efficiency($id);
$tot = q('SELECT
            (SELECT COALESCE(SUM(cost),0) FROM maintenance WHERE motorcycle_id = ?) AS maint,
            (SELECT COALESCE(SUM(total_cost),0) FROM fuel_log WHERE motorcycle_id = ?) AS fuel,
            (SELECT COALESCE(SUM(distance_km),0) FROM usage_log WHERE motorcycle_id = ?) AS km',
         [$id, $id, $id])->fetch();
$recent = q('SELECT * FROM v_diary WHERE motorcycle_id = ? ORDER BY entry_date DESC, rid DESC LIMIT 8', [$id])->fetchAll();
$segments = array_slice($eff['segments'], -6);
$maxKmpl = $segments ? max(array_column($segments, 'kmpl')) : 1;

$pageTitle = $b['license_plate'];
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
  <div><h1><?= e($b['brand'] . ' ' . $b['model']) ?> <span class="muted">· <?= e($b['license_plate']) ?></span></h1>
    <p><?= e($b['model_year']) ?> · <?= e(rtrim(rtrim(number_format((float) $b['engine_cc'], 2), '0'), '.')) ?> cc<?= is_admin() ? ' · owner ' . e($b['owner']) : '' ?></p></div>
  <div class="actions" style="margin:0">
    <a class="btn btn-light" href="<?= e(url('pages/motorcycle_form.php?id=' . $id)) ?>">Edit</a>
    <a class="btn" href="<?= e(url('pages/maintenance_form.php?motorcycle_id=' . $id)) ?>">+ Maintenance</a>
    <a class="btn" href="<?= e(url('pages/fuel_form.php?motorcycle_id=' . $id)) ?>">+ Fuel</a>
    <a class="btn" href="<?= e(url('pages/usage_form.php?motorcycle_id=' . $id)) ?>">+ Ride</a>
  </div>
</div>

<?php foreach ($alerts as [$level, $text]): ?>
  <div class="alert alert-<?= e($level) ?>"><?= e($text) ?></div>
<?php endforeach; ?>
<?php if (!$alerts): ?><div class="alert alert-success">All good — no reminders or warnings for this motorcycle.</div><?php endif; ?>

<div class="grid grid-4" style="margin-bottom:20px">
  <div class="card stat"><div class="label">Mileage</div><div class="value"><?= e(number_format((float) $b['current_mileage'], 1)) ?></div><div class="sub">km · oil every <?= e(number_format((int) $b['oil_interval_km'])) ?> km</div></div>
  <div class="card stat"><div class="label">Fuel efficiency</div>
    <div class="value"><?= $eff['average'] !== null ? e(number_format($eff['average'], 1)) : '—' ?></div>
    <div class="sub"><?= $eff['enough'] ? 'km/L average' : 'Needs 2+ fuel logs with rising odometer' ?></div></div>
  <div class="card stat"><div class="label">Maintenance spend</div><div class="value"><?= e(peso($tot['maint'])) ?></div></div>
  <div class="card stat"><div class="label">Fuel spend</div><div class="value"><?= e(peso($tot['fuel'])) ?></div><div class="sub"><?= e(number_format((float) $tot['km'], 1)) ?> km logged in rides</div></div>
</div>

<div class="grid grid-2">
  <div class="card">
    <h2>Recent activity</h2>
    <?php if (!$recent): ?><p class="muted">No records yet. Use the buttons above to add maintenance, fuel or rides.</p>
    <?php else: ?><ul class="timeline">
      <?php foreach ($recent as $r): ?>
      <li><div class="when"><?= e(fmt_date($r['entry_date'])) ?></div>
        <div class="what"><span class="badge badge-<?= e($r['kind']) ?>"><?= e(ucfirst($r['kind'])) ?></span> <?= e($r['title']) ?>
          <div class="small muted"><?= $r['odometer'] !== null ? e(number_format((float) $r['odometer'], 1)) . ' km odometer' : '' ?>
          <?= $r['kind'] === 'fuel' ? ' · ' . e(number_format((float) $r['quantity'], 2)) . ' L' : '' ?>
          <?= $r['kind'] === 'usage' ? e(number_format((float) $r['quantity'], 2)) . ' km ridden' : '' ?></div></div>
        <div class="amt"><?= $r['amount'] !== null ? e(peso($r['amount'])) : '' ?></div></li>
      <?php endforeach; ?></ul>
      <a href="<?= e(url('pages/diary.php?motorcycle_id=' . $id)) ?>">Open full diary →</a>
    <?php endif; ?>
  </div>
  <div class="card">
    <h2>Fuel efficiency trend</h2>
    <?php if (!$segments): ?>
      <p class="muted">Not enough suitable fuel records yet, so no estimate is shown. Log at least two fill-ups with increasing odometer readings.</p>
    <?php else: ?>
      <div class="bars">
      <?php foreach ($segments as $s): ?>
        <div class="bar-row"><div class="bar-label"><?= e(date('M j', strtotime($s['date']))) ?></div>
          <div class="bar"><span class="<?= $s['kmpl'] < MIN_FUEL_EFFICIENCY_KMPL ? 'low' : '' ?>" style="width:<?= e(round($s['kmpl'] / $maxKmpl * 100)) ?>%"></span></div>
          <div class="bar-val"><?= e(number_format($s['kmpl'], 1)) ?> km/L</div></div>
      <?php endforeach; ?></div>
      <p class="small muted" style="margin-top:12px">Assumes full-tank fill-ups. Red bars are below <?= e(MIN_FUEL_EFFICIENCY_KMPL) ?> km/L.</p>
    <?php endif; ?>
  </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
