<?php
/**
 * @var array  $orders       Danh sách đơn đã lọc (AdminController::orders)
 * @var array  $filters      status|from|to|q đã được kiểm tra
 * @var array  $statusCounts Số đơn theo từng trạng thái
 * @var int    $totalCount   Tổng số đơn
 * @var bool   $isFiltered   Có đang áp dụng bộ lọc không
 * @var int    $matchedCount Số đơn khớp bộ lọc (mọi trang)
 * @var int    $page, $pageCount Trang hiện tại / tổng số trang
 * @var string $exportUrl    Link xuất CSV theo bộ lọc
 */
require __DIR__ . '/../layout/header.php';
?>
<div class="admin-layout">
<?php require __DIR__ . '/_sidebar.php'; ?>
<section class="admin-content">
  <p class="admin-eyebrow">VẬN HÀNH CỬA HÀNG</p>
  <h1>Đơn hàng</h1>
  <p class="admin-subtitle">Đơn mới đặt được hiển thị đầu tiên.</p>

  <?php if (!empty($_SESSION['adminFlash'])): $flash = $_SESSION['adminFlash']; unset($_SESSION['adminFlash']); ?>
    <p class="<?= $flash['type'] === 'error' ? 'errors' : 'notice' ?>"><?= h($flash['message']) ?></p>
  <?php endif; ?>

  <?php // Lọc nhanh theo trạng thái (giữ nguyên ngày + từ khóa đang chọn) ?>
  <?php $keep = array_filter(['from' => $filters['from'], 'to' => $filters['to'], 'q' => $filters['q']], static function ($v) { return $v !== ''; }); ?>
  <nav class="review-admin-filters" aria-label="Lọc nhanh theo trạng thái">
    <a class="<?= $filters['status'] === '' ? 'active' : '' ?>" href="<?= h(url('Admin', 'orders', $keep)) ?>">Tất cả (<?= (int)$totalCount ?>)</a>
    <?php foreach (Order::STATUSES as $code => $label): ?>
      <a class="<?= $filters['status'] === $code ? 'active' : '' ?>" href="<?= h(url('Admin', 'orders', ['status' => $code] + $keep)) ?>"><?= h($label) ?> (<?= (int)$statusCounts[$code] ?>)</a>
    <?php endforeach; ?>
  </nav>

  <form class="admin-filter-bar" method="get" action="index.php">
    <input type="hidden" name="controller" value="Admin"><input type="hidden" name="action" value="orders">
    <label>Trạng thái
      <select name="status">
        <option value="">Tất cả</option>
        <?php foreach (Order::STATUSES as $code => $label): ?><option value="<?= h($code) ?>"<?= $filters['status'] === $code ? ' selected' : '' ?>><?= h($label) ?></option><?php endforeach; ?>
      </select>
    </label>
    <label>Từ ngày<input type="date" name="from" value="<?= h($filters['from']) ?>"></label>
    <label>Đến ngày<input type="date" name="to" value="<?= h($filters['to']) ?>"></label>
    <label class="admin-filter-search">Tìm kiếm<input type="search" name="q" maxlength="100" placeholder="Mã đơn, tên hoặc SĐT" value="<?= h($filters['q']) ?>"></label>
    <div class="admin-filter-actions">
      <button type="submit">Lọc</button>
      <?php if ($isFiltered): ?><a class="admin-view-link" href="<?= h(url('Admin', 'orders')) ?>">Xóa lọc</a><?php endif; ?>
    </div>
  </form>

  <p class="admin-filter-summary">
    <?= $isFiltered ? 'Tìm thấy' : 'Có' ?> <strong><?= (int)$matchedCount ?></strong> đơn<?= $pageCount > 1 ? ' · trang ' . (int)$page . '/' . (int)$pageCount : '' ?>.
    <?php if ($orders): ?><a class="admin-view-link" href="<?= h($exportUrl) ?>">⭳ Xuất CSV</a><?php endif; ?>
  </p>

  <?php if (!$orders): ?>
    <div class="admin-empty"><span>▤</span>
      <?php if ($isFiltered): ?><h2>Không có đơn khớp bộ lọc</h2><p>Thử đổi trạng thái, khoảng ngày hoặc từ khóa.</p>
      <?php else: ?><h2>Chưa có đơn hàng</h2><p>Đơn hàng mới của khách sẽ xuất hiện tại đây.</p><?php endif; ?>
    </div>
  <?php else: ?>
  <div class="admin-table-wrap"><table class="admin-table">
    <thead><tr><th>Mã đơn</th><th>Khách hàng</th><th>Ngày đặt</th><th>Tổng tiền</th><th>Trạng thái</th><th></th></tr></thead>
    <tbody><?php foreach ($orders as $index => $o):
      $next = Order::allowedTransitions($o['trangThai']);
      $isLatest = ($index === 0 && $page === 1 && !$isFiltered); // chỉ đơn đầu tiên của trang 1 khi không lọc ?>
      <tr<?= $isLatest ? ' class="latest-order"' : '' ?>>
        <td><strong>#<?= (int)$o['maDonHang'] ?></strong><?php if ($isLatest): ?><span class="latest-tag">MỚI NHẤT</span><?php endif; ?></td>
        <td><?= h($o['tenKhach']) ?><small><?= h($o['soDienThoai']) ?></small></td>
        <td><?= h(date('d/m/Y H:i', strtotime($o['ngayDat']))) ?></td>
        <td class="col-money"><strong><?= h(formatPrice($o['tongTien'])) ?></strong></td>
        <td>
          <?php if (!$next): ?>
            <span class="status status-<?= h($o['trangThai']) ?>"><?= h(Order::statusLabel($o['trangThai'])) ?></span>
          <?php else: ?>
          <form class="admin-status-form" method="post" action="<?= h(url('Admin', 'updateOrderStatus')) ?>" onsubmit="var s=this.trangThai.value;return s==='da_huy'?confirm('Xác nhận HỦY đơn #<?= (int)$o['maDonHang'] ?>? Thao tác này không thể hoàn tác.'):s==='hoan_thanh'?confirm('Xác nhận đơn #<?= (int)$o['maDonHang'] ?> đã HOÀN THÀNH? Thao tác này không thể hoàn tác.'):true;">
            <?= csrfField() ?><input type="hidden" name="id" value="<?= (int)$o['maDonHang'] ?>"><input type="hidden" name="returnTo" value="orders">
            <?php foreach ($filters as $k => $v): if ($v !== ''): ?><input type="hidden" name="f_<?= h($k) ?>" value="<?= h($v) ?>"><?php endif; endforeach; ?>
            <input type="hidden" name="f_page" value="<?= (int)$page ?>">
            <span class="status status-<?= h($o['trangThai']) ?>"><?= h(Order::statusLabel($o['trangThai'])) ?></span>
            <select name="trangThai" aria-label="Chuyển trạng thái đơn #<?= (int)$o['maDonHang'] ?>">
              <?php foreach ($next as $code): ?><option value="<?= h($code) ?>">→ <?= h(Order::statusLabel($code)) ?></option><?php endforeach; ?>
            </select><button type="submit">Lưu</button>
          </form>
          <?php endif; ?>
        </td>
        <td><a class="admin-view-link" href="<?= h(url('Admin', 'orderDetail', ['id' => (int)$o['maDonHang']])) ?>">Chi tiết →</a></td>
      </tr>
    <?php endforeach; ?></tbody>
  </table></div>
  <?php if ($pageCount > 1): $pageKeep = array_filter($filters, static function ($v) { return $v !== ''; }); ?>
  <nav class="admin-pagination" aria-label="Phân trang đơn hàng">
    <?php if ($page > 1): ?><a href="<?= h(url('Admin', 'orders', $pageKeep + ['page' => $page - 1])) ?>">← Trước</a><?php endif; ?>
    <?php for ($i = max(1, $page - 2); $i <= min($pageCount, $page + 2); $i++): ?>
      <a class="<?= $i === $page ? 'active' : '' ?>" href="<?= h(url('Admin', 'orders', $pageKeep + ['page' => $i])) ?>"><?= $i ?></a>
    <?php endfor; ?>
    <?php if ($page < $pageCount): ?><a href="<?= h(url('Admin', 'orders', $pageKeep + ['page' => $page + 1])) ?>">Sau →</a><?php endif; ?>
  </nav>
  <?php endif; ?>
  <?php endif; ?>
</section>
</div>
<?php require __DIR__ . '/../layout/footer.php'; ?>
