<?php require __DIR__ . '/../layout/header.php'; ?>
<h1>Giỏ hàng</h1>
<?php if (!empty($flash)): ?>
  <?php if ($flash['type'] === 'error'): ?>
    <div class="errors"><p><?= h($flash['msg']) ?></p></div>
  <?php else: ?>
    <p class="notice"><?= h($flash['msg']) ?></p>
  <?php endif; ?>
<?php endif; ?>

<?php if (!$lines): ?>
  <p class="empty">Giỏ hàng của bạn đang trống.</p>
  <p><a class="btn" href="<?= h(url('Product')) ?>">Xem thực đơn</a></p>
<?php else: ?>
<div class="cart">
  <ul class="cart-list">
    <?php foreach ($lines as $line): ?>
      <?php
        $item = $line['item'];
        $img = productImage($item['hinhAnh'] ?? null);
        $detailUrl = url('Product', 'detail', ['id' => (int)$item['maSanPham']]);
      ?>
      <li class="cart-row">
        <a class="cart-thumb" href="<?= h($detailUrl) ?>">
          <?php if ($img): ?><img src="<?= h($img) ?>" alt="<?= h($item['tenSanPham']) ?>"><?php else: ?><span class="cart-thumb-empty" aria-hidden="true"></span><?php endif; ?>
        </a>
        <div class="cart-info">
          <a class="cart-name" href="<?= h($detailUrl) ?>"><?= h($item['tenSanPham']) ?></a>
          <span class="cart-unit"><?= h(formatPrice($item['gia'])) ?></span>
        </div>
        <form method="post" action="<?= h(url('Cart', 'update')) ?>" class="cart-qty">
          <?= csrfField() ?>
          <input type="hidden" name="id" value="<?= (int)$item['maSanPham'] ?>">
          <input type="number" name="qty" value="<?= (int)$line['soLuong'] ?>" min="1" max="<?= (int)CartController::MAX_QTY ?>" aria-label="Số lượng <?= h($item['tenSanPham']) ?>">
          <button class="btn btn-ghost" type="submit">Cập nhật</button>
        </form>
        <strong class="cart-sub"><?= h(formatPrice($line['thanhTien'])) ?></strong>
        <form method="post" action="<?= h(url('Cart', 'remove')) ?>" class="cart-remove">
          <?= csrfField() ?>
          <input type="hidden" name="id" value="<?= (int)$item['maSanPham'] ?>">
          <button class="btn btn-ghost" type="submit" aria-label="Xóa <?= h($item['tenSanPham']) ?> khỏi giỏ">Xóa</button>
        </form>
      </li>
    <?php endforeach; ?>
  </ul>

  <aside class="cart-summary">
    <h2>Tạm tính</h2>
    <p class="cart-total"><span>Tổng cộng</span><strong><?= h(formatPrice($total)) ?></strong></p>
    <?php if (!currentUser()): ?>
      <p class="notice">Bạn cần <a href="<?= h(url('Auth', 'login')) ?>">đăng nhập</a> để thanh toán.</p>
    <?php endif; ?>
    <a class="btn" href="<?= h(url('Order', 'checkout')) ?>">Tiến hành thanh toán</a>
    <p class="cart-continue"><a href="<?= h(url('Product')) ?>">← Tiếp tục chọn món</a></p>
  </aside>
</div>
<?php endif; ?>
<?php require __DIR__ . '/../layout/footer.php'; ?>
