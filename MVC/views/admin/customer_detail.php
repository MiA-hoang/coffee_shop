<?php require __DIR__ . '/../layout/header.php'; ?>
<div class="admin-layout">
<?php require __DIR__ . '/_sidebar.php'; ?>
<div class="admin-main"><div class="container page">
  <a class="admin-back" href="<?= h(url('Admin','customers')) ?>">← Danh sách khách hàng</a>
  <p class="admin-eyebrow">HỒ SƠ KHÁCH HÀNG</p><h1><?= h($customer['hoTen']) ?></h1>
  <?php if (!empty($_SESSION['adminFlash'])): $flash=$_SESSION['adminFlash']; unset($_SESSION['adminFlash']); ?><p class="<?= $flash['type']==='error'?'errors':'notice' ?>"><?= h($flash['message']) ?></p><?php endif; ?>
  <section class="admin-panel admin-customer-edit"><h2>Thông tin liên hệ</h2>
    <form method="post" action="<?= h(url('Admin','updateCustomer')) ?>"><?= csrfField() ?><input type="hidden" name="id" value="<?= (int)$customer['maNguoiDung'] ?>">
      <div class="field"><label for="hoTen">Họ tên</label><input id="hoTen" name="hoTen" maxlength="100" value="<?= h($customer['hoTen']) ?>" required></div>
      <div class="field"><label for="email">Email</label><input id="email" name="email" type="email" maxlength="255" value="<?= h($customer['email'] ?? '') ?>"></div>
      <div class="field"><label for="soDienThoai">Số điện thoại</label><input id="soDienThoai" name="soDienThoai" maxlength="20" value="<?= h($customer['soDienThoai'] ?? '') ?>"></div>
      <button type="submit">Lưu thông tin</button>
    </form>
  </section>
  <section class="admin-panel admin-customer-orders"><div class="admin-panel-heading"><div><h2>Lịch sử đơn hàng</h2><p><?= count($orders) ?> đơn</p></div></div>
    <?php if (!$orders): ?><p class="admin-muted">Khách hàng chưa đặt đơn.</p><?php else: ?><div class="admin-table-wrap"><table class="admin-table"><thead><tr><th>Mã đơn</th><th>Ngày đặt</th><th>Tổng tiền</th><th>Trạng thái</th><th></th></tr></thead><tbody>
    <?php foreach ($orders as $order): ?><tr><td>#<?= (int)$order['maDonHang'] ?></td><td><?= h(date('d/m/Y H:i',strtotime($order['ngayDat']))) ?></td><td><?= h(formatPrice($order['tongTien'])) ?></td><td><span class="status status-<?= h($order['trangThai']) ?>"><?= h(Order::statusLabel($order['trangThai'])) ?></span></td><td><a class="admin-view-link" href="<?= h(url('Admin','orderDetail',['id'=>(int)$order['maDonHang']])) ?>">Mở đơn →</a></td></tr><?php endforeach; ?>
    </tbody></table></div><?php endif; ?>
  </section>
</div></div>
</div>
<?php require __DIR__ . '/../layout/footer.php'; ?>