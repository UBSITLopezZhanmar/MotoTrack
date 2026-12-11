<?php
require_once __DIR__ . '/../includes/functions.php';
require_login();
$id  = (int) ($_GET['id'] ?? 0);
$rec = null;
if ($id) {
    $rec = get_record('maintenance', $id);
    if (!$rec) { set_flash('danger', 'Record not found or you do not have access.'); redirect('pages/maintenance.php'); }
}
$bikes = list_motorcycles();
if (!$bikes) { set_flash('warning', 'Add a motorcycle before logging maintenance.'); redirect('pages/motorcycle_form.php'); }

$v = $rec ?: ['motorcycle_id' => (int) ($_GET['motorcycle_id'] ?? 0), 'maintenance_type' => '', 'maintenance_date' => date('Y-m-d'),
              'odometer_reading' => '', 'cost' => '0.00', 'next_due_date' => '', 'next_due_mileage' => ''];
$v['next_due_date'] = $v['next_due_date'] ?? '';
$v['next_due_mileage'] = $v['next_due_mileage'] ?? '';
$err = [];

if (is_post()) {
    csrf_check();
    foreach (['maintenance_type', 'maintenance_date', 'odometer_reading', 'cost', 'next_due_date', 'next_due_mileage'] as $k) { $v[$k] = input($k); }
    $v['motorcycle_id'] = (int) ($_POST['motorcycle_id'] ?? 0);

    $bike = $v['motorcycle_id'] ? get_motorcycle($v['motorcycle_id']) : null;
    if (!$bike) { $err['motorcycle_id'] = 'Choose one of your motorcycles.'; }
    if ($v['maintenance_type'] === '' || mb_strlen($v['maintenance_type']) > 50) { $err['maintenance_type'] = 'Type is required (max 50 characters).'; }
    if (!valid_date($v['maintenance_date']) || $v['maintenance_date'] > date('Y-m-d')) { $err['maintenance_date'] = 'Enter a valid date that is not in the future.'; }
    $odo  = parse_number($v['odometer_reading'], 0, 99999999.9, 1);
    if ($odo === null) { $err['odometer_reading'] = 'Odometer must be 0 or more with at most one decimal place.'; }
    $cost = parse_number($v['cost'], 0, 99999999.99, 2);
    if ($cost === null) { $err['cost'] = 'Cost must be 0 or more with at most two decimal places.'; }
    if ($v['next_due_date'] !== '') {
        if (!valid_date($v['next_due_date'])) { $err['next_due_date'] = 'Enter a valid date.'; }
        elseif (!isset($err['maintenance_date']) && $v['next_due_date'] <= $v['maintenance_date']) { $err['next_due_date'] = 'Next due date must be after the service date.'; }
    }
    $nextKm = null;
    if ($v['next_due_mileage'] !== '') {
        $nextKm = parse_number($v['next_due_mileage'], 0, 99999999.9, 1);
        if ($nextKm === null) { $err['next_due_mileage'] = 'Enter a valid mileage (one decimal max).'; }
        elseif ($odo !== null && $nextKm <= $odo) { $err['next_due_mileage'] = 'Next due mileage must be higher than the odometer reading.'; }
    }

    if (!$err) {
        try {
            $params = [$v['motorcycle_id'], $v['maintenance_type'], $v['maintenance_date'], (string) $odo, (string) $cost,
                       $v['next_due_date'] === '' ? null : $v['next_due_date'], $nextKm === null ? null : (string) $nextKm];
            if ($rec) {
                q('UPDATE maintenance SET motorcycle_id=?, maintenance_type=?, maintenance_date=?, odometer_reading=?, cost=?,
                          next_due_date=?, next_due_mileage=? WHERE maintenance_id=?', array_merge($params, [$id]));
            } else {
                q('INSERT INTO maintenance (motorcycle_id, maintenance_type, maintenance_date, odometer_reading, cost, next_due_date, next_due_mileage)
                   VALUES (?,?,?,?,?,?,?)', $params);
            }
            sync_mileage($v['motorcycle_id'], $odo);
            set_flash('success', $rec ? 'Maintenance record updated.' : 'Maintenance record added.');
            redirect('pages/maintenance.php?motorcycle_id=' . $v['motorcycle_id']);
        } catch (PDOException $ex) {
            error_log($ex->getMessage());
            $err['form'] = 'Could not save the record. Please check your values and try again.';
        }
    }
}
$pageTitle = $rec ? 'Edit maintenance' : 'Add maintenance';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head"><div><h1><?= e($pageTitle) ?></h1><p>Optionally set when the next service is due.</p></div></div>
<div class="card" style="max-width:720px">
  <?php if (isset($err['form'])): ?><div class="alert alert-danger"><?= e($err['form']) ?></div><?php endif; ?>
  <form method="post" novalidate><?= csrf_field() ?>
    <?= motorcycle_select($bikes, (int) $v['motorcycle_id'], $err['motorcycle_id'] ?? '') ?>
    <div class="form-grid">
      <div class="<?= fc($err, 'maintenance_type') ?>"><label for="maintenance_type">Maintenance type</label>
        <input type="text" id="maintenance_type" name="maintenance_type" maxlength="50" list="types" value="<?= e($v['maintenance_type']) ?>" required>
        <datalist id="types"><?php foreach (MAINTENANCE_TYPES as $t): ?><option value="<?= e($t) ?>"><?php endforeach; ?></datalist>
        <div class="hint">Pick a suggestion or type your own. “Oil Change” powers oil reminders.</div><?= err_html($err, 'maintenance_type') ?></div>
      <div class="<?= fc($err, 'maintenance_date') ?>"><label for="maintenance_date">Service date</label>
        <input type="date" id="maintenance_date" name="maintenance_date" max="<?= e(date('Y-m-d')) ?>" value="<?= e($v['maintenance_date']) ?>" required><?= err_html($err, 'maintenance_date') ?></div>
      <div class="<?= fc($err, 'odometer_reading') ?>"><label for="odometer_reading">Odometer (km)</label>
        <input type="number" id="odometer_reading" name="odometer_reading" step="0.1" min="0" value="<?= e($v['odometer_reading']) ?>" required><?= err_html($err, 'odometer_reading') ?></div>
      <div class="<?= fc($err, 'cost') ?>"><label for="cost">Cost (₱)</label>
        <input type="number" id="cost" name="cost" step="0.01" min="0" value="<?= e($v['cost']) ?>" required><?= err_html($err, 'cost') ?></div>
      <div class="<?= fc($err, 'next_due_date') ?>"><label for="next_due_date">Next due date <span class="muted">(optional)</span></label>
        <input type="date" id="next_due_date" name="next_due_date" value="<?= e($v['next_due_date']) ?>"><?= err_html($err, 'next_due_date') ?></div>
      <div class="<?= fc($err, 'next_due_mileage') ?>"><label for="next_due_mileage">Next due mileage (km) <span class="muted">(optional)</span></label>
        <input type="number" id="next_due_mileage" name="next_due_mileage" step="0.1" min="0" value="<?= e($v['next_due_mileage']) ?>"><?= err_html($err, 'next_due_mileage') ?></div>
    </div>
    <div class="actions"><button class="btn" type="submit"><?= $rec ? 'Save changes' : 'Add record' ?></button>
      <a class="btn btn-ghost" href="<?= e(url('pages/maintenance.php')) ?>">Cancel</a></div>
  </form>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
