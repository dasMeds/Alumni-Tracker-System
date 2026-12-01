<div class="page-header">
  <div>
    <h1>My Alumni Profile &amp; Account Security</h1>
    <p>Update your personal contact details, career headline, directory privacy settings, and password.</p>
  </div>
  <span class="badge badge-gold">Profile Completion: <?= (int) $completionPercent ?>%</span>
</div>

<?php if (!empty($alumnus['must_change_password'])): ?>
  <div class="alert alert-warning">
    <div>
      <strong>Security Action Recommended:</strong> You are currently using an initial or administrator-issued temporary password. Please set a new personal password below.
    </div>
  </div>
<?php endif; ?>

<div class="grid-2">
  <div class="card">
    <div class="card-header">
      <h2>Personal &amp; Career Information</h2>
      <span class="badge badge-navy">Verified Academic Fields Locked</span>
    </div>
    <div class="card-body">
      <div class="d-flex align-center gap-3 mb-3">
        <img src="<?= e(url('/files/avatar/' . (int) $alumnus['alumni_id'])) ?>" alt="My Profile Photo" class="alumni-avatar-lg">
        <div>
          <h3 style="margin-bottom:0.2rem;"><?= e($alumnus['full_name']) ?></h3>
          <div class="small text-muted mono">LRN: <?= e($alumnus['lrn']) ?></div>
          <div class="mt-1 d-flex gap-1 flex-wrap">
            <span class="badge badge-navy">Batch <?= (int) $alumnus['batch_year'] ?></span>
            <span class="badge badge-gold"><?= e(exit_level_label($alumnus['exit_level'])) ?></span>
            <?php if (!empty($alumnus['shs_strand'])): ?>
              <span class="badge badge-success"><?= e($alumnus['shs_strand']) ?></span>
            <?php endif; ?>
          </div>
        </div>
      </div>

      <form method="post" action="<?= e(url('/alumni/profile')) ?>" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <div class="form-grid">
          <div class="form-group">
            <label class="form-label">LRN (Protected)</label>
            <input type="text" class="form-control mono" value="<?= e($alumnus['lrn']) ?>" readonly>
          </div>
          <div class="form-group">
            <label class="form-label">Batch &amp; Exit Level (Protected)</label>
            <input type="text" class="form-control" value="Batch <?= (int) $alumnus['batch_year'] ?> — <?= e(exit_level_label($alumnus['exit_level'])) ?>" readonly>
          </div>

          <div class="form-group">
            <label class="form-label">Email Address</label>
            <input type="email" name="email" class="form-control" value="<?= e(old('email', $alumnus['email'] ?? '')) ?>" placeholder="name@email.com">
          </div>
          <div class="form-group">
            <label class="form-label">Mobile / Contact Number</label>
            <input type="text" name="contact_no" class="form-control" value="<?= e(old('contact_no', $alumnus['contact_no'] ?? '')) ?>" placeholder="0917-123-4567">
          </div>

          <div class="form-group">
            <label class="form-label">Gender</label>
            <?php $gVal = old('gender', $alumnus['gender'] ?? ''); ?>
            <select name="gender" class="form-select">
              <option value="">— Select —</option>
              <option value="Male" <?= $gVal === 'Male' ? 'selected' : '' ?>>Male</option>
              <option value="Female" <?= $gVal === 'Female' ? 'selected' : '' ?>>Female</option>
              <option value="Prefer_Not_To_Say" <?= $gVal === 'Prefer_Not_To_Say' ? 'selected' : '' ?>>Prefer not to say</option>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">Birth Date</label>
            <input type="date" name="birth_date" class="form-control" value="<?= e(old('birth_date', $alumnus['birth_date'] ?? '')) ?>">
          </div>

          <div class="form-group col-span-2">
            <label class="form-label">Current Home / Mailing Address</label>
            <input type="text" name="current_address" class="form-control" value="<?= e(old('current_address', $alumnus['current_address'] ?? '')) ?>" placeholder="Barangay, City/Municipality, Province">
          </div>

          <div class="form-group col-span-2">
            <label class="form-label">Current School or Occupation Headline</label>
            <input type="text" name="current_occupation_or_school" class="form-control" value="<?= e(old('current_occupation_or_school', $alumnus['current_occupation_or_school'] ?? '')) ?>" placeholder="e.g. Junior Web Developer at ABC Tech / BS Accountancy Student">
          </div>

          <div class="form-group col-span-2">
            <label class="form-label">Short Alumni Bio (Optional — Shown in Approved Directory)</label>
            <textarea name="public_bio" rows="2" class="form-control" maxlength="500"><?= e(old('public_bio', $alumnus['public_bio'] ?? '')) ?></textarea>
          </div>

          <div class="form-group">
            <label class="form-label">Upload Profile Picture (JPG/PNG/WEBP, max 5 MB)</label>
            <input type="file" name="profile_photo" class="form-control" accept=".jpg,.jpeg,.png,.webp">
          </div>

          <div class="form-group">
            <label class="form-label">Alumni Directory Visibility</label>
            <?php $vis = old('directory_visibility', $alumnus['directory_visibility'] ?? 'Alumni_Only'); ?>
            <select name="directory_visibility" class="form-select">
              <option value="Alumni_Only" <?= $vis === 'Alumni_Only' ? 'selected' : '' ?>>Signed-In Alumni &amp; Staff Only</option>
              <option value="Public" <?= $vis === 'Public' ? 'selected' : '' ?>>Public Alumni Directory</option>
              <option value="Hidden" <?= $vis === 'Hidden' ? 'selected' : '' ?>>Hidden (Coordinators/Admin Only)</option>
            </select>
          </div>

          <div class="form-group col-span-2">
            <label class="d-flex align-center gap-1 small">
              <input type="checkbox" name="privacy_consent" value="1" <?= !empty($alumnus['privacy_consent_at']) ? 'checked' : '' ?> required>
              <span>I consent to the processing of my alumni tracer information in accordance with the <a href="<?= e(url('/privacy-notice')) ?>" target="_blank">RA 10173 Data Privacy Notice</a>.</span>
            </label>
          </div>
        </div>

        <button type="submit" class="btn btn-primary">Save Profile Changes</button>
      </form>
    </div>
  </div>

  <div class="card">
    <div class="card-header">
      <h2>Change Account Password</h2>
    </div>
    <div class="card-body">
      <form method="post" action="<?= e(url('/alumni/profile/password')) ?>">
        <?= csrf_field() ?>
        <div class="form-group">
          <label class="form-label">Current Password <span class="req">*</span></label>
          <input type="password" name="current_password" class="form-control" required>
        </div>
        <div class="form-group">
          <label class="form-label">New Password (min 8 chars, letters + numbers) <span class="req">*</span></label>
          <input type="password" name="new_password" class="form-control" minlength="8" required>
        </div>
        <div class="form-group">
          <label class="form-label">Confirm New Password <span class="req">*</span></label>
          <input type="password" name="new_password_confirmation" class="form-control" minlength="8" required>
        </div>
        <button type="submit" class="btn btn-gold">Update Password</button>
      </form>
    </div>
  </div>
</div>
