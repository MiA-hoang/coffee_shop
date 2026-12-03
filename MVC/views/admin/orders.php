<?php require __DIR__ . '/../layout/header.php'; ?>
<div class="admin-layout">
<?php require __DIR__ . '/_sidebar.php'; ?>
<section class="admin-content">
  <p class="admin-eyebrow">VẬN HÀNH CỬA HÀNG</p>
  <h1>Đơn hàng</h1>
  <p class="admin-subtitle">Đơn mới đặt được hiển thị đầu tiên.</p>
  <?php if (!$orders): ?>
    <div class="admin-empty"><span>▤</span><h2>Chưa có đơn hàng</h2><p>Đơn hàng mới của khách sẽ xuất hiện tại đây.</p></div>
  <?php else: ?>
  <div class="admin-table-wrap"><table class="admin-table">
    <thead><tr><th>Mã đơn</th><th>Khách hàng</th><th>Ngày đặt</th><th>Tổng tiền</th><th>Trạng thái</th><th></th></tr></thead>
    <tbody><?php foreach ($orders as $index => $o): ?>
      <tr<?= $index === 0 ? ' class="latest-order"' : '' ?>>
        <td><strong>#<?= (int)$o['maDonHang'] ?></strong><?php if ($index === 0): ?><span class="latest-tag">MỚI NHẤT</span><?php endif; ?></td>
        <td><?= h($o['tenKhach']) ?><small><?= h($o['soDienThoai']) ?></small></td>
        <td><?= h(date('d/m/Y H:i', strtotime($o['ngayDat']))) ?></td>
        <td><strong><?= h(formatPrice($o['tongTien'])) ?></strong></td>
        <td><form class="admin-status-form" method="post" action="<?= h(url('Admin', 'updateOrderStatus')) ?>">
          <?= csrfField() ?><input type="hidden" name="id" value="<?= (int)$o['maDonHang'] ?>"><input type="hidden" name="returnTo" value="orders">
          <select name="trangThai" aria-label="Trạng thái đơn #<?= (int)$o['maDonHang'] ?>">
            <?php foreach (Order::STATUSES as $code => $label): ?><option value="<?= h($code) ?>"<?= $o['trangThai'] === $code ? ' selected' : '' ?>><?= h($label) ?></option><?php endforeach; ?>
          </select><button type="submit">Lưu</button>
        </form></td>
        <td><a class="admin-view-link" href="<?= h(url('Admin', 'orderDetail', ['id' => (int)$o['maDonHang']])) ?>">Chi tiết →</a></td>
      </tr>
    <?php endforeach; ?></tbody>
  </table></div>
  <?php endif; ?>
</section>
</div>
<?php require __DIR__ . '/../layout/footer.php'; ?>
