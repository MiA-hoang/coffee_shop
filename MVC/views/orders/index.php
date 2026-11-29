<?php require __DIR__ . '/../layout/header.php'; ?>
<h1>Đơn hàng của tôi</h1>
<?php if (!empty($flash)): ?>
  <?php if ($flash['type'] === 'error'): ?>
    <div class="errors"><p><?= h($flash['msg']) ?></p></div>
  <?php else: ?>
    <p class="notice"><?= h($flash['msg']) ?></p>
  <?php endif; ?>
<?php endif; ?>

<?php if (!$orders): ?>
  <p class="empty">Bạn chưa có đơn hàng nào.</p>
  <p><a class="btn" href="<?= h(url('Product')) ?>">Xem thực đơn</a></p>
<?php else: ?>
  <ul class="order-list">
    <?php foreach ($orders as $o): ?>
      <?php $detailUrl = url('Order', 'detail', ['id' => (int)$o['maDonHang']]); ?>
      <li class="order-card">
        <div class="order-top">
          <a class="order-id" href="<?= h($detailUrl) ?>">Đơn #<?= (int)$o['maDonHang'] ?></a>
          <span class="status status-<?= h($o['trangThai']) ?>"><?= h(Order::statusLabel($o['trangThai'])) ?></span>
        </div>
        <p class="order-meta">
          <?= h(date('d/m/Y H:i', strtotime($o['ngayDat']))) ?> · <?= (int)$o['soMon'] ?> món ·
          <strong><?= h(formatPrice($o['tongTien'])) ?></strong>
        </p>
        <a class="btn btn-ghost" href="<?= h($detailUrl) ?>">Xem chi tiết</a>
      </li>
    <?php endforeach; ?>
  </ul>
<?php endif; ?>
<?php require __DIR__ . '/../layout/footer.php'; ?>
