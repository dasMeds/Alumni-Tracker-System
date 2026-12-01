<div class="auth-card">
  <div class="auth-brand">
    <img src="<?= e(asset('images/logo.png')) ?>" alt="DTech Logo" class="auth-logo">
    <span class="badge badge-gold">DepEd K–12 Graduate Tracer Portal</span>
    <h1 class="mt-2" style="color:var(--navy);font-size:1.35rem;">Alumni &amp; Staff Sign In</h1>
    <p class="small text-muted" style="margin-bottom:0;">
      Graduates: sign in with your <strong>12-digit LRN</strong> or <strong>registered email</strong>.<br>
      Coordinators &amp; ICT Admin: sign in with your <strong>username</strong> or <strong>email</strong>.
    </p>
  </div>

  <form method="post" action="<?= e(url('/login')) ?>" autocomplete="on">
    <?= csrf_field() ?>
    <div class="form-group">
      <label class="form-label" for="identifier">LRN / Email / Staff Username <span class="req">*</span></label>
      <input
        type="text"
        id="identifier"
        name="identifier"
        class="form-control"
        value="<?= e(old('identifier')) ?>"
        placeholder="e.g. 109876543210 or name@email.com"
        required
        autofocus
      >
    </div>

    <div class="form-group">
      <div class="d-flex justify-between align-center">
        <label class="form-label" for="password" style="margin-bottom:0.35rem;">Password <span class="req">*</span></label>
        <a href="<?= e(url('/forgot-password')) ?>" class="small">Forgot password?</a>
      </div>
      <input
        type="password"
        id="password"
        name="password"
        class="form-control"
        placeholder="Enter your secure password"
        required
      >
    </div>

    <button type="submit" class="btn btn-primary btn-lg w-100 mt-2">Sign In to Portal</button>
  </form>

  <div class="mt-3 small text-muted" style="border-top:1px solid var(--border);padding-top:0.95rem;text-align:center;">
    By signing in, you acknowledge our <a href="<?= e(url('/privacy-notice')) ?>">Data Privacy Notice (RA 10173)</a>.
  </div>
</div>
