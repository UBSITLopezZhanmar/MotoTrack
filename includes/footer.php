</main>
<footer class="footer">
  <div class="container">© <?= date('Y') ?> <?= e(APP_NAME) ?> · Advanced Database Systems project · University of Baguio</div>
</footer>
<dialog id="confirmDialog" class="dialog">
  <form method="dialog">
    <h3 id="confirmTitle">Are you sure?</h3>
    <p id="confirmText">This action cannot be undone.</p>
    <div class="actions">
      <button value="cancel" class="btn btn-ghost">Cancel</button>
      <button value="ok" class="btn btn-danger" id="confirmOk">Delete</button>
    </div>
  </form>
</dialog>
<script src="<?= e(url('assets/js/app.js')) ?>"></script>
</body>
</html>
