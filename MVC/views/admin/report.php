<?php
/** @var array $analytics Data prepared by AdminController::report(). */
require __DIR__ . '/../layout/header.php';
?>
<div class="admin-layout">
<?php require __DIR__ . '/_sidebar.php'; ?>
<div class="admin-main">
  <div class="admin-welcome"><div><p class="admin-eyebrow">BÁO CÁO · <?= h($analytics['monthLabel']) ?></p><h1>Thống kê bán hàng</h1><p>Doanh thu tính từ các đơn đã hoàn thành trong tháng.</p></div></div>
  <section class="admin-report-total"><span>Doanh thu tháng này</span><strong><?= h(formatPrice($analytics['revenue'])) ?></strong><small><?php if ($analytics['revenueChange'] !== null): ?><?= $analytics['revenueChange'] >= 0 ? 'Tăng' : 'Giảm' ?> <?= number_format(abs($analytics['revenueChange']), 1) ?>% so với tháng trước<?php else: ?>Chưa có dữ liệu tháng trước<?php endif; ?></small></section>
  <section class="admin-dashboard-grid">
    <article class="admin-panel admin-revenue-panel"><div class="admin-panel-heading"><div><h2>Doanh thu theo ngày</h2><p>Đơn vị: đồng</p></div></div>
      <?php $maxRevenue = max(1, max($analytics['daily'])); $dayCount = count($analytics['daily']); $points = []; foreach ($analytics['daily'] as $day => $amount) { $x = $dayCount > 1 ? (($day - 1) / ($dayCount - 1)) * 700 : 0; $y = 165 - ($amount / $maxRevenue) * 135; $points[] = round($x, 1) . ',' . round($y, 1); } ?>
      <div class="admin-chart"><svg viewBox="0 0 700 190" role="img" aria-label="Biểu đồ doanh thu theo ngày"><line x1="0" y1="30" x2="700" y2="30"/><line x1="0" y1="75" x2="700" y2="75"/><line x1="0" y1="120" x2="700" y2="120"/><line x1="0" y1="165" x2="700" y2="165"/><polyline points="<?= h(implode(' ', $points)) ?>"/></svg><div class="admin-chart-labels"><span>01</span><span>07</span><span>14</span><span>21</span><span><?= date('t') ?></span></div></div>
    </article>
    <article class="admin-panel admin-list-panel"><div class="admin-panel-heading"><div><h2>Sản phẩm bán chạy</h2><p>Xếp theo số lượng bán</p></div><span>🏆</span></div>
      <?php if (!$analytics['bestSellers']): ?><p class="admin-muted">Chưa có đơn hoàn thành trong tháng.</p><?php else: foreach ($analytics['bestSellers'] as $i => $product): ?><div class="admin-ranked-row"><span class="admin-rank"><?= $i + 1 ?></span><span class="admin-ranked-name"><?= h($product['tenSanPham']) ?><small><?= (int)$product['soLuongBan'] ?> sản phẩm · doanh thu <?= h(formatPrice($product['doanhThu'])) ?></small></span></div><?php endforeach; endif; ?>
    </article>
  </section>
  <section class="admin-panel admin-customers-report"><div class="admin-panel-heading"><div><h2>Khách hàng mua nhiều</h2><p>Xếp theo số đơn hoàn thành trong tháng</p></div></div>
    <?php if (!$analytics['topCustomers']): ?><p class="admin-muted">Chưa có khách hàng hoàn thành đơn trong tháng.</p><?php else: ?><div class="admin-table-wrap"><table class="admin-table"><thead><tr><th>#</th><th>Khách hàng</th><th>Số đơn</th><th>Tổng chi</th></tr></thead><tbody><?php foreach ($analytics['topCustomers'] as $i => $customer): ?><tr><td><?= $i + 1 ?></td><td><?= h($customer['hoTen']) ?></td><td><?= (int)$customer['soDon'] ?></td><td><strong><?= h(formatPrice($customer['tongChi'])) ?></strong></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?>
  </section>
</div>
</div>
<?php require __DIR__ . '/../layout/footer.php'; ?>
