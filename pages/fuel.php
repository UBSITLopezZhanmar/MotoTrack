<?php
require_once __DIR__ . '/../includes/crud.php';
render_record_list([
    'table' => 'fuel_log', 'pk' => 'fuel_log_id', 'label' => 'Fuel record',
    'title' => 'Fuel log', 'subtitle' => 'Fill-ups used to estimate your fuel efficiency.',
    'list' => 'fuel.php', 'form' => 'fuel_form.php', 'date' => 'log_date',
    'placeholder' => 'Plate or fuel type', 'search' => ['m.license_plate', 'ft.name'],
    'join' => ' LEFT JOIN fuel_types ft ON ft.fuel_type_id = r.fuel_type_id', 'select' => ', ft.name AS fuel_type',
    'before' => function () {
        $types = get_fuel_types();
        echo '<div class="card" style="margin-bottom:16px"><h2>Current pump prices</h2><div class="grid grid-3">';
        foreach ($types as $t) {
            echo '<div><div class="muted small">' . e($t['name']) . '</div><div style="font-size:1.4rem;font-weight:700">'
               . ((float) $t['price_per_liter'] > 0 ? e(peso($t['price_per_liter'])) . '/L' : 'Not set')
               . '</div><div class="small muted">' . ($t['price_updated_on'] ? 'Updated ' . e(fmt_date($t['price_updated_on'])) : 'Waiting for admin update') . '</div></div>';
        }
        echo '</div></div>';
    },
    'sum' => ['Total spent', 'r.total_cost'],
    'sorts' => [
        'date_desc' => 'r.log_date DESC, r.fuel_log_id DESC',
        'date_asc'  => 'r.log_date ASC, r.fuel_log_id ASC',
        'cost_desc' => 'r.total_cost DESC, r.fuel_log_id DESC',
        'odo_desc'  => 'r.odometer_reading DESC, r.fuel_log_id DESC',
    ],
    'sort_labels' => ['date_desc' => 'Newest first', 'date_asc' => 'Oldest first', 'cost_desc' => 'Highest cost', 'odo_desc' => 'Highest odometer'],
    'columns' => [
        ['Date',     function ($r) { return e(fmt_date($r['log_date'])); }, 'nowrap'],
        ['Motorcycle', function ($r) { return e($r['license_plate']); }],
        ['Fuel type', function ($r) { return e($r['fuel_type'] ?? '—'); }],
        ['Odometer', function ($r) { return e(number_format((float) $r['odometer_reading'], 1)) . ' km'; }, 'num'],
        ['Liters',   function ($r) { return e(number_format((float) $r['fuel_quantity_liters'], 3)); }, 'num'],
        ['Price/L',  function ($r) { return e(peso($r['fuel_price_per_liter'])); }, 'num'],
        ['Total',    function ($r) { return e(peso($r['total_cost'])); }, 'num'],
    ],
    'csv' => [
        'Date' => function ($r) { return $r['log_date']; }, 'Plate' => function ($r) { return $r['license_plate']; },
        'Fuel type' => function ($r) { return $r['fuel_type'] ?? ''; }, 'Odometer km' => function ($r) { return $r['odometer_reading']; }, 'Liters' => function ($r) { return $r['fuel_quantity_liters']; },
        'Price per liter' => function ($r) { return $r['fuel_price_per_liter']; }, 'Total cost' => function ($r) { return $r['total_cost']; },
    ],
]);
