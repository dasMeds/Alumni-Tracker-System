<div class="auth-card auth-card-wide">
  <div class="auth-brand">
    <img src="<?= e(asset('images/logo.png')) ?>" alt="DTech Logo" class="auth-logo">
    <span class="badge badge-gold">One-Time Secure Initialization</span>
    <h1 class="mt-2" style="color:var(--navy);font-size:1.4rem;">First-Time Administrator Setup</h1>
    <p class="small text-muted" style="margin-bottom:0;">
      Configure your school details and create the initial School ICT Administrator account.
      This setup wizard automatically disables itself immediately after completion.
    </p>
  </div>

  <form method="post" action="<?= e(url('/setup')) ?>">
    <?= csrf_field() ?>

    <h3 class="mb-2" style="color:var(--navy);font-size:1rem;border-bottom:1px solid var(--border);padding-bottom:0.4rem;">1. School Information</h3>
    <div class="form-grid mb-2">
      <div class="form-group">
        <label class="form-label">School Name <span class="req">*</span></label>
        <input type="text" name="school_name" class="form-control" value="<?= e(old('school_name', 'DTech Integrated Secondary School')) ?>" required>
      </div>
      <div class="form-group">
        <label class="form-label">Schools Division Office</label>
        <input type="text" name="school_division" class="form-control" value="<?= e(old('school_division', 'Schools Division Office')) ?>">
      </div>
      <div class="form-group col-span-2">
        <label class="form-label">School Address</label>
        <input type="text" name="school_address" class="form-control" value="<?= e(old('school_address', 'Philippines')) ?>">
      </div>
    </div>

    <h3 class="mb-2" style="color:var(--navy);font-size:1rem;border-bottom:1px solid var(--border);padding-bottom:0.4rem;">2. School ICT Administrator Account (Required)</h3>
    <div class="form-grid mb-2">
      <div class="form-group">
        <label class="form-label">Full Name <span class="req">*</span></label>
        <input type="text" name="admin_full_name" class="form-control" value="<?= e(old('admin_full_name')) ?>" placeholder="e.g. Juan Dela Cruz" required>
      </div>
      <div class="form-group">
        <label class="form-label">Username <span class="req">*</span></label>
        <input type="text" name="admin_username" class="form-control" value="<?= e(old('admin_username', 'ict_admin')) ?>" required>
      </div>
      <div class="form-group col-span-2">
        <label class="form-label">Official Email <span class="req">*</span></label>
        <input type="email" name="admin_email" class="form-control" value="<?= e(old('admin_email')) ?>" placeholder="ict.coordinator@school.edu.ph" required>
      </div>
      <div class="form-group">
        <label class="form-label">Password (min 8 chars, letters + digits) <span class="req">*</span></label>
        <input type="password" name="admin_password" class="form-control" minlength="8" required>
      </div>
      <div class="form-group">
        <label class="form-label">Confirm Password <span class="req">*</span></label>
        <input type="password" name="admin_password_confirmation" class="form-control" minlength="8" required>
      </div>
    </div>

    <h3 class="mb-2" style="color:var(--navy);font-size:1rem;border-bottom:1px solid var(--border);padding-bottom:0.4rem;">3. Guidance / Career Coordinator Account (Optional)</h3>
    <p class="small text-muted">You may create the initial Guidance Coordinator now or add staff later from the Admin panel.</p>
    <div class="form-grid">
      <div class="form-group">
        <label class="form-label">Coordinator Full Name</label>
        <input type="text" name="coord_full_name" class="form-control" value="<?= e(old('coord_full_name')) ?>" placeholder="Optional">
      </div>
      <div class="form-group">
        <label class="form-label">Coordinator Username</label>
        <input type="text" name="coord_username" class="form-control" value="<?= e(old('coord_username')) ?>" placeholder="e.g. guidance_coord">
      </div>
      <div class="form-group">
        <label class="form-label">Coordinator Email</label>
        <input type="email" name="coord_email" class="form-control" value="<?= e(old('coord_email')) ?>" placeholder="guidance@school.edu.ph">
      </div>
      <div class="form-group">
        <label class="form-label">Coordinator Password</label>
        <input type="password" name="coord_password" class="form-control" placeholder="Min 8 chars, letters + digits">
      </div>
    </div>

    <button type="submit" class="btn btn-gold btn-lg w-100 mt-2">Initialize System &amp; Lock Setup</button>
  </form>
</div>
