<?php
require_once __DIR__ . '/../includes/functions.php';
require_admin();

// Update the fuel price and save it to the price history
function apply_price(int $typeId, float $price, string $date, string $note): void
{
    q(
        'UPDATE fuel_types SET price_per_liter = ?, price_updated_on = ? WHERE fuel_type_id = ?',
        [number_format($price, 2, '.', ''), $date, $typeId]
    );

    q(
        'INSERT INTO fuel_price_history (fuel_type_id, price_per_liter, effective_date, note) VALUES (?,?,?,?)',
        [$typeId, number_format($price, 2, '.', ''), $date, $note === '' ? null : $note]
    );
}

$err = [];

if (is_post()) {
    csrf_check();

    $action = input('action');
    $date = input('effective_date');
    $note = input('note');

    if (mb_strlen($note) > 100) {
        $err[$action] = 'Note must be 100 characters or fewer.';
    }

    if (in_array($action, ['set_price', 'adjust'], true) && (!valid_date($date) || $date > date('Y-m-d'))) {
        $err[$action] = 'Enter a valid effective date that is not in the future.';
    }

    // Set the price of a fuel type
    if ($action === 'set_price' && !isset($err[$action])) {
        $typeId = (int) ($_POST['fuel_type_id'] ?? 0);
        $price = parse_number(input('price'), 0.01, 999.99, 2);

        if (!q('SELECT 1 FROM fuel_types WHERE fuel_type_id = ?', [$typeId])->fetch()) {
            $err[$action] = 'Choose a fuel type.';
        } elseif ($price === null) {
            $err[$action] = 'Price must be between 0.01 and 999.99 (2 decimals max).';
        } else {
            db()->beginTransaction();

            try {
                apply_price($typeId, $price, $date, $note);
                db()->commit();
            } catch (PDOException $ex) {
                db()->rollBack();
                error_log($ex->getMessage());

                $err[$action] = 'Could not save the price.';
            }

            if (!isset($err[$action])) {
                set_flash('success', 'Price updated. Riders now see it on the fuel pages.');
                redirect('admin/fuel_prices.php');
            }
        }

    // Apply the weekly price adjustment
    } elseif ($action === 'adjust' && !isset($err[$action])) {
        $raw = input('amount');

        if (!preg_match('/^[+-]?\d{1,3}(\.\d{1,2})?$/', $raw) || abs((float) $raw) > 100 || (float) $raw == 0.0) {
            $err[$action] = 'Enter the weekly change per liter, e.g. -1.50 or 3.50 (not zero).';
        } else {
            $delta = (float) $raw;

            $types = array_filter(get_fuel_types(), function ($t) {
                return (float) $t['price_per_liter'] > 0;
            });

            if (!$types) {
                $err[$action] = 'Set at least one price first, then use the weekly adjustment.';
            }

            foreach ($types as $t) {
                if ((float) $t['price_per_liter'] + $delta <= 0) {
                    $err[$action] = 'That change would make ' . $t['name'] . ' zero or negative.';
                }
            }

            if (!isset($err[$action])) {
                db()->beginTransaction();

                try {
                    foreach ($types as $t) {
                        apply_price(
                            (int) $t['fuel_type_id'],
                            (float) $t['price_per_liter'] + $delta,
                            $date,
                            $note !== '' ? $note : 'Weekly adjustment ' . ($delta > 0 ? '+' : '') . number_format($delta, 2)
                        );
                    }

                    db()->commit();

                    set_flash(
                        'success',
                        'Applied ' . ($delta > 0 ? '+' : '') . number_format($delta, 2) . ' per liter to ' . count($types) . ' gasoline type(s).'
                    );

                    redirect('admin/fuel_prices.php');

                } catch (PDOException $ex) {
                    db()->rollBack();
                    error_log($ex->getMessage());

                    $err[$action] = 'Could not apply the adjustment.';
                }
            }
        }

    // Add a new fuel type
    } elseif ($action === 'add_type') {
        $name = input('name');

        if ($name === '' || mb_strlen($name) > 30) {
            $err[$action] = 'Name is required (max 30 characters).';
        } elseif (q('SELECT 1 FROM fuel_types WHERE name = ?', [$name])->fetch()) {
            $err[$action] = 'That fuel type already exists.';
        } else {
            q('INSERT INTO fuel_types (name) VALUES (?)', [$name]);

            set_flash('success', 'Fuel type added. Set its price below.');
            redirect('admin/fuel_prices.php');
        }

    // Rename an existing fuel type
    } elseif ($action === 'rename') {
        $typeId = (int) ($_POST['fuel_type_id'] ?? 0);
        $name = input('name');

        if ($name === '' || mb_strlen($name) > 30) {
            $err['rename'] = 'Name is required (max 30 characters).';
        } elseif (q('SELECT 1 FROM fuel_types WHERE name = ? AND fuel_type_id <> ?', [$name, $typeId])->fetch()) {
            $err['rename'] = 'Another fuel type already uses that name.';
        } else {
            q(
                'UPDATE fuel_types SET name = ? WHERE fuel_type_id = ?',
                [$name, $typeId]
            );

            set_flash('success', 'Fuel type renamed.');
            redirect('admin/fuel_prices.php');
        }

    // Show or hide a fuel type
    } elseif ($action === 'toggle') {
        $typeId = (int) ($_POST['fuel_type_id'] ?? 0);

        q(
            'UPDATE fuel_types SET is_active = 1 - is_active WHERE fuel_type_id = ?',
            [$typeId]
        );

        set_flash('success', 'Fuel type visibility changed.');
        redirect('admin/fuel_prices.php');
    }
}

