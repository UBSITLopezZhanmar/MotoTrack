<?php
require_once __DIR__ . '/../includes/functions.php';
require_login();

$mid  = (int) ($_GET['motorcycle_id'] ?? 0);
$kind = (string) ($_GET['kind'] ?? '');
if (!in_array($kind, ['maintenance', 'fuel', 'usage'], true)) { $kind = ''; }
$where = [];
$p = [];
if (!is_admin()) { $where[] = 'user_id = ?'; $p[] = (int) current_user()['user_id']; }
if ($mid)  { $where[] = 'motorcycle_id = ?'; $p[] = $mid; }
if ($kind !== '') { $where[] = 'kind = ?'; $p[] = $kind; }
$w = $where ? ' WHERE ' . implode(' AND ', $where) : '';

$total = (int) q('SELECT COUNT(*) FROM v_diary' . $w, $p)->fetchColumn();
$pages = max(1, (int) ceil($total / PER_PAGE));
$page  = min(max(1, (int) ($_GET['page'] ?? 1)), $pages);
$rows  = q('SELECT * FROM v_diary' . $w . ' ORDER BY entry_date DESC, rid DESC LIMIT ? OFFSET ?',
           array_merge($p, [PER_PAGE, ($page - 1) * PER_PAGE]))->fetchAll();
$bikes = list_motorcycles();
$qs = function (array $x = []) {
    return http_build_query(array_filter(array_merge($_GET, $x), function ($v) { return $v !== '' && $v !== null; }));
};
$editPage = ['maintenance' => 'maintenance_form.php', 'fuel' => 'fuel_form.php', 'usage' => 'usage_form.php'];

$pageTitle = 'Diary';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head"><div><h1>Diary</h1><p>Every service, refuel and ride, newest first.</p></div></div>
<form class="filters" method="get">
  <div class="field"><label for="motorcycle_id">Motorcycle</label>
    <select id="motorcycle_id" name="motorcycle_id"><option value="">All</option>
      <?php foreach ($bikes as $b): ?><option value="<?= (int) $b['motorcycle_id'] ?>" <?= $mid === (int) $b['motorcycle_id'] ? 'selected' : '' ?>><?= e($b['license_plate']) ?></option><?php endforeach; ?></select></div>
  <div class="field"><label for="kind">Type</label>
    <select id="kind" name="kind"><option value="">All activity</option>
      <?php foreach (['maintenance' => 'Maintenance', 'fuel' => 'Fuel', 'usage' => 'Rides'] as $k => $l): ?><option value="<?= $k ?>" <?= $kind === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select></div>
  <button class="btn btn-light" type="submit">Filter</button>
  <a class="btn btn-ghost" href="<?= e(url('pages/diary.php')) ?>">Reset</a>
</form>

<?php if (!$rows): ?>
  <div class="card empty"><h2>No activity yet</h2><p>Add maintenance, fuel or ride records and they will appear here.</p></div>
<?php else: ?>
<div class="card"><ul class="timeline">
  <?php foreach ($rows as $r): ?>
  <li><div class="when"><?= e(fmt_date($r['entry_date'])) ?></div>
    <div class="what"><span class="badge badge-<?= e($r['kind']) ?>"><?= e(ucfirst($r['kind'])) ?></span> <strong><?= e($r['title']) ?></strong> · <?= e($r['license_plate']) ?>
      <div class="small muted">
        <?php $bits = [];
          if ($r['odometer'] !== null) { $bits[] = number_format((float) $r['odometer'], 1) . ' km odometer'; }
          if ($r['kind'] === 'fuel') { $bits[] = number_format((float) $r['quantity'], 2) . ' L'; }
          if ($r['kind'] === 'usage') { $bits[] = number_format((float) $r['quantity'], 2) . ' km ridden'; }
          echo e(implode(' · ', $bits)); ?></div></div>
    <div class="amt"><?= $r['amount'] !== null ? e(peso($r['amount'])) : '' ?></div>
    <a class="btn btn-light btn-sm" href="<?= e(url('pages/' . $editPage[$r['kind']] . '?id=' . $r['rid'])) ?>">Edit</a></li>
  <?php endforeach; ?></ul></div>
<?php if ($pages > 1): ?><nav class="pagination" aria-label="Pagination">
  <?php if ($page > 1): ?><a href="?<?= e($qs(['page' => $page - 1])) ?>">‹ Prev</a><?php endif; ?>
  <?php for ($i = max(1, $page - 2); $i <= min($pages, $page + 2); $i++): ?>
    <?php if ($i === $page): ?><span class="current"><?= $i ?></span><?php else: ?><a href="?<?= e($qs(['page' => $i])) ?>"><?= $i ?></a><?php endif; ?>
  <?php endfor; ?>
  <?php if ($page < $pages): ?><a href="?<?= e($qs(['page' => $page + 1])) ?>">Next ›</a><?php endif; ?></nav><?php endif; ?>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
