<?php
require __DIR__ . '/../layout/header.php';
/** @var array $customers */
?>
<div class="admin-layout">
<?php require __DIR__ . '/_sidebar.php'; ?>
<div class="admin-main"><div class="container page">
  <p class="admin-eyebrow">QUẢN LÝ TÀI KHOẢN</p><h1>Khách hàng</h1>
  <p class="admin-subtitle">Tra cứu hồ sơ và lịch sử mua hàng của khách.</p>
  <form class="admin-customer-search" method="get"><input type="hidden" name="controller" value="Admin"><input type="hidden" name="action" value="customers"><input name="q" value="<?= h($q) ?>" placeholder="Tìm tên, email, số điện thoại"><button type="submit">Tìm kiếm</button></form>
  <?php if (!$customers): ?><div class="admin-empty"><span>♙</span><h2>Chưa có khách hàng phù hợp</h2></div><?php else: ?>
  <div class="admin-table-wrap"><table class="admin-table"><thead><tr><th>Khách hàng</th><th>Tài khoản</th><th>Liên hệ</th><th>Số đơn</th><th>Đã chi</th><th></th></tr></thead><tbody>
  <?php foreach ($customers as $customer): ?><tr><td><strong><?= h($customer['hoTen']) ?></strong></td><td><?= h($customer['tenDangNhap']) ?></td><td><?= h($customer['email'] ?: '—') ?><small><?= h($customer['soDienThoai'] ?: 'Chưa có số điện thoại') ?></small></td><td><?= (int)$customer['soDon'] ?></td><td><?= h(formatPrice($customer['tongMua'])) ?></td><td><a class="admin-view-link" href="<?= h(url('Admin','customerDetail',['id'=>(int)$customer['maNguoiDung']])) ?>">Hồ sơ →</a></td></tr><?php endforeach; ?>
  </tbody></table></div><?php endif; ?>
</div></div>
</div>
<?php require __DIR__ . '/../layout/footer.php'; ?>