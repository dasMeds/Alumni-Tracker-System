<?php
declare(strict_types=1);

/**
 * Reusable pagination component.
 * Expects $pager = ['page' => int, 'pages' => int, 'total' => int, 'per_page' => int] and $baseUrl.
 */
if (empty($pager) || ($pager['pages'] ?? 1) <= 1) {
    return;
}
$curPage = (int) $pager['page'];
$totalPages = (int) $pager['pages'];
$query = $_GET;
unset($query['page']);
$buildPageUrl = static function (int $p) use ($baseUrl, $query): string {
    $q = $query;
    $q['page'] = $p;
    return url($baseUrl) . '?' . http_build_query($q);
};
?>
<div class="pagination no-print">
  <div class="small text-muted">
    Page <strong><?= $curPage ?></strong> of <strong><?= $totalPages ?></strong>
    (<?= number_format((int) $pager['total']) ?> total records)
  </div>
  <div class="pagination-links">
    <?php if ($curPage > 1): ?>
      <a class="page-link" href="<?= e($buildPageUrl($curPage - 1)) ?>">&laquo; Prev</a>
    <?php endif; ?>
    <?php
      $start = max(1, $curPage - 2);
      $end = min($totalPages, $curPage + 2);
      for ($i = $start; $i <= $end; $i++):
    ?>
      <a class="page-link <?= $i === $curPage ? 'active' : '' ?>" href="<?= e($buildPageUrl($i)) ?>"><?= $i ?></a>
    <?php endfor; ?>
    <?php if ($curPage < $totalPages): ?>
      <a class="page-link" href="<?= e($buildPageUrl($curPage + 1)) ?>">Next &raquo;</a>
    <?php endif; ?>
  </div>
</div>
