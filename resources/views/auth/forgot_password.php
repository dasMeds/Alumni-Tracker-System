<div class="auth-card">
  <div class="auth-brand">
    <img src="<?= e(asset('images/logo.png')) ?>" alt="DTech Logo" class="auth-logo">
    <h1 style="color:var(--navy);font-size:1.3rem;">Password Recovery Assistance</h1>
    <p class="small text-muted">
      Submit your LRN or registered email along with a verification detail so the School ICT Coordinator can verify your identity and reset your password.
    </p>
  </div>

  <form method="post" action="<?= e(url('/forgot-password')) ?>">
    <?= csrf_field() ?>
    <div class="form-group">
      <label class="form-label">12-Digit LRN or Registered Email <span class="req">*</span></label>
      <input type="text" name="identifier" class="form-control" required placeholder="Enter LRN or email">
    </div>
    <div class="form-group">
      <label class="form-label">Verification Contact (Mobile No. &amp; Batch Year) <span class="req">*</span></label>
      <input type="text" name="verification_detail" class="form-control" required placeholder="e.g. 0917-123-4567 / Batch 2025 SHS STEM">
      <span class="form-hint">Used by the School ICT Office to confirm ownership of your graduate record.</span>
    </div>
    <button type="submit" class="btn btn-primary w-100">Submit Reset Request</button>
  </form>

  <div class="mt-3 small" style="text-align:center;">
    <a href="<?= e(url('/login')) ?>">&larr; Back to Sign In</a>
  </div>
</div>
