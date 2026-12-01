<div class="page-header">
  <div>
    <h1>System Notifications</h1>
    <p>Updates regarding tracer surveys, scholarships, job openings, and administrative events.</p>
  </div>
  <?php if (!empty($notifications)): ?>
    <form method="post" action="<?= e(url('/notifications/read-all')) ?>">
      <?= csrf_field() ?>
      <button type="submit" class="btn btn-outline">Mark All as Read</button>
    </form>
  <?php endif; ?>
</div>

<div class="card">
  <div class="card-body" style="padding:0;">
    <?php if (empty($notifications)): ?>
      <div class="empty-state">
        <h3>No Notifications Yet</h3>
        <p>You're all caught up! New survey reminders and opportunity alerts will appear here.</p>
      </div>
    <?php else: ?>
      <div class="table-responsive">
        <table class="table">
          <thead>
            <tr>
              <th>Status</th>
              <th>Notification</th>
              <th>Category</th>
              <th>Date</th>
              <th>Action</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($notifications as $n): ?>
              <tr style="<?= empty($n['is_read']) ? 'background:#f4f7ff;' : '' ?>">
                <td>
                  <?php if (empty($n['is_read'])): ?>
                    <span class="badge badge-gold">Unread</span>
                  <?php else: ?>
                    <span class="badge badge-muted">Read</span>
                  <?php endif; ?>
                </td>
                <td>
                  <strong><?= e($n['title']) ?></strong>
                  <div class="small text-muted"><?= e($n['message']) ?></div>
                </td>
                <td><span class="badge badge-navy"><?= e(str_replace('_', ' ', (string) $n['category'])) ?></span></td>
                <td class="small text-muted"><?= e(date('M d, Y g:i A', strtotime((string) $n['created_at']))) ?></td>
                <td>
                  <div class="d-flex gap-1">
                    <?php if (!empty($n['action_url'])): ?>
                      <form method="post" action="<?= e(url('/notifications/' . (int) $n['notification_id'] . '/read')) ?>">
                        <?= csrf_field() ?>
                        <input type="hidden" name="redirect_to" value="<?= e($n['action_url']) ?>">
                        <button type="submit" class="btn btn-sm btn-primary">Open</button>
                      </form>
                    <?php elseif (empty($n['is_read'])): ?>
                      <form method="post" action="<?= e(url('/notifications/' . (int) $n['notification_id'] . '/read')) ?>">
                        <?= csrf_field() ?>
                        <input type="hidden" name="redirect_to" value="/notifications">
                        <button type="submit" class="btn btn-sm btn-outline">Mark Read</button>
                      </form>
                    <?php else: ?>
                      <span class="small text-muted">—</span>
                    <?php endif; ?>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
</div>
