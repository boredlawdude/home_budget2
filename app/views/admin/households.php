<?php require APP_ROOT . '/app/views/layouts/header.php'; ?>

<div class="d-flex justify-content-between align-items-center mb-3">
  <h1 class="h4 mb-0">Provision Household</h1>
</div>

<div class="row g-4">
  <div class="col-12 col-xl-7">
    <div class="card shadow-sm">
      <div class="card-body">
        <form method="post" action="<?= BASE_PATH ?>/index.php?page=admin_households_provision">
          <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">

          <div class="mb-3">
            <label class="form-label fw-semibold">Household Key</label>
            <input class="form-control" type="text" name="tenant_key" required
                   placeholder="example: smith"
                   value="<?= h((string)($form['tenant_key'] ?? '')) ?>">
            <div class="form-text">Used for DB and URL. Allowed: letters, numbers, underscore, dash.</div>
          </div>

          <div class="row g-3">
            <div class="col-md-4">
              <label class="form-label fw-semibold">DB Admin User</label>
              <input class="form-control" type="text" name="db_admin_user" required
                     value="<?= h((string)($form['db_admin_user'] ?? 'root')) ?>">
            </div>
            <div class="col-md-4">
              <label class="form-label fw-semibold">DB Admin Password</label>
              <input class="form-control" type="password" name="db_admin_pass" required autocomplete="off">
            </div>
            <div class="col-md-4">
              <label class="form-label fw-semibold">MySQL Host</label>
              <input class="form-control" type="text" name="mysql_host" required
                     value="<?= h((string)($form['mysql_host'] ?? '127.0.0.1')) ?>">
            </div>
          </div>

          <div class="mt-4 d-flex gap-2">
            <button type="submit" class="btn btn-success">
              <i class="bi bi-plus-circle me-1"></i> Provision Household
            </button>
            <a href="<?= BASE_PATH ?>/index.php?page=admin_users" class="btn btn-outline-secondary">Back to Users</a>
          </div>
        </form>
      </div>
    </div>
  </div>

  <div class="col-12 col-xl-5">
    <div class="card shadow-sm h-100">
      <div class="card-body">
        <h2 class="h6 mb-3">How It Works</h2>
        <ol class="mb-0">
          <li>Creates an isolated household database.</li>
          <li>Applies schema and grants runtime app DB permissions.</li>
          <li>Open the household URL and create first admin via <code>/seed_admin.php</code>.</li>
        </ol>
      </div>
    </div>
  </div>
</div>

<?php if (is_array($result ?? null)): ?>
  <div class="card shadow-sm mt-4 border-<?= !empty($result['ok']) ? 'success' : 'danger' ?>">
    <div class="card-body">
      <h2 class="h5 mb-3"><?= h((string)($result['title'] ?? 'Result')) ?></h2>

      <?php foreach ((array)($result['messages'] ?? []) as $msg): ?>
        <div class="alert alert-<?= !empty($result['ok']) ? 'success' : 'danger' ?> py-2 mb-2"><?= h((string)$msg) ?></div>
      <?php endforeach; ?>

      <?php if (!empty($result['ok']) && !empty($result['tenant_url'])): ?>
        <div class="alert alert-info py-2 mb-3">
          <div><strong>Household URL:</strong> <a href="<?= h((string)$result['tenant_url']) ?>" target="_blank" rel="noopener"><?= h((string)$result['tenant_url']) ?></a></div>
          <div><strong>Create Admin:</strong> <a href="<?= h((string)$result['tenant_url']) ?>/seed_admin.php" target="_blank" rel="noopener"><?= h((string)$result['tenant_url']) ?>/seed_admin.php</a></div>
        </div>
      <?php endif; ?>

      <?php if (!empty($result['output']) && is_array($result['output'])): ?>
        <label class="form-label fw-semibold">Command Output</label>
        <pre class="bg-dark text-light p-3 rounded small mb-0" style="max-height: 360px; overflow: auto;"><?= h(implode("\n", $result['output'])) ?></pre>
      <?php endif; ?>
    </div>
  </div>
<?php endif; ?>

<?php require APP_ROOT . '/app/views/layouts/footer.php'; ?>
