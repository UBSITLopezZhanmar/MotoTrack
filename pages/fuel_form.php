<?php
require_once __DIR__ . '/../includes/functions.php';
require_login();
$id  = (int) ($_GET['id'] ?? 0);
$rec = null;
if ($id) {
    $rec = get_record('fuel_log', $id);
    if (!$rec) { set_flash('danger', 'Record not found or you do not have access.'); redirect('pages/fuel.php'); }
}
$bikes = list_motorcycles();
if (!$bikes) { set_flash('warning', 'Add a motorcycle before logging fuel.'); redirect('pages/motorcycle_form.php'); }

$fuelTypes = get_fuel_types(false);
$v = $rec ?: ['motorcycle_id' => (int) ($_GET['motorcycle_id'] ?? 0), 'fuel_type_id' => 0, 'log_date' => date('Y-m-d'), 'odometer_reading' => '',
              'fuel_quantity_liters' => '', 'fuel_price_per_liter' => ''];
$err = [];

if (is_post()) {
    csrf_check();
    foreach (['log_date', 'odometer_reading', 'fuel_quantity_liters', 'fuel_price_per_liter'] as $k) { $v[$k] = input($k); }
    $v['motorcycle_id'] = (int) ($_POST['motorcycle_id'] ?? 0);
    $v['fuel_type_id']  = (int) ($_POST['fuel_type_id'] ?? 0);

    // fuel type must exist and be active (an old record may keep its original type)
    $type = null;
    foreach ($fuelTypes as $t) {
        if ((int) $t['fuel_type_id'] === $v['fuel_type_id'] && ((int) $t['is_active'] === 1 || ($rec && (int) $rec['fuel_type_id'] === $v['fuel_type_id']))) { $type = $t; }
    }
    if (!$type) { $err['fuel_type_id'] = 'Choose the type of gasoline used.'; }
    // blank price -> use today's listed price for that type
    if ($v['fuel_price_per_liter'] === '' && $type && (float) $type['price_per_liter'] > 0) {
        $v['fuel_price_per_liter'] = number_format((float) $type['price_per_liter'], 2, '.', '');
    }

    if (!($v['motorcycle_id'] && get_motorcycle($v['motorcycle_id']))) { $err['motorcycle_id'] = 'Choose one of your motorcycles.'; }
    if (!valid_date($v['log_date']) || $v['log_date'] > date('Y-m-d')) { $err['log_date'] = 'Enter a valid date that is not in the future.'; }
    $odo   = parse_number($v['odometer_reading'], 0, 99999999.9, 1);
    if ($odo === null) { $err['odometer_reading'] = 'Odometer must be 0 or more with at most one decimal place.'; }
    $liters = parse_number($v['fuel_quantity_liters'], 0.001, 99999.999, 3);
    if ($liters === null) { $err['fuel_quantity_liters'] = 'Liters must be greater than 0 (up to 3 decimals).'; }
    elseif ($liters > 40) { $err['fuel_quantity_liters'] = 'A motorcycle tank cannot take more than 40 liters — check the value.'; }
    $price = parse_number($v['fuel_price_per_liter'], 0.01, 9999.99, 2);
    if ($price === null) { $err['fuel_price_per_liter'] = 'Price must be greater than 0 (up to 2 decimals).'; }

    // Odometer must follow date order across this motorcycle's fuel logs
    if (!$err) {
        $bad = q('SELECT 1 FROM fuel_log WHERE motorcycle_id = ? AND fuel_log_id <> ? AND
                   ((log_date < ? AND odometer_reading > ?) OR (log_date > ? AND odometer_reading < ?)) LIMIT 1',
                 [$v['motorcycle_id'], $id, $v['log_date'], (string) $odo, $v['log_date'], (string) $odo])->fetch();
        if ($bad) { $err['odometer_reading'] = 'Odometer conflicts with other fuel records: it must not decrease as dates increase.'; }
    }

    if (!$err) {
        $total = round($liters * $price, 2);
        try {
            $params = [$v['motorcycle_id'], $v['fuel_type_id'], $v['log_date'], (string) $odo, (string) $liters, (string) $price, (string) $total];
            if ($rec) {
                q('UPDATE fuel_log SET motorcycle_id=?, fuel_type_id=?, log_date=?, odometer_reading=?, fuel_quantity_liters=?, fuel_price_per_liter=?, total_cost=?
                    WHERE fuel_log_id=?', array_merge($params, [$id]));
            } else {
                q('INSERT INTO fuel_log (motorcycle_id, fuel_type_id, log_date, odometer_reading, fuel_quantity_liters, fuel_price_per_liter, total_cost)
                   VALUES (?,?,?,?,?,?,?)', $params);
            }
            sync_mileage($v['motorcycle_id'], $odo);
            set_flash('success', $rec ? 'Fuel record updated.' : 'Fuel record added.');
            redirect('pages/fuel.php?motorcycle_id=' . $v['motorcycle_id']);
        } catch (PDOException $ex) {
            error_log($ex->getMessage());
            $err['form'] = 'Could not save the record. Please check your values and try again.';
        }
    }
}
$pageTitle = $rec ? 'Edit fuel record' : 'Add fuel record';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head"><div><h1><?= e($pageTitle) ?></h1><p>For accurate km/L, fill the tank fully each time and log the odometer at the pump.</p></div></div>
<div class="card" style="max-width:720px">
  <?php if (isset($err['form'])): ?><div class="alert alert-danger"><?= e($err['form']) ?></div><?php endif; ?>
  <form method="post" novalidate><?= csrf_field() ?>
    <?= motorcycle_select($bikes, (int) $v['motorcycle_id'], $err['motorcycle_id'] ?? '') ?>
    <div class="form-grid">
      <div class="<?= fc($err, 'fuel_type_id') ?>"><label for="fuel_type_id">Gasoline type</label>
        <select id="fuel_type_id" name="fuel_type_id" required><option value="">Select…</option>
          <?php foreach ($fuelTypes as $t): if (!(int) $t['is_active'] && (int) $t['fuel_type_id'] !== (int) $v['fuel_type_id']) { continue; } ?>
            <option value="<?= (int) $t['fuel_type_id'] ?>" data-price="<?= e(number_format((float) $t['price_per_liter'], 2, '.', '')) ?>" <?= (int) $v['fuel_type_id'] === (int) $t['fuel_type_id'] ? 'selected' : '' ?>><?= e($t['name']) ?><?= (float) $t['price_per_liter'] > 0 ? ' — ' . e(peso($t['price_per_liter'])) . '/L today' : '' ?></option>
          <?php endforeach; ?></select>
        <div class="hint">The price below fills in from today's listed price for this type.</div><?= err_html($err, 'fuel_type_id') ?></div>
      <div class="<?= fc($err, 'log_date') ?>"><label for="log_date">Refuel date</label>
        <input type="date" id="log_date" name="log_date" max="<?= e(date('Y-m-d')) ?>" value="<?= e($v['log_date']) ?>" required><?= err_html($err, 'log_date') ?></div>
      <div class="<?= fc($err, 'odometer_reading') ?>"><label for="odometer_reading">Odometer (km)</label>
        <input type="number" id="odometer_reading" name="odometer_reading" step="0.1" min="0" value="<?= e($v['odometer_reading']) ?>" required><?= err_html($err, 'odometer_reading') ?></div>
      <div class="<?= fc($err, 'fuel_quantity_liters') ?>"><label for="fuel_quantity_liters">Fuel quantity (liters)</label>
        <input type="number" id="fuel_quantity_liters" name="fuel_quantity_liters" step="0.001" min="0.001" max="40" value="<?= e($v['fuel_quantity_liters']) ?>" required><?= err_html($err, 'fuel_quantity_liters') ?></div>
      <div class="<?= fc($err, 'fuel_price_per_liter') ?>"><label for="fuel_price_per_liter">Price per liter (₱)</label>
        <input type="number" id="fuel_price_per_liter" name="fuel_price_per_liter" step="0.01" min="0.01" value="<?= e($v['fuel_price_per_liter']) ?>" data-keep="<?= $rec ? '1' : '' ?>" required>
        <div class="hint">Edit it if the station charged a different price.</div><?= err_html($err, 'fuel_price_per_liter') ?></div>
    </div>
    <p>Total cost: <strong id="total_preview">₱0.00</strong> <span class="muted small">(calculated automatically)</span></p>
    <div class="actions"><button class="btn" type="submit"><?= $rec ? 'Save changes' : 'Add record' ?></button>
      <a class="btn btn-ghost" href="<?= e(url('pages/fuel.php')) ?>">Cancel</a></div>
  </form>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
