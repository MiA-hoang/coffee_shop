<?php require __DIR__ . '/../layout/header.php'; ?>
<p class="back"><a href="<?= h(url('Cart')) ?>">← Quay lại giỏ hàng</a></p>
<h1>Thanh toán</h1>
<?php if (!empty($errors)): ?>
  <div class="errors"><?php foreach ($errors as $e): ?><p><?= h($e) ?></p><?php endforeach; ?></div>
<?php endif; ?>

<div class="checkout">
  <form method="post" action="<?= h(url('Order', 'place')) ?>" class="checkout-form">
    <?= csrfField() ?>
    <h2>Thông tin nhận hàng</h2>
    <div class="field">
      <label for="tenKhach">Họ và tên</label>
      <input id="tenKhach" name="tenKhach" type="text" maxlength="100" required value="<?= h($old['tenKhach']) ?>">
    </div>
    <div class="field">
      <label for="soDienThoai">Số điện thoại</label>
      <input id="soDienThoai" name="soDienThoai" type="tel" maxlength="20" required value="<?= h($old['soDienThoai']) ?>">
    </div>
    <div class="field">
      <label for="diaChi">Địa chỉ giao hàng</label>
      <input id="diaChi" name="diaChi" type="text" maxlength="255" required value="<?= h($old['diaChi']) ?>">
    </div>
    <div class="field">
      <label for="ghiChu">Ghi chú (không bắt buộc)</label>
      <textarea id="ghiChu" name="ghiChu" rows="3" maxlength="500"><?= h($old['ghiChu']) ?></textarea>
    </div>

    <h2>Phương thức thanh toán</h2>
    <label class="pay-option">
      <input type="radio" name="phuongThucThanhToan" value="COD"<?= ($old['phuongThucThanhToan'] ?? 'COD') !== 'QR' ? ' checked' : '' ?>>
      <span><?= h(Order::paymentLabel('COD')) ?></span>
    </label>
    <label class="pay-option">
      <input type="radio" name="phuongThucThanhToan" value="QR"<?= ($old['phuongThucThanhToan'] ?? '') === 'QR' ? ' checked' : '' ?>>
      <span><?= h(Order::paymentLabel('QR')) ?> <small>(mã QR hiện sau khi đặt hàng)</small></span>
    </label>

    <button class="btn" type="submit">Xác nhận đặt hàng</button>
  </form>

  <aside class="cart-summary">
    <h2>Đơn hàng của bạn</h2>
    <ul class="summary-lines">
      <?php foreach ($lines as $line): ?>
        <li>
          <span><?= h($line['item']['tenSanPham']) ?> × <?= (int)$line['soLuong'] ?></span>
          <span><?= h(formatPrice($line['thanhTien'])) ?></span>
        </li>
      <?php endforeach; ?>
    </ul>
    <p class="cart-total"><span>Tổng cộng</span><strong><?= h(formatPrice($total)) ?></strong></p>
  </aside>
</div>
<?php require __DIR__ . '/../layout/footer.php'; ?>
