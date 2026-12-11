<?php
require_once __DIR__ . '/../includes/crud.php';
render_record_list([
    'table' => 'maintenance', 'pk' => 'maintenance_id', 'label' => 'Maintenance record',
    'title' => 'Maintenance', 'subtitle' => 'Services, repairs and parts, with next-due reminders.',
    'list' => 'maintenance.php', 'form' => 'maintenance_form.php', 'date' => 'maintenance_date',
    'placeholder' => 'Type or plate', 'search' => ['r.maintenance_type', 'm.license_plate'],
    'sum' => ['Total cost', 'r.cost'],
    'sorts' => [
        'date_desc' => 'r.maintenance_date DESC, r.maintenance_id DESC',
        'date_asc'  => 'r.maintenance_date ASC, r.maintenance_id ASC',
        'cost_desc' => 'r.cost DESC, r.maintenance_id DESC',
        'odo_desc'  => 'r.odometer_reading DESC, r.maintenance_id DESC',
    ],
    'sort_labels' => ['date_desc' => 'Newest first', 'date_asc' => 'Oldest first', 'cost_desc' => 'Highest cost', 'odo_desc' => 'Highest odometer'],
    'columns' => [
        ['Date',     function ($r) { return e(fmt_date($r['maintenance_date'])); }, 'nowrap'],
        ['Motorcycle', function ($r) { return e($r['license_plate']); }],
        ['Type',     function ($r) { return e($r['maintenance_type']); }],
        ['Odometer', function ($r) { return e(number_format((float) $r['odometer_reading'], 1)) . ' km'; }, 'num'],
        ['Cost',     function ($r) { return e(peso($r['cost'])); }, 'num'],
        ['Next due', function ($r) {
            $b = [];
            if ($r['next_due_date']) { $b[] = e(fmt_date($r['next_due_date'])); }
            if ($r['next_due_mileage'] !== null) { $b[] = e(number_format((float) $r['next_due_mileage'], 0)) . ' km'; }
            return $b ? implode('<br>', $b) : '—';
        }],
    ],
    'csv' => [
        'Date' => function ($r) { return $r['maintenance_date']; }, 'Plate' => function ($r) { return $r['license_plate']; },
        'Type' => function ($r) { return $r['maintenance_type']; }, 'Odometer km' => function ($r) { return $r['odometer_reading']; },
        'Cost' => function ($r) { return $r['cost']; }, 'Next due date' => function ($r) { return $r['next_due_date']; },
        'Next due km' => function ($r) { return $r['next_due_mileage']; },
    ],
]);
