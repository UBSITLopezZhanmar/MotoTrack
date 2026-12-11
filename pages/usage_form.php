<?php
require_once __DIR__ . '/../includes/functions.php';
require_login();
$id  = (int) ($_GET['id'] ?? 0);
$rec = null;
if ($id) {
    $rec = get_record('usage_log', $id);
    if (!$rec) { set_flash('danger', 'Record not found or you do not have access.'); redirect('pages/usage.php'); }
}
$bikes = list_motorcycles();
if (!$bikes) { set_flash('warning', 'Add a motorcycle before logging rides.'); redirect('pages/motorcycle_form.php'); }

$v = $rec ?: ['motorcycle_id' => (int) ($_GET['motorcycle_id'] ?? 0), 'usage_date' => date('Y-m-d'), 'distance_km' => ''];
$err = [];

if (is_post()) {
    csrf_check();
    $v['usage_date']    = input('usage_date');
    $v['distance_km']   = input('distance_km');
    $v['motorcycle_id'] = (int) ($_POST['motorcycle_id'] ?? 0);

    if (!($v['motorcycle_id'] && get_motorcycle($v['motorcycle_id']))) { $err['motorcycle_id'] = 'Choose one of your motorcycles.'; }
    if (!valid_date($v['usage_date']) || $v['usage_date'] > date('Y-m-d')) { $err['usage_date'] = 'Enter a valid date that is not in the future.'; }
    $km = parse_number($v['distance_km'], 0.01, 5000, 2);
    if ($km === null) { $err['distance_km'] = 'Distance must be between 0.01 and 5,000 km (up to 2 decimals).'; }

    if (!$err) {
        try {
            if ($rec) {
                q('UPDATE usage_log SET motorcycle_id=?, usage_date=?, distance_km=? WHERE usage_id=?',
                  [$v['motorcycle_id'], $v['usage_date'], (string) $km, $id]);
            } else {
                q('INSERT INTO usage_log (motorcycle_id, usage_date, distance_km) VALUES (?,?,?)',
                  [$v['motorcycle_id'], $v['usage_date'], (string) $km]);
            }
            set_flash('success', $rec ? 'Usage record updated.' : 'Ride logged.');
            redirect('pages/usage.php?motorcycle_id=' . $v['motorcycle_id']);
        } catch (PDOException $ex) {
            error_log($ex->getMessage());
            $err['form'] = 'Could not save the record. Please try again.';
        }
    }
}
$pageTitle = $rec ? 'Edit ride' : 'Log a ride';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head"><div><h1><?= e($pageTitle) ?></h1><p>Record how far you rode.</p></div></div>
<div class="card" style="max-width:720px">
  <?php if (isset($err['form'])): ?><div class="alert alert-danger"><?= e($err['form']) ?></div><?php endif; ?>
  <form method="post" novalidate><?= csrf_field() ?>
    <?= motorcycle_select($bikes, (int) $v['motorcycle_id'], $err['motorcycle_id'] ?? '') ?>
    <div class="form-grid">
      <div class="<?= fc($err, 'usage_date') ?>"><label for="usage_date">Date</label>
        <input type="date" id="usage_date" name="usage_date" max="<?= e(date('Y-m-d')) ?>" value="<?= e($v['usage_date']) ?>" required><?= err_html($err, 'usage_date') ?></div>
      <div class="<?= fc($err, 'distance_km') ?>"><label for="distance_km">Distance (km)</label>
        <input type="number" id="distance_km" name="distance_km" step="0.01" min="0.01" max="5000" value="<?= e($v['distance_km']) ?>" required><?= err_html($err, 'distance_km') ?></div>
    </div>
    <div class="actions"><button class="btn" type="submit"><?= $rec ? 'Save changes' : 'Log ride' ?></button>
      <a class="btn btn-ghost" href="<?= e(url('pages/usage.php')) ?>">Cancel</a></div>
  </form>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
