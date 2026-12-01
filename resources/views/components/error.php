<div class="auth-card auth-card-wide" style="margin:2rem auto;">
  <div class="auth-brand">
    <img src="<?= e(asset('images/logo.png')) ?>" alt="DTech Logo" class="auth-logo">
    <span class="badge badge-danger">HTTP <?= (int) ($statusCode ?? 500) ?></span>
    <h1 class="mt-2" style="color:var(--navy);font-size:1.35rem;"><?= e($heading ?? 'Error') ?></h1>
  </div>
  <p style="text-align:center;color:var(--text-secondary);"><?= e($message ?? 'Unable to complete request.') ?></p>
  <?php if (!empty($debugDetails)): ?>
    <pre style="background:#f8fafc;border:1px solid var(--border);padding:0.9rem;border-radius:6px;overflow:auto;font-size:0.78rem;"><?= e($debugDetails) ?></pre>
  <?php endif; ?>
  <div class="d-flex justify-between align-center mt-3" style="justify-content:center;gap:0.75rem;">
    <a href="<?= e(url('/')) ?>" class="btn btn-primary">Return to Home</a>
  </div>
</div>
