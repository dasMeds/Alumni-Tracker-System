<div class="page-header">
  <div>
    <h1>Security &amp; System Audit Logs</h1>
    <p>Chronological record of logins, batch imports, registry modifications, tracer submissions, exports, and backups.</p>
  </div>
</div>

<form method="get" action="<?= e(url('/admin/audit-logs')) ?>" class="filter-bar">
  <div class="filter-field" style="flex:2 1 220px;">
    <label>Search Actor / Action / Details</label>
    <input type="text" name="q" class="form-control" value="<?= e($filters['q'] ?? '') ?>" placeholder="e.g. LOGIN_SUCCESS, BATCH_IMPORT...">
  </div>
  <div class="filter-field">
    <label>Actor Type</label>
    <select name="actor_type" class="form-select">
      <option value="">All Actors</option>
      <option value="user" <?= ($filters['actor_type'] ?? '') === 'user' ? 'selected' : '' ?>>Staff (Admin / Coordinator)</option>
      <option value="alumni" <?= ($filters['actor_type'] ?? '') === 'alumni' ? 'selected' : '' ?>>Alumni / Graduate</option>
      <option value="system" <?= ($filters['actor_type'] ?? '') === 'system' ? 'selected' : '' ?>>System</option>
    </select>
  </div>
  <div class="d-flex gap-1">
    <button type="submit" class="btn btn-primary">Filter</button>
    <a href="<?= e(url('/admin/audit-logs')) ?>" class="btn btn-outline">Reset</a>
  </div>
</form>

<div class="card">
  <div class="card-body" style="padding:0;">
    <?php if (empty($pager['items'])): ?>
      <div class="empty-state">
        <h3>No Audit Events Match Filter</h3>
      </div>
    <?php else: ?>
      <div class="table-responsive">
        <table class="table">
          <thead>
            <tr>
              <th>Timestamp</th>
              <th>Actor</th>
              <th>Module</th>
              <th>Action</th>
              <th>Affected Record</th>
              <th>Details</th>
              <th>IP</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($pager['items'] as $log): ?>
              <tr>
                <td class="small mono"><?= e($log['created_at']) ?></td>
                <td>
                  <strong><?= e($log['actor_name'] ?? 'System') ?></strong>
                  <div class="small text-muted"><?= e($log['actor_type']) ?></div>
                </td>
                <td><span class="badge badge-muted"><?= e($log['module']) ?></span></td>
                <td><span class="badge badge-navy mono"><?= e($log['action_type']) ?></span></td>
                <td class="mono small"><?= e($log['affected_record'] ?? '—') ?></td>
                <td class="small"><?= e($log['details'] ?? '') ?></td>
                <td class="mono small text-muted"><?= e($log['ip_address'] ?? '') ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
  <?php if (!empty($pager['items'])): ?>
    <div class="card-footer">
      <?php $baseUrl = '/admin/audit-logs'; require BASE_PATH . '/resources/views/components/pagination.php'; ?>
    </div>
  <?php endif; ?>
</div>
