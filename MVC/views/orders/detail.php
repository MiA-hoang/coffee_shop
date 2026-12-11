<?php
require __DIR__ . '/../layout/header.php';
$steps = ['cho_xac_nhan', 'dang_chuan_bi', 'hoan_thanh'];
$cur = array_search($order['trangThai'], $steps, true);
if ($cur === false) $cur = 0;
?>
<p class="back"><a href="<?= h(url('Order')) ?>">← Đơn hàng của tôi</a></p>
<h1>Đơn #<?= (int)$order['maDonHang'] ?></h1>
<?php if (!empty($flash)): ?>
  <?php if ($flash['type'] === 'error'): ?>
    <div class="errors"><p><?= h($flash['msg']) ?></p></div>
  <?php else: ?>
    <p class="notice"><?= h($flash['msg']) ?></p>
  <?php endif; ?>
<?php endif; ?>

<?php if ($order['trangThai'] === 'da_huy'): ?>
  <p class="status status-da_huy">Đơn hàng đã được hủy</p>
<?php else: ?>
  <ol class="tracker" aria-label="Tiến trình đơn hàng">
    <?php foreach ($steps as $i => $code): ?>
      <li class="<?= $i < $cur ? 'is-done' : ($i === $cur ? 'is-current' : '') ?>"><?= h(Order::statusLabel($code)) ?></li>
    <?php endforeach; ?>
  </ol>
<?php endif; ?>

<?php if (!empty($qr)): ?>
<section class="qr-panel" aria-label="Thanh toán bằng mã QR">
  <img class="qr-img" src="<?= h($qr['img']) ?>" alt="Mã QR thanh toán đơn #<?= (int)$order['maDonHang'] ?>" width="260" loading="lazy">
  <div class="qr-info">
    <h2>Quét mã QR để thanh toán</h2>
    <p>Mở app ngân hàng, chọn quét mã QR. Số tiền và nội dung đã được điền sẵn.</p>
    <dl class="order-info">
      <dt>Ngân hàng</dt><dd><?= h($qr['bank']) ?></dd>
      <dt>Số tài khoản</dt><dd><?= h($qr['accountNo']) ?></dd>
      <dt>Chủ tài khoản</dt><dd><?= h($qr['accountName']) ?></dd>
      <dt>Số tiền</dt><dd><strong><?= h(formatPrice($qr['amount'])) ?></strong></dd>
      <dt>Nội dung</dt><dd><strong><?= h($qr['content']) ?></strong></dd>
    </dl>
    <p class="notice">Vui lòng giữ nguyên nội dung chuyển khoản. Quán sẽ xác nhận đơn sau khi nhận được tiền.</p>
  </div>
</section>
<?php endif; ?>

<div class="order-detail">
  <section>
    <h2>Món đã đặt</h2>
    <ul class="summary-lines">
      <?php foreach ($order['items'] as $it): ?>
        <li>
          <span><?= h($it['tenSanPham']) ?> × <?= (int)$it['soLuong'] ?> <small>(<?= h(formatPrice($it['donGia'])) ?>)</small></span>
          <span><?= h(formatPrice((int)$it['soLuong'] * (int)$it['donGia'])) ?></span>
        </li>
      <?php endforeach; ?>
    </ul>
    <p class="cart-total"><span>Tổng cộng</span><strong><?= h(formatPrice($order['tongTien'])) ?></strong></p>
  </section>

  <section>
    <h2>Thông tin đơn</h2>
    <dl class="order-info">
      <dt>Ngày đặt</dt><dd><?= h(date('d/m/Y H:i', strtotime($order['ngayDat']))) ?></dd>
      <dt>Người nhận</dt><dd><?= h($order['tenKhach']) ?></dd>
      <dt>Số điện thoại</dt><dd><?= h($order['soDienThoai']) ?></dd>
      <dt>Địa chỉ</dt><dd><?= h($order['diaChi'] ?? 'Chưa có') ?></dd>
      <dt>Thanh toán</dt><dd><?= h(Order::paymentLabel($order['phuongThucThanhToan'])) ?></dd>
      <dt>Tình trạng</dt><dd><?= h(Order::paymentStatus($order['phuongThucThanhToan'], $order['trangThai'])) ?></dd>
      <?php if (!empty($order['ghiChu'])): ?><dt>Ghi chú</dt><dd><?= h($order['ghiChu']) ?></dd><?php endif; ?>
    </dl>

    <?php if (Order::canCancel($order['trangThai'])): ?>
      <form method="post" action="<?= h(url('Order', 'cancel')) ?>" onsubmit="return confirm('Bạn chắc chắn muốn hủy đơn này?');">
        <?= csrfField() ?>
        <input type="hidden" name="id" value="<?= (int)$order['maDonHang'] ?>">
        <button class="btn btn-ghost btn-danger" type="submit">Hủy đơn hàng</button>
      </form>
    <?php elseif ($order['trangThai'] !== 'da_huy'): ?>
      <p class="notice">Quán đã tiếp nhận đơn nên không thể hủy trực tuyến. Vui lòng liên hệ quán nếu cần hỗ trợ.</p>
    <?php endif; ?>
    <?php if ($order['trangThai'] !== 'da_huy'): ?>
      <p><a class="btn btn-ghost" href="<?= h(url('Order', 'invoice', ['id' => (int)$order['maDonHang']])) ?>">Tải hóa đơn PDF</a></p>
    <?php endif; ?>
    <form method="post" action="<?= h(url('Order','repurchase')) ?>" class="order-repurchase-form">
      <?= csrfField() ?><input type="hidden" name="id" value="<?= (int)$order['maDonHang'] ?>">
      <button class="btn" type="submit">Mua lại đơn này</button>
    </form>
  </section>
</div>
<?php require __DIR__ . '/../layout/footer.php'; ?>
