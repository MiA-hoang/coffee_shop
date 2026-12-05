<?php
/**
 * @var array $order        Đơn hàng
 * @var array $items        Các món trong đơn
 * @var array $nextStatuses Các trạng thái được phép chuyển tiếp
 */
require __DIR__ . '/../layout/header.php';
?>
<div class="admin-layout">
<?php require __DIR__ . '/_sidebar.php'; ?>
<section class="admin-content">
  <a class="admin-back" href="<?= h(url('Admin', 'orders')) ?>">← Danh sách đơn hàng</a>
  <p class="admin-eyebrow">CHI TIẾT ĐƠN HÀNG</p>
  <h1>Đơn #<?= (int)$order['maDonHang'] ?></h1>

  <?php if (!empty($_SESSION['adminFlash'])): $flash = $_SESSION['adminFlash']; unset($_SESSION['adminFlash']); ?>
    <p class="<?= $flash['type'] === 'error' ? 'errors' : 'notice' ?>"><?= h($flash['message']) ?></p>
  <?php endif; ?>

  <div class="admin-order-grid">
    <section class="admin-panel"><h2>Món đã đặt</h2>
      <?php foreach ($items as $item): ?><div class="admin-order-item"><span><?= h($item['tenSanPham'] ?? 'Sản phẩm đã ngừng bán') ?> × <?= (int)$item['soLuong'] ?></span><strong><?= h(formatPrice((int)$item['donGia'] * (int)$item['soLuong'])) ?></strong></div><?php endforeach; ?>
      <div class="admin-order-total"><span>Tổng cộng</span><strong><?= h(formatPrice($order['tongTien'])) ?></strong></div>
    </section>
    <section class="admin-panel"><h2>Thông tin nhận hàng</h2>
      <dl class="order-info">
        <dt>Khách hàng</dt><dd><?= h($order['tenKhach']) ?></dd>
        <dt>Điện thoại</dt><dd><?= h($order['soDienThoai']) ?></dd>
        <dt>Địa chỉ</dt><dd><?= h($order['diaChi'] ?? 'Chưa có') ?></dd>
        <dt>Ghi chú</dt><dd><?= h($order['ghiChu'] ?? 'Không có') ?></dd>
        <dt>Ngày đặt</dt><dd><?= h(date('d/m/Y H:i', strtotime($order['ngayDat']))) ?></dd>
        <dt>Thanh toán</dt><dd><?= h(Order::paymentLabel($order['phuongThucThanhToan'])) ?></dd>
        <dt>Trạng thái</dt><dd><span class="status status-<?= h($order['trangThai']) ?>"><?= h(Order::statusLabel($order['trangThai'])) ?></span></dd>
      </dl>
      <?php if (!$nextStatuses): ?>
        <p class="admin-muted">Đơn đã ở trạng thái cuối nên không thể thay đổi.</p>
      <?php else: ?>
      <form class="admin-status-form admin-status-form-detail" method="post" action="<?= h(url('Admin', 'updateOrderStatus')) ?>" onsubmit="var s=this.trangThai.value;return s==='da_huy'?confirm('Xác nhận HỦY đơn #<?= (int)$order['maDonHang'] ?>? Thao tác này không thể hoàn tác.'):s==='hoan_thanh'?confirm('Xác nhận đơn #<?= (int)$order['maDonHang'] ?> đã HOÀN THÀNH? Thao tác này không thể hoàn tác.'):true;">
        <?= csrfField() ?><input type="hidden" name="id" value="<?= (int)$order['maDonHang'] ?>"><input type="hidden" name="returnTo" value="detail">
        <label for="order-status">Chuyển sang trạng thái</label>
        <select id="order-status" name="trangThai"><?php foreach ($nextStatuses as $code): ?><option value="<?= h($code) ?>"><?= h(Order::statusLabel($code)) ?></option><?php endforeach; ?></select>
        <button type="submit">Lưu trạng thái</button>
      </form>
      <?php endif; ?>
    </section>
  </div>
</section>
</div>
<?php require __DIR__ . '/../layout/footer.php'; ?>