// Get the fuel types and recent price changes
$types = get_fuel_types(false);

$history = q('SELECT h.*, t.name FROM fuel_price_history h JOIN fuel_types t ON t.fuel_type_id = h.fuel_type_id
               ORDER BY h.effective_date DESC, h.price_id DESC LIMIT 20')->fetchAll();

$pageTitle = 'Fuel prices';

require __DIR__ . '/../includes/header.php';
?>

<div class="page-head">
    <div>
        <h1>Fuel prices</h1>
        <p>
            Philippine pump prices change weekly (DOE adjustments take effect on Tuesdays).
            Update them here and every rider's fuel form uses the new price immediately.
        </p>
    </div>
</div>

<!-- Current fuel prices -->
<div class="card">
    <h2>Current prices</h2>

    <?php if (isset($err['rename'])): ?>
        <div class="alert alert-danger">
            <?= e($err['rename']) ?>
        </div>
    <?php endif; ?>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Gasoline type (rename)</th>
                    <th class="right">Price / liter</th>
                    <th>Last updated</th>
                    <th>Status</th>
                    <th></th>
                </tr>
            </thead>

            <tbody>
                <?php foreach ($types as $t): ?>
                    <tr>
                        <td>
                            <form method="post" class="inline" style="display:flex;gap:6px">
                                <?= csrf_field() ?>

                                <input type="hidden" name="action" value="rename">
                                <input type="hidden" name="fuel_type_id" value="<?= (int) $t['fuel_type_id'] ?>">

                                <input type="text"
                                       name="name"
                                       maxlength="30"
                                       value="<?= e($t['name']) ?>"
                                       style="min-width:170px">

                                <button class="btn btn-light btn-sm" type="submit">
                                    Save
                                </button>
                            </form>
                        </td>

                        <td class="num">
                            <?= (float) $t['price_per_liter'] > 0 ? e(peso($t['price_per_liter'])) : '<span class="muted">Not set</span>' ?>
                        </td>

                        <td>
                            <?= $t['price_updated_on'] ? e(fmt_date($t['price_updated_on'])) : '—' ?>
                        </td>

                        <td>
                            <span class="badge <?= (int) $t['is_active'] ? 'badge-usage' : '' ?>">
                                <?= (int) $t['is_active'] ? 'Active' : 'Hidden' ?>
                            </span>
                        </td>

                        <td>
                            <form method="post" class="inline">
                                <?= csrf_field() ?>

                                <input type="hidden" name="action" value="toggle">
                                <input type="hidden" name="fuel_type_id" value="<?= (int) $t['fuel_type_id'] ?>">

                                <button class="btn btn-ghost btn-sm" type="submit">
                                    <?= (int) $t['is_active'] ? 'Hide' : 'Show' ?>
                                </button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="grid grid-2" style="margin-top:20px;align-items:start">

    <!-- Weekly adjustment -->
    <div class="card">
        <h2>Weekly adjustment</h2>

        <p class="muted small">
            Enter the DOE change per liter. It is added to every gasoline type
            that already has a price (e.g. -1.50).
        </p>

        <?php if (isset($err['adjust'])): ?>
            <div class="alert alert-danger">
                <?= e($err['adjust']) ?>
            </div>
        <?php endif; ?>

        <form method="post" novalidate>
            <?= csrf_field() ?>

            <input type="hidden" name="action" value="adjust">

            <div class="field">
                <label for="amount">Change per liter (₱)</label>

                <input type="text"
                       id="amount"
                       name="amount"
                       value="<?= e(input('amount')) ?>"
                       placeholder="-1.50">
            </div>

            <div class="field">
                <label for="adj_date">Effective date</label>

                <input type="date"
                       id="adj_date"
                       name="effective_date"
                       max="<?= e(date('Y-m-d')) ?>"
                       value="<?= e($_POST['effective_date'] ?? date('Y-m-d')) ?>">
            </div>

            <div class="field">
                <label for="adj_note">Note (optional)</label>

                <input type="text"
                       id="adj_note"
                       name="note"
                       maxlength="100"
                       placeholder="DOE advisory Nov 17–23">
            </div>

            <button class="btn" type="submit">
                Apply adjustment
            </button>
        </form>
    </div>

    <!-- Set individual fuel price -->
    <div class="card">
        <h2>Set one price</h2>

        <?php if (isset($err['set_price'])): ?>
            <div class="alert alert-danger">
                <?= e($err['set_price']) ?>
            </div>
        <?php endif; ?>

        <form method="post" novalidate>
            <?= csrf_field() ?>

            <input type="hidden" name="action" value="set_price">

            <div class="field">
                <label for="fuel_type_id">Gasoline type</label>

                <select id="fuel_type_id_admin" name="fuel_type_id">
                    <?php foreach ($types as $t): ?>
                        <option value="<?= (int) $t['fuel_type_id'] ?>">
                            <?= e($t['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="field">
                <label for="price">New price per liter (₱)</label>

                <input type="number"
                       id="price"
                       name="price"
                       step="0.01"
                       min="0.01"
                       max="999.99"
                       value="<?= e(input('price')) ?>">
            </div>

            <div class="field">
                <label for="set_date">Effective date</label>

                <input type="date"
                       id="set_date"
                       name="effective_date"
                       max="<?= e(date('Y-m-d')) ?>"
                       value="<?= e($_POST['effective_date'] ?? date('Y-m-d')) ?>">
            </div>

            <div class="field">
                <label for="set_note">Note (optional)</label>

                <input type="text"
                       id="set_note"
                       name="note"
                       maxlength="100">
            </div>

            <button class="btn" type="submit">
                Save price
            </button>
        </form>
    </div>
</div>

<!-- Add fuel type -->
<div class="card" style="margin-top:20px">
    <h2>Add a gasoline type</h2>

    <?php if (isset($err['add_type'])): ?>
        <div class="alert alert-danger">
            <?= e($err['add_type']) ?>
        </div>
    <?php endif; ?>

    <form method="post" class="filters" novalidate>
        <?= csrf_field() ?>

        <input type="hidden" name="action" value="add_type">

        <div class="field">
            <label for="name">Name</label>

            <input type="text"
                   id="name"
                   name="name"
                   maxlength="30"
                   placeholder="E10 Gasohol">
        </div>

        <button class="btn btn-light" type="submit">
            Add type
        </button>
    </form>
</div>

<!-- Price history -->
<div class="card" style="margin-top:20px">
    <h2>Price history</h2>

    <?php if (!$history): ?>
        <p class="muted">No price changes recorded yet.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Effective</th>
                        <th>Type</th>
                        <th class="right">Price / liter</th>
                        <th>Note</th>
                    </tr>
                </thead>

                <tbody>
                    <?php foreach ($history as $h): ?>
                        <tr>
                            <td>
                                <?= e(fmt_date($h['effective_date'])) ?>
                            </td>

                            <td>
                                <?= e($h['name']) ?>
                            </td>

                            <td class="num">
                                <?= e(peso($h['price_per_liter'])) ?>
                            </td>

                            <td>
                                <?= e($h['note'] ?? '') ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>