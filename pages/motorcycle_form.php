<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/user_validation.php';
require_login();

$id   = (int) ($_GET['id'] ?? 0);
$bike = null;
if ($id) {
    $bike = get_motorcycle($id);
    if (!$bike) {
        set_flash('danger', 'Motorcycle not found or you do not have access.');
        redirect('pages/motorcycles.php');
    }
}
$me = current_user();
$v = $bike ?: [
    'user_id' => $me['user_id'], 'license_plate' => '', 'brand' => '', 'model' => '',
    'model_year' => '', 'engine_cc' => '', 'oil_interval_km' => '', 'current_mileage' => '0',
];
$err = [];

if (!$bike && !is_admin() && (int) q('SELECT COUNT(*) FROM motorcycles WHERE user_id = ?', [(int) $me['user_id']])->fetchColumn() >= 2) {
    set_flash('warning', 'You already registered two motorcycles, which is the maximum.');
    redirect('pages/motorcycles.php');
}

if (is_post()) {
    csrf_check();
    $v['license_plate']   = strtoupper(input('license_plate'));
    $v['brand']           = input('brand');
    $v['model']           = input('model');
    $v['model_year']      = input('model_year');
    $v['engine_cc']       = input('engine_cc');
    $v['oil_interval_km'] = input('oil_interval_km');
    $v['current_mileage'] = input('current_mileage');
    $ownerId = is_admin() ? (int) ($_POST['user_id'] ?? 0) : (int) ($bike['user_id'] ?? $me['user_id']);
    $v['user_id'] = $ownerId;

    if (!preg_match('/^[A-Z0-9][A-Z0-9 \-]{1,14}$/', $v['license_plate'])) {
        $err['license_plate'] = 'Plate must be 2–15 characters: letters, numbers, spaces or hyphens.';
    }
    if ($v['brand'] === '' || mb_strlen($v['brand']) > 50) { $err['brand'] = 'Brand is required (max 50 characters).'; }
    if ($v['model'] === '' || mb_strlen($v['model']) > 60) { $err['model'] = 'Model is required (max 60 characters).'; }
    if (!ctype_digit($v['model_year']) || (int) $v['model_year'] < 1980 || (int) $v['model_year'] > (int) date('Y') + 1) {
        $err['model_year'] = 'Enter a year between 1980 and ' . ((int) date('Y') + 1) . '.';
    }
    $cc = parse_number($v['engine_cc'], 1, 9999.99, 2);
    if ($cc === null) { $err['engine_cc'] = 'Engine displacement must be 1–9999.99 cc.'; }
    if (!ctype_digit($v['oil_interval_km']) || (int) $v['oil_interval_km'] < 100 || (int) $v['oil_interval_km'] > 100000) {
        $err['oil_interval_km'] = 'Oil-change interval must be a whole number from 100 to 100,000 km.';
    }
    $mileage = parse_number($v['current_mileage'], 0, 99999999.9, 1);
    if ($mileage === null) {
        $err['current_mileage'] = 'Mileage must be 0 or more with at most one decimal place.';
    } elseif ($bike) {
        $maxOdo = (float) q('SELECT GREATEST(
                    COALESCE((SELECT MAX(odometer_reading) FROM maintenance WHERE motorcycle_id = ?), 0),
                    COALESCE((SELECT MAX(odometer_reading) FROM fuel_log WHERE motorcycle_id = ?), 0))',
                    [$id, $id])->fetchColumn();
        if ($mileage < $maxOdo) {
            $err['current_mileage'] = 'Mileage cannot be lower than the highest recorded odometer (' . number_format($maxOdo, 1) . ' km).';
        }
    }
    if (!q('SELECT 1 FROM users WHERE user_id = ?', [$ownerId])->fetch()) {
        $err['user_id'] = 'Choose a valid owner.';
    } elseif ((!$bike || $ownerId !== (int) $bike['user_id'])
        && (int) q('SELECT COUNT(*) FROM motorcycles WHERE user_id = ?', [$ownerId])->fetchColumn() >= 2) {
        $err['user_id'] = 'That user already has two motorcycles (the maximum).';
    }
    if (!isset($err['license_plate'])
        && q('SELECT 1 FROM motorcycles WHERE license_plate = ? AND motorcycle_id <> ?', [$v['license_plate'], $id])->fetch()) {
        $err['license_plate'] = 'That plate number is already registered.';
    }

    if (!$err) {
        try {
            $params = [$ownerId, $v['license_plate'], $v['brand'], $v['model'], (int) $v['model_year'],
                       (string) $cc, (int) $v['oil_interval_km'], (string) $mileage];
            if ($bike) {
                q('UPDATE motorcycles SET user_id=?, license_plate=?, brand=?, model=?, model_year=?,
                          engine_cc=?, oil_interval_km=?, current_mileage=? WHERE motorcycle_id=?',
                  array_merge($params, [$id]));
                set_flash('success', 'Motorcycle updated.');
                redirect('pages/motorcycle.php?id=' . $id);
            }
            q('INSERT INTO motorcycles (user_id, license_plate, brand, model, model_year, engine_cc, oil_interval_km, current_mileage)
               VALUES (?,?,?,?,?,?,?,?)', $params);
            set_flash('success', 'Motorcycle added.');
            redirect('pages/motorcycle.php?id=' . (int) db()->lastInsertId());
        } catch (PDOException $ex) {
            error_log($ex->getMessage());
            $err['form'] = $ex->getCode() === '23000' ? 'That plate number is already registered.'
                : ($ex->getCode() === '45000' ? 'A user can register a maximum of two motorcycles.'
                : 'Could not save the motorcycle. Please try again.');
        }
    }
}
$users = is_admin() ? q('SELECT user_id, username FROM users ORDER BY username')->fetchAll() : [];
$pageTitle = $bike ? 'Edit motorcycle' : 'Add motorcycle';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head"><div><h1><?= e($pageTitle) ?></h1><p>Fields marked required must be filled in.</p></div></div>
<div class="card" style="max-width:720px">
  <?php if (isset($err['form'])): ?><div class="alert alert-danger"><?= e($err['form']) ?></div><?php endif; ?>
  <form method="post" novalidate>
    <?= csrf_field() ?>
    <?php if (is_admin()): ?>
    <div class="<?= field_class($err, 'user_id') ?>"><label for="user_id">Owner</label>
      <select id="user_id" name="user_id">
        <?php foreach ($users as $u): ?>
          <option value="<?= (int) $u['user_id'] ?>" <?= (int) $v['user_id'] === (int) $u['user_id'] ? 'selected' : '' ?>><?= e($u['username']) ?></option>
        <?php endforeach; ?>
      </select><?= field_error($err, 'user_id') ?></div>
    <?php endif; ?>
    <div class="form-grid">
      <div class="<?= field_class($err, 'license_plate') ?>"><label for="license_plate">License plate</label>
        <input type="text" id="license_plate" name="license_plate" maxlength="15" value="<?= e($v['license_plate']) ?>" required style="text-transform:uppercase"><?= field_error($err, 'license_plate') ?></div>
      <div class="<?= field_class($err, 'model_year') ?>"><label for="model_year">Model year</label>
        <input type="number" id="model_year" name="model_year" min="1980" max="<?= (int) date('Y') + 1 ?>" value="<?= e($v['model_year']) ?>" required><?= field_error($err, 'model_year') ?></div>
      <div class="<?= field_class($err, 'brand') ?>"><label for="brand">Brand</label>
        <input type="text" id="brand" name="brand" maxlength="50" value="<?= e($v['brand']) ?>" required><?= field_error($err, 'brand') ?></div>
      <div class="<?= field_class($err, 'model') ?>"><label for="model">Model</label>
        <input type="text" id="model" name="model" maxlength="60" value="<?= e($v['model']) ?>" required><?= field_error($err, 'model') ?></div>
      <div class="<?= field_class($err, 'engine_cc') ?>"><label for="engine_cc">Engine displacement (cc)</label>
        <input type="number" id="engine_cc" name="engine_cc" step="0.01" min="1" max="9999.99" value="<?= e($v['engine_cc']) ?>" required><?= field_error($err, 'engine_cc') ?></div>
      <div class="<?= field_class($err, 'oil_interval_km') ?>"><label for="oil_interval_km">Oil-change interval (km)</label>
        <input type="number" id="oil_interval_km" name="oil_interval_km" step="1" min="100" max="100000" value="<?= e($v['oil_interval_km']) ?>" required>
        <div class="hint">Typical: 1,000–3,000 km.</div><?= field_error($err, 'oil_interval_km') ?></div>
      <div class="<?= field_class($err, 'current_mileage') ?>"><label for="current_mileage">Current mileage (km)</label>
        <input type="number" id="current_mileage" name="current_mileage" step="0.1" min="0" value="<?= e($v['current_mileage']) ?>" required>
        <div class="hint">Updates automatically from maintenance and fuel odometer readings.</div><?= field_error($err, 'current_mileage') ?></div>
    </div>
    <div class="actions">
      <button class="btn" type="submit"><?= $bike ? 'Save changes' : 'Add motorcycle' ?></button>
      <a class="btn btn-ghost" href="<?= e(url('pages/motorcycles.php')) ?>">Cancel</a>
    </div>
  </form>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
