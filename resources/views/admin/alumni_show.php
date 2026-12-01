<div class="page-header">
  <div>
    <h1><?= e($alumnus['full_name']) ?></h1>
    <p>
      LRN: <strong class="mono"><?= e($alumnus['lrn']) ?></strong> &bull;
      Batch <?= (int) $alumnus['batch_year'] ?> &bull;
      <?= e(exit_level_label($alumnus['exit_level'])) ?>
      <?= !empty($alumnus['shs_strand']) ? ' (' . e($alumnus['shs_strand']) . ')' : '' ?>
    </p>
  </div>
  <div class="d-flex gap-2 flex-wrap">
    <a href="<?= e(url('/reports/alumni/' . (int) $alumnus['alumni_id'] . '?print=1')) ?>" target="_blank" class="btn btn-outline">Print Individual Record</a>
    <a href="<?= e(url('/admin/alumni/' . (int) $alumnus['alumni_id'] . '/edit')) ?>" class="btn btn-primary">Edit Graduate</a>
  </div>
</div>

<?php if (!empty($alumnus['password_reset_requested'])): ?>
  <div class="alert alert-warning">
    <div>
      <strong>Password Recovery Requested</strong> on <?= e((string) $alumnus['password_reset_requested_at']) ?> —
      <?= e($alumnus['password_reset_note'] ?? 'Graduate requested administrator assistance.') ?>
    </div>
  </div>
<?php endif; ?>

<div class="grid-2">
  <div class="card">
    <div class="card-header">
      <h2>Graduate Profile Summary</h2>
      <span class="badge badge-navy"><?= (int) $completionPercent ?>% Complete</span>
    </div>
    <div class="card-body">
      <div class="d-flex align-center gap-3 mb-3">
        <img src="<?= e(url('/files/avatar/' . (int) $alumnus['alumni_id'])) ?>" alt="Avatar" class="alumni-avatar-lg">
        <div>
          <h3 style="margin-bottom:0.2rem;"><?= e($alumnus['full_name']) ?></h3>
          <div class="small text-muted"><?= e($alumnus['current_occupation_or_school'] ?: 'No occupation/school headline provided') ?></div>
          <div class="mt-1 d-flex gap-1 flex-wrap">
            <span class="badge badge-success"><?= e($alumnus['account_status']) ?></span>
            <span class="badge badge-muted">Visibility: <?= e($alumnus['directory_visibility']) ?></span>
          </div>
        </div>
      </div>

      <dl class="review-dl">
        <dt>Email</dt><dd><?= e($alumnus['email'] ?: '—') ?></dd>
        <dt>Contact Number</dt><dd><?= e($alumnus['contact_no'] ?: '—') ?></dd>
        <dt>Gender / Birth Date</dt><dd><?= e($alumnus['gender'] ?: '—') ?> / <?= e($alumnus['birth_date'] ?: '—') ?></dd>
        <dt>Current Address</dt><dd><?= e($alumnus['current_address'] ?: '—') ?></dd>
        <dt>Last Login</dt><dd><?= e($alumnus['last_login'] ?: 'Never signed in') ?></dd>
        <dt>Privacy Consent</dt><dd><?= e($alumnus['privacy_consent_at'] ?: 'Pending graduate sign-in') ?></dd>
      </dl>
    </div>
  </div>

  <div class="card">
    <div class="card-header">
      <h2>Account Controls &amp; Password Reset</h2>
    </div>
    <div class="card-body">
      <p class="small text-muted">Manage account lifecycle, directory moderation, and administrator-assisted password recovery.</p>
      <div class="d-flex gap-2 flex-wrap mb-3">
        <form method="post" action="<?= e(url('/admin/alumni/' . (int) $alumnus['alumni_id'] . '/status')) ?>">
          <?= csrf_field() ?>
          <?php if ($alumnus['account_status'] !== 'Active'): ?>
            <button type="submit" name="action" value="activate" class="btn btn-sm btn-success">Reactivate Account</button>
          <?php else: ?>
            <button type="submit" name="action" value="deactivate" class="btn btn-sm btn-outline" data-confirm="Deactivate this alumni account?">Deactivate</button>
          <?php endif; ?>
          <?php if ($alumnus['account_status'] !== 'Archived'): ?>
            <button type="submit" name="action" value="archive" class="btn btn-sm btn-danger" data-confirm="Archive this alumni record?">Archive Record</button>
          <?php endif; ?>
          <?php if (empty($alumnus['directory_approved'])): ?>
            <button type="submit" name="action" value="approve_directory" class="btn btn-sm btn-primary">Approve Directory</button>
          <?php else: ?>
            <button type="submit" name="action" value="hide_directory" class="btn btn-sm btn-outline">Hide from Directory</button>
          <?php endif; ?>
        </form>
      </div>

      <hr style="border:0;border-top:1px solid var(--border);margin:1.1rem 0;">

      <form method="post" action="<?= e(url('/admin/alumni/' . (int) $alumnus['alumni_id'] . '/reset-password')) ?>">
        <?= csrf_field() ?>
        <div class="form-group">
          <label class="form-label">Reset Graduate Password</label>
          <input type="text" name="new_password" class="form-control" placeholder="Leave blank to reset to DTech@<?= e(substr((string) $alumnus['lrn'], -6)) ?>">
          <span class="form-hint">Graduate will be required to set a new personal password on next login.</span>
        </div>
        <button type="submit" class="btn btn-gold" data-confirm="Reset password for <?= e($alumnus['full_name']) ?>?">Reset Password</button>
      </form>
    </div>
  </div>
</div>

<div class="card">
  <div class="card-header">
    <h2>K–12 Four Exits Tracer Survey History</h2>
  </div>
  <div class="card-body" style="padding:0;">
    <?php if (empty($tracerHistory)): ?>
      <div class="empty-state">
        <h3>No Tracer Survey Submitted Yet</h3>
        <p>Annual graduate tracer submissions for this alumnus will appear here.</p>
      </div>
    <?php else: ?>
      <div class="table-responsive">
        <table class="table">
          <thead>
            <tr>
              <th>Survey Year</th>
              <th>K–12 Exit Outcome</th>
              <th>Institution / Company</th>
              <th>Course / Position / Program</th>
              <th>Strand Aligned</th>
              <th>Version</th>
              <th>Last Updated</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($tracerHistory as $tr): ?>
              <tr>
                <td><strong><?= (int) $tr['survey_year'] ?></strong></td>
                <td><span class="badge badge-navy"><?= e(k12_exit_label($tr['k12_exit'])) ?></span></td>
                <td><?= e($tr['institution_or_company'] ?? '—') ?></td>
                <td><?= e($tr['course_or_job_title'] ?? '—') ?></td>
                <td>
                  <?php if ($tr['is_strand_aligned'] === null): ?>
                    <span class="badge badge-muted">N/A</span>
                  <?php elseif ((int) $tr['is_strand_aligned'] === 1): ?>
                    <span class="badge badge-success">Aligned</span>
                  <?php else: ?>
                    <span class="badge badge-warning">Not Aligned</span>
                  <?php endif; ?>
                </td>
                <td>v<?= (int) $tr['version_no'] ?></td>
                <td class="small text-muted"><?= e(date('M d, Y g:i A', strtotime((string) $tr['updated_at']))) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
</div>
