<?php
/** @var array $analytics Data prepared by AdminController::index(). */
require __DIR__ . '/../layout/header.php';
?>
<div class="admin-layout">
<?php require __DIR__ . '/_sidebar.php'; ?>
<div class="admin-main">
  <div class="admin-welcome">
    <div><p class="admin-eyebrow"><?= h(date('d/m/Y')) ?></p><h1>Xin chào, Quản trị viên</h1><p>Tình hình cửa hàng trong tháng <?= h($analytics['monthLabel']) ?>.</p></div>
    <a class="admin-add-button" href="<?= h(url('Product', 'create')) ?>">＋ Thêm món mới</a>
  </div>
  <section class="admin-metric-grid">
    <article class="admin-metric"><span>Đơn chờ xác nhận</span><strong><?= (int)$analytics['stats']['pendingOrders'] ?></strong><small><a href="<?= h(url('Admin', 'orders', ['status' => 'cho_xac_nhan'])) ?>">Cần xử lý →</a></small></article>
    <article class="admin-metric"><span>Đang chuẩn bị</span><strong><?= (int)$analytics['stats']['preparingOrders'] ?></strong><small><a href="<?= h(url('Admin', 'orders', ['status' => 'dang_chuan_bi'])) ?>">Đơn đang thực hiện →</a></small></article>
    <article class="admin-metric"><span>Đánh giá của khách</span><strong><?= (int)$analytics['stats']['reviewCount'] ?></strong><small>Xem và phản hồi khách hàng</small></article>
  </section>
  <section class="admin-stat-strip">
    <article><span>Đơn hôm nay</span><strong><?= number_format($analytics['stats']['todayOrders']) ?></strong></article>
    <article><span>Doanh thu hôm nay</span><strong><?= h(formatPrice($analytics['stats']['todayRevenue'])) ?></strong></article>
    <article><span><a href="<?= h(url('Admin', 'orders', ['status' => 'hoan_thanh'])) ?>">Đơn hoàn thành →</a></span><strong><?= number_format($analytics['stats']['completedOrders']) ?></strong></article>
    <article><span><a href="<?= h(url('Admin', 'orders', ['status' => 'da_huy'])) ?>">Đơn đã hủy →</a></span><strong><?= number_format($analytics['stats']['cancelledOrders']) ?></strong></article>
  </section>
  <section class="admin-stat-strip">
    <article><span>Tổng đơn hàng</span><strong><?= number_format($analytics['stats']['orders']) ?></strong></article>
    <article><span>Khách hàng</span><strong><?= number_format($analytics['stats']['customers']) ?></strong></article>
    <article><span>Sản phẩm</span><strong><?= number_format($analytics['stats']['products']) ?></strong></article>
    <article><span>Đánh giá trung bình</span><strong>★ <?= number_format($analytics['stats']['averageRating'], 1) ?></strong></article>
  </section>
  <section class="admin-dashboard-grid">
    <article class="admin-panel admin-revenue-panel">
      <div class="admin-panel-heading"><div><h2>Doanh thu tháng <?= h($analytics['monthLabel']) ?></h2><p>Đơn hoàn thành<?php if ($analytics['revenueChange'] !== null): ?> · <?= $analytics['revenueChange'] >= 0 ? 'Tăng' : 'Giảm' ?> <?= number_format(abs($analytics['revenueChange']), 1) ?>% so với tháng trước<?php else: ?> · Chưa có dữ liệu tháng trước<?php endif; ?></p></div><strong><?= h(formatPrice($analytics['revenue'])) ?></strong></div>
      <?php $maxRevenue = max(1, max($analytics['daily'])); $dayCount = count($analytics['daily']); $points = []; foreach ($analytics['daily'] as $day => $amount) { $x = $dayCount > 1 ? (($day - 1) / ($dayCount - 1)) * 700 : 0; $y = 165 - ($amount / $maxRevenue) * 135; $points[] = round($x, 1) . ',' . round($y, 1); } ?>
      <div class="admin-chart"><svg viewBox="0 0 700 190" role="img" aria-label="Biểu đồ doanh thu theo ngày"><line x1="0" y1="30" x2="700" y2="30"/><line x1="0" y1="75" x2="700" y2="75"/><line x1="0" y1="120" x2="700" y2="120"/><line x1="0" y1="165" x2="700" y2="165"/><polyline points="<?= h(implode(' ', $points)) ?>"/></svg><div class="admin-chart-labels"><span>01</span><span>07</span><span>14</span><span>21</span><span><?= date('t') ?></span></div></div>
    </article>
    <article class="admin-panel admin-list-panel"><div class="admin-panel-heading"><div><h2>Sản phẩm bán chạy</h2><p>Tháng <?= h($analytics['monthLabel']) ?></p></div><span>🏆</span></div>
      <?php if (!$analytics['bestSellers']): ?><p class="admin-muted">Chưa có đơn hoàn thành trong tháng.</p><?php else: foreach ($analytics['bestSellers'] as $i => $product): ?><div class="admin-ranked-row"><span class="admin-rank"><?= $i + 1 ?></span><span class="admin-ranked-name"><?= h($product['tenSanPham']) ?><small>Đã bán <?= (int)$product['soLuongBan'] ?> ly</small></span><strong><?= h(formatPrice($product['doanhThu'])) ?></strong></div><?php endforeach; endif; ?>
    </article>
  </section>
  <section class="admin-dashboard-grid admin-lower-grid">
    <article class="admin-panel"><div class="admin-panel-heading"><div><h2>Đơn hàng gần đây</h2><p>Đơn vừa đặt hiển thị đầu tiên</p></div><a href="<?= h(url('Admin', 'orders')) ?>">Xem tất cả →</a></div>
      <?php if (!$analytics['recentOrders']): ?><p class="admin-muted">Chưa có đơn hàng mới.</p><?php else: foreach ($analytics['recentOrders'] as $o): ?><div class="admin-recent-order"><div><strong>Đơn #<?= (int)$o['maDonHang'] ?> · <?= h($o['tenKhach']) ?></strong><small><?= h(date('d/m/Y H:i', strtotime($o['ngayDat']))) ?> · <?= (int)$o['soMon'] ?> món · <?= h(formatPrice($o['tongTien'])) ?></small></div><span class="status status-<?= h($o['trangThai']) ?>"><?= h(Order::statusLabel($o['trangThai'])) ?></span><a class="admin-open-order" href="<?= h(url('Admin', 'orderDetail', ['id' => (int)$o['maDonHang']])) ?>">Mở</a></div><?php endforeach; endif; ?>
    </article>
    <article class="admin-panel admin-list-panel"><div class="admin-panel-heading"><div><h2>Khách mua nhiều</h2><p>Xếp theo số đơn hoàn thành tháng này</p></div><span>♙</span></div>
      <?php if (!$analytics['topCustomers']): ?><p class="admin-muted">Chưa có khách hoàn thành đơn trong tháng.</p><?php else: foreach ($analytics['topCustomers'] as $i => $customer): ?><div class="admin-ranked-row"><span class="admin-rank"><?= $i + 1 ?></span><span class="admin-ranked-name"><?= h($customer['hoTen']) ?><small><?= (int)$customer['soDon'] ?> đơn hoàn thành</small></span><strong><?= h(formatPrice($customer['tongChi'])) ?></strong></div><?php endforeach; endif; ?>
    </article>
  </section>
</div>
</div>
<?php require __DIR__ . '/../layout/footer.php'; ?>
