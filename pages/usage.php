<?php
require_once __DIR__ . '/../includes/crud.php';
render_record_list([
    'table' => 'usage_log', 'pk' => 'usage_id', 'label' => 'Usage record',
    'title' => 'Usage log', 'subtitle' => 'Distance you rode, day by day.',
    'list' => 'usage.php', 'form' => 'usage_form.php', 'date' => 'usage_date',
    'placeholder' => 'Plate', 'search' => ['m.license_plate'],
    'sorts' => [
        'date_desc' => 'r.usage_date DESC, r.usage_id DESC',
        'date_asc'  => 'r.usage_date ASC, r.usage_id ASC',
        'dist_desc' => 'r.distance_km DESC, r.usage_id DESC',
    ],
    'sort_labels' => ['date_desc' => 'Newest first', 'date_asc' => 'Oldest first', 'dist_desc' => 'Longest ride'],
    'columns' => [
        ['Date',     function ($r) { return e(fmt_date($r['usage_date'])); }, 'nowrap'],
        ['Motorcycle', function ($r) { return e($r['license_plate']); }],
        ['Distance', function ($r) { return e(number_format((float) $r['distance_km'], 2)) . ' km'; }, 'num'],
    ],
    'csv' => [
        'Date' => function ($r) { return $r['usage_date']; }, 'Plate' => function ($r) { return $r['license_plate']; },
        'Distance km' => function ($r) { return $r['distance_km']; },
    ],
]);
