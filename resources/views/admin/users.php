<div class="page-header">
  <div>
    <h1>Staff Accounts &amp; Role Permissions</h1>
    <p>Manage School ICT Administrators and Guidance / Career Coordinators.</p>
  </div>
</div>

<div class="grid-2">
  <div class="card">
    <div class="card-header">
      <h2>Create Staff Account</h2>
    </div>
    <div class="card-body">
      <form method="post" action="<?= e(url('/admin/users')) ?>">
        <?= csrf_field() ?>
        <div class="form-group">
          <label class="form-label">Role Assignment <span class="req">*</span></label>
          <select name="role_id" class="form-select" required>
            <?php foreach ($roles as $r): ?>
              <option value="<?= (int) $r['role_id'] ?>"><?= e($r['role_name']) ?> (<?= e($r['deped_equivalent']) ?>)</option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Full Name <span class="req">*</span></label>
          <input type="text" name="full_name" class="form-control" required>
        </div>
        <div class="form-grid">
          <div class="form-group">
            <label class="form-label">Username <span class="req">*</span></label>
            <input type="text" name="username" class="form-control" required>
          </div>
          <div class="form-group">
            <label class="form-label">Official Email <span class="req">*</span></label>
            <input type="email" name="email" class="form-control" required>
          </div>
          <div class="form-group">
            <label class="form-label">Designation</label>
            <input type="text" name="designation" class="form-control" placeholder="e.g. SHS Career Advocate">
          </div>
          <div class="form-group">
            <label class="form-label">Contact Number</label>
            <input type="text" name="contact_no" class="form-control">
          </div>
        </div>
        <div class="form-group">
          <label class="form-label">Initial Password (min 8 chars, letters + numbers) <span class="req">*</span></label>
          <input type="password" name="password" class="form-control" minlength="8" required>
        </div>
        <button type="submit" class="btn btn-primary">Create Staff User</button>
      </form>
    </div>
  </div>

  <div class="card">
    <div class="card-header">
      <h2>Role Access Matrix</h2>
    </div>
    <div class="card-body">
      <div class="mb-2">
        <span class="badge badge-navy">Administrator (School ICT Coordinator)</span>
        <p class="small text-muted mt-1">Full system administration, manual &amp; batch alumni import, staff user management, academic batches &amp; strands, privacy/retention configuration, audit logs, and SQL backups.</p>
      </div>
      <div class="mb-2">
        <span class="badge badge-gold">Guidance / Career Coordinator</span>
        <p class="small text-muted mt-1">Monitors graduate tracer participation, analyzes K–12 Four Exits &amp; SHS strand alignment, publishes scholarships/jobs/reunions/bulletins, and exports SGC/Division reports.</p>
      </div>
      <div>
        <span class="badge badge-success">Alumnus / Graduate</span>
        <p class="small text-muted mt-1">Signs in via LRN or email, updates own contact/career profile, submits annual K–12 Four Exits tracer survey, and browses alumni directory and opportunities.</p>
      </div>
    </div>
  </div>
</div>

<div class="card">
  <div class="card-header">
    <h2>Registered Staff Accounts</h2>
  </div>
  <div class="card-body" style="padding:0;">
    <div class="table-responsive">
      <table class="table">
        <thead>
          <tr>
            <th>Full Name &amp; Designation</th>
            <th>Username &amp; Email</th>
            <th>Role</th>
            <th>Status</th>
            <th>Last Login</th>
            <th>Quick Update / Reset Password</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($staffUsers as $u): ?>
            <tr>
              <td>
                <strong><?= e($u['full_name']) ?></strong>
                <div class="small text-muted"><?= e($u['designation'] ?? 'Staff') ?></div>
              </td>
              <td>
                <span class="mono"><?= e($u['username']) ?></span>
                <div class="small text-muted"><?= e($u['email']) ?></div>
              </td>
              <td><span class="badge badge-navy"><?= e($u['role_name']) ?></span></td>
              <td>
                <span class="badge <?= $u['account_status'] === 'Active' ? 'badge-success' : 'badge-warning' ?>">
                  <?= e($u['account_status']) ?>
                </span>
              </td>
              <td class="small text-muted"><?= e($u['last_login'] ?? 'Never') ?></td>
              <td>
                <form method="post" action="<?= e(url('/admin/users/' . (int) $u['user_id'] . '/update')) ?>" class="d-flex gap-1 align-center flex-wrap">
                  <?= csrf_field() ?>
                  <input type="hidden" name="username" value="<?= e($u['username']) ?>">
                  <input type="hidden" name="email" value="<?= e($u['email']) ?>">
                  <input type="hidden" name="full_name" value="<?= e($u['full_name']) ?>">
                  <input type="hidden" name="designation" value="<?= e($u['designation'] ?? '') ?>">
                  <select name="role_id" class="form-select" style="width:140px;padding:0.3rem 0.5rem;font-size:0.8rem;">
                    <?php foreach ($roles as $r): ?>
                      <option value="<?= (int) $r['role_id'] ?>" <?= (int) $u['role_id'] === (int) $r['role_id'] ? 'selected' : '' ?>>
                        <?= e($r['role_name']) ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                  <select name="account_status" class="form-select" style="width:105px;padding:0.3rem 0.5rem;font-size:0.8rem;">
                    <option value="Active" <?= $u['account_status'] === 'Active' ? 'selected' : '' ?>>Active</option>
                    <option value="Inactive" <?= $u['account_status'] === 'Inactive' ? 'selected' : '' ?>>Inactive</option>
                  </select>
                  <input type="password" name="new_password" class="form-control" placeholder="New password (opt)" style="width:145px;padding:0.3rem 0.5rem;font-size:0.8rem;">
                  <button type="submit" class="btn btn-sm btn-outline">Save</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
