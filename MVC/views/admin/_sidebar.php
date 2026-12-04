<aside class="admin-sidebar" aria-label="Điều hướng quản trị">
  <a class="admin-brand" href="<?= h(url('Admin')) ?>"><span class="brand-mark"><svg viewBox="0 0 32 32" aria-hidden="true"><ellipse cx="16" cy="16" rx="9" ry="13" transform="rotate(35 16 16)" fill="currentColor"/><path d="M9 8c6 4 8 10 14 16" stroke="#241810" stroke-width="2" fill="none" stroke-linecap="round"/></svg></span><span><strong>Nâu Coffee</strong></span></a>
  <nav class="admin-sidebar-nav" aria-label="Chức năng quản trị">
  <p class="admin-sidebar-title">QUẢN LÝ</p>
  <a class="<?= ($currentController ?? ($_GET['controller'] ?? '')) === 'Admin' && ($_GET['action'] ?? 'index') === 'index' ? 'active' : '' ?>" href="<?= h(url('Admin')) ?>"><span>▦</span>Tổng quan</a>
  <a class="<?= in_array($_GET['action'] ?? '', ['orders', 'orderDetail'], true) ? 'active' : '' ?>" href="<?= h(url('Admin', 'orders')) ?>"><span>▤</span>Đơn hàng</a>
  <a class="<?= ($_GET['action'] ?? '') === 'adminReviews' ? 'active' : '' ?>" href="<?= h(url('Product', 'adminReviews')) ?>"><span>☆</span>Đánh giá<?php if ($unansweredReviewCount > 0): ?><em class="admin-notification-count" aria-label="<?= (int)$unansweredReviewCount ?> đánh giá chưa phản hồi"><?= (int)$unansweredReviewCount ?></em><?php endif; ?></a>
  <a class="<?= in_array($_GET['action'] ?? '', ['customers', 'customerDetail'], true) ? 'active' : '' ?>" href="<?= h(url('Admin', 'customers')) ?>"><span>♙</span>Khách hàng</a>
  <a class="<?= ($currentController ?? '') === 'Product' && !in_array($_GET['action'] ?? '', ['report','adminReviews','respondReview','deleteReview'], true) ? 'active' : '' ?>" href="<?= h(url('Product')) ?>"><span>◇</span>Sản phẩm</a>
  <a class="<?= ($currentController ?? '') === 'Category' ? 'active' : '' ?>" href="<?= h(url('Category')) ?>"><span>▧</span>Danh mục</a>
  <p class="admin-sidebar-title admin-sidebar-section">BÁO CÁO</p>
  <a class="<?= ($_GET['action'] ?? '') === 'report' ? 'active' : '' ?>" href="<?= h(url('Admin', 'report')) ?>"><span>▥</span>Thống kê bán hàng</a>
  <a class="admin-sidebar-add" href="<?= h(url('Product', 'create')) ?>"><span>＋</span>Thêm món mới</a>
  </nav>
  <div class="admin-sidebar-user"><span class="admin-avatar"><?= h(mb_substr(currentUser()['hoTen'] ?? 'A', 0, 1, 'UTF-8')) ?></span><span><strong><?= h(currentUser()['hoTen'] ?? 'Quản trị viên') ?></strong><small>Quản trị viên</small></span><form method="post" action="<?= h(url('Auth', 'logout')) ?>"><?= csrfField() ?><button type="submit">Thoát</button></form></div>
</aside>
