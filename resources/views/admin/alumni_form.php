<?php
declare(strict_types=1);

$isEdit = ($mode ?? 'create') === 'edit';
$actionUrl = $isEdit ? url('/admin/alumni/' . (int) $alumnus['alumni_id'] . '/update') : url('/admin/alumni');
$val = static fn (string $k, mixed $def = ''): mixed => old($k, $alumnus[$k] ?? $def);
?>
<div class="page-header">
  <div>
    <h1><?= $isEdit ? 'Edit Graduate Record' : 'Register New Alumnus / Completer' ?></h1>
    <p>Maintain verified academic identity, contact details, and directory visibility controls.</p>
  </div>
  <a href="<?= e(url('/admin/alumni')) ?>" class="btn btn-outline">&larr; Back to Registry</a>
</div>

<div class="card" style="max-width:920px;">
  <div class="card-body">
    <form method="post" action="<?= e($actionUrl) ?>">
      <?= csrf_field() ?>

      <h3 class="mb-2" style="color:var(--navy);font-size:1rem;border-bottom:1px solid var(--border);padding-bottom:0.4rem;">Academic Identity</h3>
      <div class="form-grid mb-2">
        <div class="form-group">
          <label class="form-label">12-Digit DepEd LRN <span class="req">*</span></label>
          <input type="text" name="lrn" class="form-control mono" maxlength="12" pattern="\d{12}" value="<?= e($val('lrn')) ?>" placeholder="e.g. 109876543210" required>
        </div>
        <div class="form-group">
          <label class="form-label">Batch Year <span class="req">*</span></label>
          <input type="number" name="batch_year" class="form-control" min="1995" max="<?= (int) date('Y') + 5 ?>" value="<?= e($val('batch_year', date('Y'))) ?>" required>
        </div>
        <div class="form-group">
          <label class="form-label">Exit Level <span class="req">*</span></label>
          <select name="exit_level" class="form-select" data-exit-level-select="adminStrandField" required>
            <option value="SHS_Graduate" <?= $val('exit_level', 'SHS_Graduate') === 'SHS_Graduate' ? 'selected' : '' ?>>SHS Graduate (Grade 12)</option>
            <option value="JHS_Completer" <?= $val('exit_level') === 'JHS_Completer' ? 'selected' : '' ?>>JHS Completer (Grade 10)</option>
          </select>
        </div>
        <div class="form-group" id="adminStrandField">
          <label class="form-label">SHS Strand <span class="req">*</span></label>
          <select name="shs_strand" class="form-select">
            <option value="">— Select SHS Strand —</option>
            <?php foreach ($strands as $st): ?>
              <option value="<?= e($st['strand_code']) ?>" <?= $val('shs_strand') === $st['strand_code'] ? 'selected' : '' ?>>
                <?= e($st['strand_code']) ?> — <?= e($st['strand_name']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <h3 class="mb-2" style="color:var(--navy);font-size:1rem;border-bottom:1px solid var(--border);padding-bottom:0.4rem;">Personal &amp; Contact Information</h3>
      <div class="form-grid mb-2">
        <div class="form-group">
          <label class="form-label">First Name <span class="req">*</span></label>
          <input type="text" name="first_name" class="form-control" value="<?= e($val('first_name')) ?>" required>
        </div>
        <div class="form-group">
          <label class="form-label">Middle Name</label>
          <input type="text" name="middle_name" class="form-control" value="<?= e($val('middle_name')) ?>">
        </div>
        <div class="form-group">
          <label class="form-label">Last Name <span class="req">*</span></label>
          <input type="text" name="last_name" class="form-control" value="<?= e($val('last_name')) ?>" required>
        </div>
        <div class="form-group">
          <label class="form-label">Suffix</label>
          <input type="text" name="suffix" class="form-control" value="<?= e($val('suffix')) ?>" placeholder="Jr., III (optional)">
        </div>
        <div class="form-group">
          <label class="form-label">Gender</label>
          <select name="gender" class="form-select">
            <option value="">— Optional —</option>
            <option value="Male" <?= $val('gender') === 'Male' ? 'selected' : '' ?>>Male</option>
            <option value="Female" <?= $val('gender') === 'Female' ? 'selected' : '' ?>>Female</option>
            <option value="Prefer_Not_To_Say" <?= $val('gender') === 'Prefer_Not_To_Say' ? 'selected' : '' ?>>Prefer not to say</option>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Birth Date</label>
          <input type="date" name="birth_date" class="form-control" value="<?= e($val('birth_date')) ?>">
        </div>
        <div class="form-group">
          <label class="form-label">Email Address</label>
          <input type="email" name="email" class="form-control" value="<?= e($val('email')) ?>" placeholder="graduate@email.com">
        </div>
        <div class="form-group">
          <label class="form-label">Mobile / Contact Number</label>
          <input type="text" name="contact_no" class="form-control" value="<?= e($val('contact_no')) ?>" placeholder="0917-123-4567">
        </div>
        <div class="form-group col-span-2">
          <label class="form-label">Current Address</label>
          <input type="text" name="current_address" class="form-control" value="<?= e($val('current_address')) ?>">
        </div>
        <div class="form-group col-span-2">
          <label class="form-label">Current School / Occupation Headline</label>
          <input type="text" name="current_occupation_or_school" class="form-control" value="<?= e($val('current_occupation_or_school')) ?>" placeholder="e.g. BS Computer Science Student at Cavite State University">
        </div>
      </div>

      <h3 class="mb-2" style="color:var(--navy);font-size:1rem;border-bottom:1px solid var(--border);padding-bottom:0.4rem;">Account &amp; Directory Moderation</h3>
      <div class="form-grid">
        <div class="form-group">
          <label class="form-label">Account Status</label>
          <select name="account_status" class="form-select">
            <option value="Active" <?= $val('account_status', 'Active') === 'Active' ? 'selected' : '' ?>>Active</option>
            <option value="Inactive" <?= $val('account_status') === 'Inactive' ? 'selected' : '' ?>>Inactive</option>
            <option value="Archived" <?= $val('account_status') === 'Archived' ? 'selected' : '' ?>>Archived</option>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Directory Visibility</label>
          <select name="directory_visibility" class="form-select">
            <option value="Alumni_Only" <?= $val('directory_visibility', 'Alumni_Only') === 'Alumni_Only' ? 'selected' : '' ?>>Alumni Only</option>
            <option value="Public" <?= $val('directory_visibility') === 'Public' ? 'selected' : '' ?>>Public Directory</option>
            <option value="Hidden" <?= $val('directory_visibility') === 'Hidden' ? 'selected' : '' ?>>Hidden</option>
          </select>
        </div>
        <?php if (!$isEdit): ?>
          <div class="form-group col-span-2">
            <label class="form-label">Initial Password (Optional)</label>
            <input type="password" name="password" class="form-control" placeholder="Leave blank to auto-assign DTech@<last 6 digits of LRN>">
          </div>
        <?php endif; ?>
        <div class="form-group">
          <label class="d-flex align-center gap-1">
            <input type="checkbox" name="is_verified" value="1" <?= (int) $val('is_verified', 1) === 1 ? 'checked' : '' ?>>
            <span>Academic record verified</span>
          </label>
        </div>
        <div class="form-group">
          <label class="d-flex align-center gap-1">
            <input type="checkbox" name="directory_approved" value="1" <?= (int) $val('directory_approved', 1) === 1 ? 'checked' : '' ?>>
            <span>Approved for Alumni Directory display</span>
          </label>
        </div>
      </div>

      <div class="d-flex gap-2 mt-2">
        <button type="submit" class="btn btn-primary"><?= $isEdit ? 'Save Record Changes' : 'Register Graduate' ?></button>
        <a href="<?= e(url('/admin/alumni')) ?>" class="btn btn-outline">Cancel</a>
      </div>
    </form>
  </div>
</div>
