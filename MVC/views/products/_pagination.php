
<?php
$pagerAction = $pagerAction ?? 'index';
if ($totalPages > 1):
    $link = static function ($n) use ($queryParams, $pagerAction) {
        return url('Product', $pagerAction, $n > 1 ? array_merge($queryParams, ['page' => $n]) : $queryParams);
    };
    $shown = array_unique(array_filter([1, $page - 2, $page - 1, $page, $page + 1, $page + 2, $totalPages], static function ($n) use ($totalPages) { return $n >= 1 && $n <= $totalPages; }));
    sort($shown);
?>
<nav class="pagination" aria-label="Phân trang">
  <?php if ($page > 1): ?><a href="<?= h($link($page - 1)) ?>" rel="prev">← Trước</a><?php else: ?><span class="disabled">← Trước</span><?php endif; ?>
  <?php $prev = 0; foreach ($shown as $n): ?>
    <?php if ($n - $prev > 1): ?><span class="gap">…</span><?php endif; ?>
    <?php if ($n === $page): ?><span class="current" aria-current="page"><?= (int)$n ?></span><?php else: ?><a href="<?= h($link($n)) ?>"><?= (int)$n ?></a><?php endif; ?>
    <?php $prev = $n; endforeach; ?>
  <?php if ($page < $totalPages): ?><a href="<?= h($link($page + 1)) ?>" rel="next">Sau →</a><?php else: ?><span class="disabled">Sau →</span><?php endif; ?>
</nav>
<?php endif; ?>
