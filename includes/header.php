<?php
require_once __DIR__ . '/functions.php';
$pageTitle = $pageTitle ?? APP_NAME;
$user      = current_user();
$here      = basename($_SERVER['SCRIPT_NAME'] ?? '');
if (!function_exists('nav_link')) {
function nav_link(string $file, string $label, array $also = []): string
{
    $here = basename($_SERVER['SCRIPT_NAME'] ?? '');
    $active = ($here === basename($file) || in_array($here, $also, true)) ? ' class="active"' : '';
    $icons = ['Dashboard'=>'M3 3h7v7H3z M14 3h7v7h-7z M3 14h7v7H3z M14 14h7v7h-7z','Motorcycles'=>'M5 12a4 4 0 1 0 0 8 4 4 0 0 0 0-8 M19 12a4 4 0 1 0 0 8 4 4 0 0 0 0-8 M5 16l5-8 5 8H5 M15 16l4-10h-4','Maintenance'=>'M14 6l4 4 3-3a6 6 0 0 1-8 8l-7 7-4-4 7-7a6 6 0 0 1 8-8z','Fuel'=>'M4 21V3h10v18 M4 10h10 M14 12h3v6a2 2 0 0 0 4 0V9l-3-3 M2 21h14','Usage'=>'M3 18l6-12 6 12 6-12 M3 21h18','Diary'=>'M5 3h14v18H5z M9 7h6 M9 11h6 M9 15h4','Users'=>'M12 3a4 4 0 1 0 0 8 4 4 0 0 0 0-8 M4 21v-3a8 8 0 0 1 16 0v3','Fuel prices'=>'M12 2v20 M17 6H9a4 4 0 0 0 0 8h6a4 4 0 0 1 0 8H7'];
    $icon = '<svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="' . ($icons[$label] ?? '') . '"/></svg>';
    return '<a' . $active . ' href="' . e(url($file)) . '">' . $icon . e($label) . '</a>';
}
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pageTitle) ?> · <?= e(APP_NAME) ?></title>
<link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>?v=4"></head>
<body class="<?= $user ? 'workspace' : (in_array($here, ['login.php', 'register.php'], true) ? 'auth-screen' : 'public-screen') ?>">
<header class="topbar">
  <div class="container topbar-inner">
    <a class="brand" href="<?= e(url($user ? 'pages/dashboard.php' : 'index.php')) ?>">
      <span class="brand-mark">M</span><?= e(APP_NAME) ?>
    </a>
    <?php if ($user): ?>
    <button class="nav-toggle" id="navToggle" aria-label="Toggle menu" aria-expanded="false">☰</button>
    <nav class="nav" id="mainNav">
      <?= nav_link('pages/dashboard.php', 'Dashboard') ?>
      <?= nav_link('pages/motorcycles.php', 'Motorcycles', ['motorcycle_form.php', 'motorcycle.php']) ?>
      <?= nav_link('pages/maintenance.php', 'Maintenance', ['maintenance_form.php']) ?>
      <?= nav_link('pages/fuel.php', 'Fuel', ['fuel_form.php']) ?>
      <?= nav_link('pages/usage.php', 'Usage', ['usage_form.php']) ?>
      <?= nav_link('pages/diary.php', 'Diary') ?>
      <?php if ($user['role'] === 'admin'): ?>
        <?= nav_link('admin/users.php', 'Users', ['user_form.php', 'reset_password.php']) ?>
        <?= nav_link('admin/fuel_prices.php', 'Fuel prices') ?>
      <?php endif; ?>
      <span class="nav-sep"></span>
      <a class="nav-user<?= $here === 'profile.php' ? ' active' : '' ?>" href="<?= e(url('pages/profile.php')) ?>">
        <?= e($user['firstname']) ?><?= $user['role'] === 'admin' ? ' <span class="badge badge-accent">admin</span>' : '' ?>
      </a>
      <form method="post" action="<?= e(url('auth/logout.php')) ?>" class="inline">
        <?= csrf_field() ?>
        <button class="btn btn-ghost btn-sm" type="submit">Log out</button>
      </form>
    </nav>
    <?php endif; ?>
  </div>
</header>
<main class="container main">
<?php foreach (get_flash() as $f): ?>
  <div class="alert alert-<?= e($f['type']) ?>" role="alert"><?= e($f['msg']) ?></div>
<?php endforeach; ?>
