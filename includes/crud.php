
<?php

/**
 * Shared record list for Maintenance, Fuel and Usage.
 */

require_once __DIR__ . '/functions.php';

function render_record_list(array $c): void
{
    require_login();

    $c['select'] = $c['select'] ?? '';
    $self = $c['list'];

    // DELETE RECORD

    if (is_post()) {
        csrf_check();

        $rec = get_record(
            $c['table'],
            (int) ($_POST['id'] ?? 0)
        );

        if ($rec) {
            q(
                "DELETE FROM {$c['table']} WHERE {$c['pk']} = ?",
                [(int) $rec[$c['pk']]]
            );

            set_flash('success', $c['label'] . ' deleted.');
        } else {
            set_flash('danger', 'Record not found or access denied.');
        }

        redirect(
            'pages/' . $self . '?' .
            http_build_query(
                array_diff_key($_GET, ['page' => 1])
            )
        );
    }

    // FILTERS

    $mid = (int) ($_GET['motorcycle_id'] ?? 0);
    $search = trim((string) ($_GET['q'] ?? ''));
    $from = (string) ($_GET['from'] ?? '');
    $to = (string) ($_GET['to'] ?? '');
    $sort = (string) ($_GET['sort'] ?? 'date_desc');

    if (!isset($c['sorts'][$sort])) {
        $sort = 'date_desc';
    }

    if ($from !== '' && !valid_date($from)) {
        $from = '';
    }

    if ($to !== '' && !valid_date($to)) {
        $to = '';
    }

    $where = [];
    $p = [];

    if (!is_admin()) {
        $where[] = 'm.user_id = ?';
        $p[] = (int) current_user()['user_id'];
    }

    if ($mid) {
        $where[] = 'r.motorcycle_id = ?';
        $p[] = $mid;
    }

    if ($from !== '') {
        $where[] = "r.{$c['date']} >= ?";
        $p[] = $from;
    }

    if ($to !== '') {
        $where[] = "r.{$c['date']} <= ?";
        $p[] = $to;
    }

    if ($search !== '') {
        $like = '%' . addcslashes($search, '%_\\') . '%';
        $parts = [];

        foreach ($c['search'] as $col) {
            $parts[] = "$col LIKE ?";
            $p[] = $like;
        }

        $where[] = '(' . implode(' OR ', $parts) . ')';
    }

    $from_sql = "
        FROM {$c['table']} r
        JOIN motorcycles m
            ON m.motorcycle_id = r.motorcycle_id
        JOIN users u
            ON u.user_id = m.user_id
    " . ($c['join'] ?? '') .
        ($where ? ' WHERE ' . implode(' AND ', $where) : '');

    // CSV EXPORT

    if (($_GET['export'] ?? '') === 'csv') {

        $rows = q(
            "SELECT r.*, m.license_plate,
                    u.username AS owner{$c['select']}
             $from_sql
             ORDER BY {$c['sorts'][$sort]}",
            $p
        )->fetchAll();

        header('Content-Type: text/csv; charset=utf-8');

        header(
            'Content-Disposition: attachment; filename="' .
            $c['table'] . '_' . date('Ymd') . '.csv"'
        );

        $out = fopen('php://output', 'w');

        fwrite($out, "\xEF\xBB\xBF");

        fputcsv($out, array_keys($c['csv']));

        foreach ($rows as $r) {
            $line = [];

            foreach ($c['csv'] as $fn) {
                $val = (string) $fn($r);

                $line[] = preg_match('/^[=+\-@]/', $val)
                    ? "'" . $val
                    : $val;
            }

            fputcsv($out, $line);
        }

        fclose($out);
        exit;
    }

    // RECORDS AND PAGINATION

    $total = (int) q(
        "SELECT COUNT(*) $from_sql",
        $p
    )->fetchColumn();

    $pages = max(1, (int) ceil($total / PER_PAGE));

    $page = min(
        max(1, (int) ($_GET['page'] ?? 1)),
        $pages
    );

    $rows = q(
        "SELECT r.*, m.license_plate,
                u.username AS owner{$c['select']}
         $from_sql
         ORDER BY {$c['sorts'][$sort]}
         LIMIT ? OFFSET ?",
        array_merge(
            $p,
            [PER_PAGE, ($page - 1) * PER_PAGE]
        )
    )->fetchAll();

    // TOTAL AMOUNT

    $sumVal = null;

    if (!empty($c['sum'])) {
        $sumVal = q(
            "SELECT COALESCE(SUM({$c['sum'][1]}), 0)
             $from_sql",
            $p
        )->fetchColumn();
    }

    $bikes = list_motorcycles();

    $qs = function (array $extra = []) {
        return http_build_query(
            array_filter(
                array_merge($_GET, $extra),
                function ($x) {
                    return $x !== '' && $x !== null;
                }
            )
        );
    };

    $pageTitle = $c['title'];

    require __DIR__ . '/header.php';
    ?>

    <!-- PAGE HEADER -->

    <div class="page-head">

        <div>
            <h1><?= e($c['title']) ?></h1>
        </div>

        <div class="actions" style="margin:0">

            <?php if ($total): ?>

                <a class="btn btn-light"
                   href="<?= e(url(
                       'pages/' . $self . '?' .
                       $qs(['export' => 'csv'])
                   )) ?>">
                    Export CSV
                </a>

            <?php endif; ?>

            <?php if ($bikes): ?>

                <a class="btn"
                   href="<?= e(url(
                       'pages/' . $c['form'] .
                       ($mid ? '?motorcycle_id=' . $mid : '')
                   )) ?>">
                    + Add
                </a>

            <?php else: ?>

                <a class="btn"
                   href="<?= e(url('pages/motorcycle_form.php')) ?>">
                    + Add motorcycle
                </a>

            <?php endif; ?>

        </div>

    </div>

    <?php
    if (!empty($c['before'])) {
        $c['before']();
    }
    ?>

    <?php if (!$bikes): ?>

        <!-- NO MOTORCYCLES -->

        <div class="card empty">
            <h2>No motorcycles registered</h2>
        </div>

    <?php else: ?>

        <!-- FILTERS -->

        <form class="filters" method="get">

            <div class="field">

                <label for="motorcycle_id">
                    Motorcycle
                </label>

                <select id="motorcycle_id"
                        name="motorcycle_id">

                    <option value="">All</option>

                    <?php foreach ($bikes as $b): ?>

                        <option
                            value="<?= (int) $b['motorcycle_id'] ?>"
                            <?= $mid === (int) $b['motorcycle_id']
                                ? 'selected' : '' ?>>

                            <?= e($b['license_plate']) ?>

                        </option>

                    <?php endforeach; ?>

                </select>

            </div>

            <div class="field">

                <label for="q">Search</label>

                <input type="text"
                       id="q"
                       name="q"
                       value="<?= e($search) ?>"
                       placeholder="<?= e($c['placeholder']) ?>">

            </div>

            <div class="field">

                <label for="from">From</label>

                <input type="date"
                       id="from"
                       name="from"
                       value="<?= e($from) ?>">

            </div>

            <div class="field">

                <label for="to">To</label>

                <input type="date"
                       id="to"
                       name="to"
                       value="<?= e($to) ?>">

            </div>

            <div class="field">

                <label for="sort">Sort by</label>

                <select id="sort" name="sort">

                    <?php foreach ($c['sorts'] as $k => $_): ?>

                        <option
                            value="<?= e($k) ?>"
                            <?= $sort === $k ? 'selected' : '' ?>>

                            <?= e($c['sort_labels'][$k]) ?>

                        </option>

                    <?php endforeach; ?>

                </select>

            </div>

            <button class="btn btn-light" type="submit">
                Apply
            </button>

            <a class="btn btn-ghost"
               href="<?= e(url('pages/' . $self)) ?>">
                Reset
            </a>

        </form>

        <?php if (!$rows): ?>

            <!-- EMPTY RECORDS -->

            <div class="card empty">

                <h2>
                    <?= ($mid || $search !== '' ||
                         $from !== '' || $to !== '')
                        ? 'No matching records'
                        : 'No records found' ?>
                </h2>

            </div>

        <?php else: ?>

            <!-- RECORD TABLE -->

            <div class="card">

                <div class="table-wrap">

                    <table>

                        <thead>

                            <tr>

                                <?php foreach ($c['columns'] as $col): ?>

                                    <th class="<?= e($col[2] ?? '') ?>">
                                        <?= e($col[0]) ?>
                                    </th>

                                <?php endforeach; ?>

                                <?php if (is_admin()): ?>
                                    <th>Owner</th>
                                <?php endif; ?>

                                <th>Actions</th>

                            </tr>

                        </thead>

                        <tbody>

                            <?php foreach ($rows as $r): ?>

                                <tr>

                                    <?php foreach ($c['columns'] as $col): ?>

                                        <td class="<?= e($col[2] ?? '') ?>">
                                            <?= $col[1]($r) ?>
                                        </td>

                                    <?php endforeach; ?>

                                    <?php if (is_admin()): ?>

                                        <td>
                                            <?= e($r['owner']) ?>
                                        </td>

                                    <?php endif; ?>

                                    <td>

                                        <div class="row-actions">

                                            <a class="btn btn-light btn-sm"
                                               href="<?= e(url(
                                                   'pages/' .
                                                   $c['form'] .
                                                   '?id=' .
                                                   $r[$c['pk']]
                                               )) ?>">
                                                Edit
                                            </a>

                                            <form
                                                method="post"
                                                action="<?= e(url(
                                                    'pages/' . $self .
                                                    '?' . $qs(['export' => ''])
                                                )) ?>"
                                                class="inline"
                                                data-confirm="Delete this <?= e(strtolower($c['label'])) ?>? This cannot be undone.">

                                                <?= csrf_field() ?>

                                                <input
                                                    type="hidden"
                                                    name="id"
                                                    value="<?= (int) $r[$c['pk']] ?>">

                                                <button
                                                    class="btn btn-ghost btn-sm"
                                                    type="submit">
                                                    Delete
                                                </button>

                                            </form>

                                        </div>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>

                <!-- RECORD SUMMARY -->

                <p class="small muted"
                   style="margin:12px 0 0">

                    <?= e(number_format($total)) ?>
                    record<?= $total === 1 ? '' : 's' ?>

                    <?php if ($sumVal !== null): ?>

                        · <?= e($c['sum'][0]) ?>:

                        <strong>
                            <?= e(peso($sumVal)) ?>
                        </strong>

                    <?php endif; ?>

                </p>

            </div>

            <!-- PAGINATION -->

            <?php if ($pages > 1): ?>

                <nav class="pagination"
                     aria-label="Pagination">

                    <?php if ($page > 1): ?>

                        <a href="?<?= e($qs([
                            'page' => $page - 1
                        ])) ?>">
                            ‹ Prev
                        </a>

                    <?php endif; ?>

                    <?php for (
                        $i = max(1, $page - 2);
                        $i <= min($pages, $page + 2);
                        $i++
                    ): ?>

                        <?php if ($i === $page): ?>

                            <span class="current">
                                <?= $i ?>
                            </span>

                        <?php else: ?>

                            <a href="?<?= e($qs([
                                'page' => $i
                            ])) ?>">
                                <?= $i ?>
                            </a>

                        <?php endif; ?>

                    <?php endfor; ?>

                    <?php if ($page < $pages): ?>

                        <a href="?<?= e($qs([
                            'page' => $page + 1
                        ])) ?>">
                            Next ›
                        </a>

                    <?php endif; ?>

                </nav>

            <?php endif; ?>

        <?php endif; ?>

    <?php endif; ?>

    <?php

    require __DIR__ . '/footer.php';
}
