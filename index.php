<?php
require_once __DIR__ . '/includes/functions.php';
if (current_user()) {
    redirect('pages/dashboard.php');
}
$pageTitle = 'Welcome';
require __DIR__ . '/includes/header.php';
?>
<section class="hero">
  <h1>Your ride. Your records.</h1>
  <p>Track maintenance, fuel and every ride.</p>
  <div class="actions">
    <a class="btn" href="<?= e(url('auth/login.php')) ?>">Log in</a>
    <a class="btn btn-light" href="<?= e(url('auth/register.php')) ?>">Sign up</a>
  </div>
</section>
<section class="grid grid-3" style="margin-top:24px">
  <div class="card feature"><h3>Maintenance reminders</h3><p class="muted">Oil-change intervals and next-due dates or mileage are checked against your odometer.</p></div>
  <div class="card feature"><h3>Fuel efficiency</h3><p class="muted">Km per liter is calculated from your fill-ups, with a warning when it drops.</p></div>
  <div class="card feature"><h3>Riding diary</h3><p class="muted">Every service, refuel and ride in one timeline, newest first.</p></div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
