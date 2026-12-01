<div class="page-header">
  <div>
    <h1>Alumni Registry Management</h1>
    <p>Manage JHS completers and SHS graduates, account verification, directory moderation, and password resets.</p>
  </div>
  <div class="d-flex gap-2">
    <a href="<?= e(url('/admin/import')) ?>" class="btn btn-outline">Batch Importer</a>
    <a href="<?= e(url('/admin/alumni/create')) ?>" class="btn btn-primary">+ Register Graduate</a>
  </div>
</div>

<form method="get" action="<?= e(url('/admin/alumni')) ?>" class="filter-bar">
  <div class="filter-field" style="flex:2 1 220px;">
    <label>Search Name / LRN / Email</label>
    <input type="text" name="q" class="form-control" value="<?= e($filters['q'] ?? '') ?>" placeholder="Search graduate...">
  </div>
  <div class="filter-field">
    <label>Batch Year</label>
    <select name="batch_year" class="form-select">
      <option value="">All Batches</option>
      <?php foreach ($batches as $b): ?>
        <option value="<?= (int) $b['batch_year'] ?>" <?= (string) ($filters['batch_year'] ?? '') === (string) $b['batch_year'] ? 'selected' : '' ?>>
          Batch <?= (int) $b['batch_year'] ?>
        </option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="filter-field">
    <label>Exit Level</label>
    <select name="exit_level" class="form-select">
      <option value="">All Levels</option>
      <option value="JHS_Completer" <?= ($filters['exit_level'] ?? '') === 'JHS_Completer' ? 'selected' : '' ?>>JHS Completer</option>
      <option value="SHS_Graduate" <?= ($filters['exit_level'] ?? '') === 'SHS_Graduate' ? 'selected' : '' ?>>SHS Graduate</option>
    </select>
  </div>
  <div class="filter-field">
    <label>SHS Strand</label>
    <select name="shs_strand" class="form-select">
      <option value="">All Strands</option>
      <?php foreach ($strands as $st): ?>
        <option value="<?= e($st['strand_code']) ?>" <?= ($filters['shs_strand'] ?? '') === $st['strand_code'] ? 'selected' : '' ?>>
          <?= e($st['strand_code']) ?>
        </option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="filter-field">
    <label>Account Status</label>
    <select name="account_status" class="form-select">
      <option value="">All Statuses</option>
      <option value="Active" <?= ($filters['account_status'] ?? '') === 'Active' ? 'selected' : '' ?>>Active</option>
      <option value="Inactive" <?= ($filters['account_status'] ?? '') === 'Inactive' ? 'selected' : '' ?>>Inactive</option>
      <option value="Archived" <?= ($filters['account_status'] ?? '') === 'Archived' ? 'selected' : '' ?>>Archived</option>
    </select>
  </div>
  <div class="d-flex gap-1">
    <button type="submit" class="btn btn-primary">Filter</button>
    <a href="<?= e(url('/admin/alumni')) ?>" class="btn btn-outline">Reset</a>
  </div>
</form>

<div class="card">
  <div class="card-body" style="padding:0;">
    <?php if (empty($pager['items'])): ?>
      <div class="empty-state">
        <h3>No Matching Alumni Records</h3>
        <p>Add graduates manually or upload a Grade 10 / Grade 12 roster using the Batch Importer.</p>
      </div>
    <?php else: ?>
      <div class="table-responsive">
        <table class="table">
          <thead>
            <tr>
              <th>LRN</th>
              <th>Graduate Name</th>
              <th>Batch &amp; Level</th>
              <th>SHS Strand</th>
              <th>Current Tracer</th>
              <th>Directory</th>
              <th>Status</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($pager['items'] as $row): ?>
              <tr>
                <td class="mono fw-semibold"><?= e($row['lrn']) ?></td>
                <td>
                  <strong><?= e($row['full_name']) ?></strong>
                  <?php if (!empty($row['password_reset_requested'])): ?>
                    <span class="badge badge-danger">Reset Requested</span>
                  <?php endif; ?>
                  <div class="small text-muted"><?= e($row['email'] ?? 'No email registered') ?></div>
                </td>
                <td>
                  <strong><?= (int) $row['batch_year'] ?></strong>
                  <div class="small text-muted"><?= e(exit_level_label($row['exit_level'])) ?></div>
                </td>
                <td>
                  <?php if (!empty($row['shs_strand'])): ?>
                    <span class="badge badge-navy"><?= e($row['shs_strand']) ?></span>
                  <?php else: ?>
                    <span class="small text-muted">N/A (JHS)</span>
                  <?php endif; ?>
                </td>
                <td>
                  <?php if (!empty($row['latest_exit'])): ?>
                    <span class="badge badge-gold"><?= e(k12_exit_label($row['latest_exit'])) ?></span>
                  <?php else: ?>
                    <span class="badge badge-muted">Pending</span>
                  <?php endif; ?>
                </td>
                <td>
                  <span class="small"><?= e(str_replace('_', ' ', (string) $row['directory_visibility'])) ?></span>
                  <?php if (empty($row['directory_approved'])): ?>
                    <span class="badge badge-warning">Moderated</span>
                  <?php endif; ?>
                </td>
                <td>
                  <?php
                    $stBadge = match ($row['account_status']) {
                        'Active' => 'badge-success',
                        'Inactive' => 'badge-warning',
                        default => 'badge-muted',
                    };
                  ?>
                  <span class="badge <?= $stBadge ?>"><?= e($row['account_status']) ?></span>
                </td>
                <td>
                  <div class="d-flex gap-1">
                    <a href="<?= e(url('/admin/alumni/' . (int) $row['alumni_id'])) ?>" class="btn btn-sm btn-outline">View</a>
                    <a href="<?= e(url('/admin/alumni/' . (int) $row['alumni_id'] . '/edit')) ?>" class="btn btn-sm btn-primary">Edit</a>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
  <?php if (!empty($pager['items'])): ?>
    <div class="card-footer">
      <?php $baseUrl = '/admin/alumni'; require BASE_PATH . '/resources/views/components/pagination.php'; ?>
    </div>
  <?php endif; ?>
</div>
