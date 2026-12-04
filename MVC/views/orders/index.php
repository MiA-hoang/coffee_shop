<?php require __DIR__ . '/../layout/header.php'; ?>
<section class="my-orders-page">
  <div class="my-orders-heading">
    <div><p class="eyebrow">TÀI KHOẢN CỦA BẠN</p><h1>Đơn hàng của tôi</h1><p>Theo dõi trạng thái và xem lại từng món bạn đã đặt.</p></div>
    <a class="btn btn-ghost" href="<?= h(url('Product')) ?>">Tiếp tục mua sắm</a>
  </div>
  <?php if (!empty($flash)): ?>
    <?php if ($flash['type'] === 'error'): ?><div class="errors"><p><?= h($flash['msg']) ?></p></div><?php else: ?><p class="notice"><?= h($flash['msg']) ?></p><?php endif; ?>
  <?php endif; ?>

  <?php if (!empty($reviewPrompts)): ?>
    <aside class="review-order-notice" role="status" aria-label="Mời đánh giá sản phẩm">
      <div><span class="review-order-notice-icon" aria-hidden="true">☕</span><div><strong>Đơn hàng đã hoàn thành! Bạn thấy các món thế nào?</strong><p>Chia sẻ cảm nhận để giúp Nâu Coffee phục vụ tốt hơn.</p></div></div>
      <ul><?php foreach ($reviewPrompts as $prompt): ?><li><a href="<?= h(url('Product', 'detail', ['id' => (int)$prompt['maSanPham']])) ?>#reviews">Đánh giá <?= h($prompt['tenSanPham']) ?> <span aria-hidden="true">→</span></a></li><?php endforeach; ?></ul>
    </aside>
  <?php endif; ?>

  <?php $tabs = [
    'all' => 'Tất cả',
    Order::STATUS_PENDING => 'Chờ xác nhận',
    Order::STATUS_PREPARING => 'Đang chuẩn bị',
    Order::STATUS_DONE => 'Hoàn thành',
    Order::STATUS_CANCELLED => 'Đã hủy',
  ]; ?>
  <nav class="my-order-tabs" aria-label="Lọc đơn hàng">
    <?php foreach ($tabs as $key => $label): ?>
      <a href="<?= h(url('Order', 'index', ['status' => $key])) ?>" class="<?= $statusFilter === $key ? 'active' : '' ?>" <?= $statusFilter === $key ? 'aria-current="page"' : '' ?>><?= h($label) ?><span><?= (int)$orderCounts[$key] ?></span></a>
    <?php endforeach; ?>
  </nav>

  <?php if (!$orders): ?>
    <div class="my-orders-empty"><span aria-hidden="true">☕</span><h2><?= $allOrders ? 'Chưa có đơn ở trạng thái này' : 'Bạn chưa có đơn hàng nào' ?></h2><p><?= $allOrders ? 'Chọn tab khác để xem các đơn hàng của bạn.' : 'Khi bạn đặt món, đơn hàng sẽ xuất hiện tại đây.' ?></p><?php if (!$allOrders): ?><a class="btn" href="<?= h(url('Product')) ?>">Khám phá thực đơn</a><?php endif; ?></div>
  <?php else: ?>
    <div class="my-order-list">
      <?php foreach ($orders as $o): ?>
        <?php $detailUrl = url('Order', 'detail', ['id' => (int)$o['maDonHang']]); ?>
        <article class="my-order-card">
          <header class="my-order-card-head"><a href="<?= h($detailUrl) ?>"><span class="my-order-shop-mark" aria-hidden="true">◒</span><strong>Nâu Coffee</strong><span class="my-order-number">Đơn #<?= (int)$o['maDonHang'] ?></span></a><span class="status status-<?= h($o['trangThai']) ?>"><?= h(Order::statusLabel($o['trangThai'])) ?></span></header>
          <a class="my-order-items" href="<?= h($detailUrl) ?>">
            <?php foreach ($o['items'] as $item): ?>
              <?php $image = productImage($item['hinhAnh']); ?>
              <div class="my-order-item">
                <?php if ($image): ?><img src="<?= h($image) ?>" alt="<?= h($item['tenSanPham']) ?>"><?php else: ?><span class="my-order-item-placeholder" aria-hidden="true">☕</span><?php endif; ?>
                <span class="my-order-item-name"><strong><?= h($item['tenSanPham']) ?></strong><small>Số lượng: <?= (int)$item['soLuong'] ?></small></span>
                <strong class="my-order-item-price"><?= h(formatPrice((int)$item['donGia'] * (int)$item['soLuong'])) ?></strong>
              </div>
            <?php endforeach; ?>
          </a>
          <div class="my-order-summary"><span><?= h(date('d/m/Y · H:i', strtotime($o['ngayDat']))) ?> <i>·</i> <?= (int)$o['soMon'] ?> món</span><strong>Thành tiền: <b><?= h(formatPrice($o['tongTien'])) ?></b></strong></div>
          <footer class="my-order-actions">
            <?php if (Order::canCancel($o['trangThai'])): ?><form method="post" action="<?= h(url('Order', 'cancel')) ?>" onsubmit="return confirm('Bạn có chắc muốn hủy đơn hàng này?');"><?= csrfField() ?><input type="hidden" name="id" value="<?= (int)$o['maDonHang'] ?>"><button class="btn btn-ghost" type="submit">Hủy đơn</button></form><?php endif; ?>
            <form method="post" action="<?= h(url('Order', 'repurchase')) ?>"><?= csrfField() ?><input type="hidden" name="id" value="<?= (int)$o['maDonHang'] ?>"><button class="btn btn-ghost" type="submit">Mua lại</button></form>
            <a class="btn" href="<?= h($detailUrl) ?>">Xem chi tiết</a>
          </footer>
        </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>
<?php require __DIR__ . '/../layout/footer.php'; ?>
