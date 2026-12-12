<?php
// Đặt $pageTitle trong controller trước khi include file này.
// Đặt $fullWidth = true trước khi include để trang dùng toàn chiều rộng (trang chủ).
$currentController = isset($_GET['controller']) && is_string($_GET['controller']) ? $_GET['controller'] : 'Home';
$isAdmin = (currentUser()['vaiTro'] ?? '') === 'admin';
$unansweredReviewCount = 0;
if ($isAdmin) {
    require_once __DIR__ . '/../../config/database.php';
    try {
        $notificationDb = (new Database())->connect();
        $unansweredReviewCount = (int)$notificationDb->query("SELECT COUNT(*) FROM tblDanhGiaSanPham WHERE phanHoiAdmin IS NULL OR TRIM(phanHoiAdmin) = ''")->fetchColumn();
    } catch (Throwable $e) {
        $unansweredReviewCount = 0;
    }
}
$unreadNoticeCount = 0;
if (currentUser() && !$isAdmin) {
    require_once __DIR__ . '/../../config/database.php';
    require_once __DIR__ . '/../../repositories/reNotification.php';
    try {
        $unreadNoticeCount = (new reNotification((new Database())->connect()))->countUnread((int)currentUser()['maNguoiDung']);
    } catch (Throwable $e) {
        $unreadNoticeCount = 0; // chưa có bảng tblThongBao hoặc lỗi kết nối: không làm hỏng trang
    }
}
$adminShellOpen = $isAdmin && $currentController !== 'Admin';
$nav = $isAdmin
    ? ['Admin' => 'Quản trị', 'Product' => 'Sản phẩm']
    : ['Home' => 'Trang chủ', 'Product' => 'Thực đơn', 'Category' => 'Danh mục', 'Auth' => 'Đăng nhập'];
$fullWidth = $fullWidth ?? false;
$cartCount = array_sum($_SESSION['cart'] ?? []);
?><!doctype html>
<html lang="vi">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h(($pageTitle ?? 'Nâu Coffee') . ' – ' . SITE_NAME) ?></title>
<meta name="description" content="Nâu Coffee – quán cà phê rang xay thủ công, không gian yên tĩnh để chậm lại giữa ngày dài.">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600&family=Cormorant+Garamond:ital,wght@0,500;0,600;0,700;1,500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/style.css?v=33">
</head>
<body>
<header class="site-header">
  <div class="container header-inner">
    <a class="logo" href="<?= h(url('Home')) ?>" aria-label="<?= h(SITE_NAME) ?> – trang chủ">
      <svg viewBox="0 0 32 32" aria-hidden="true"><ellipse cx="16" cy="16" rx="9" ry="13" transform="rotate(35 16 16)" fill="currentColor"/><path d="M9 8c6 4 8 10 14 16" stroke="#fbf7f0" stroke-width="2" fill="none" stroke-linecap="round"/></svg>
      <?= h(SITE_NAME) ?>
    </a>

    <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="site-nav" aria-label="Mở menu">
      <span></span><span></span><span></span>
      <?php if ($unreadNoticeCount > 0): ?><i class="nav-toggle-dot" aria-hidden="true"></i><?php endif; ?>
    </button>

    <nav class="site-nav" id="site-nav" aria-label="Menu chính">
      <?php foreach ($nav as $controller => $label): if ($controller === 'Auth' && currentUser()) continue; ?>
        <a href="<?= h(url($controller, $controller === 'Auth' ? 'login' : 'index')) ?>"<?= $currentController === $controller ? ' aria-current="page"' : '' ?>><?= h($label) ?><?= ($controller === 'Cart' && $cartCount > 0) ? ' (' . (int)$cartCount . ')' : '' ?></a>
      <?php endforeach; ?>
      <?php if (currentUser()): ?>
        <?php if ((currentUser()['vaiTro'] ?? '') === 'admin'): ?>
          <a href="<?= h(url('Product', 'report')) ?>">Báo cáo</a>
        <?php endif; ?>
        <?php if (!$isAdmin): ?>
        <a href="<?= h(url('Order')) ?>"<?= $currentController === 'Order' ? ' aria-current="page"' : '' ?>>Đơn hàng</a>
        <a href="<?= h(url('Notification')) ?>"<?= $currentController === 'Notification' ? ' aria-current="page"' : '' ?> aria-label="Thông báo<?= $unreadNoticeCount > 0 ? ', ' . (int)$unreadNoticeCount . ' chưa đọc' : '' ?>">Thông báo<?php if ($unreadNoticeCount > 0): ?><span class="notice-badge"><?= $unreadNoticeCount > 99 ? '99+' : (int)$unreadNoticeCount ?></span><?php endif; ?></a>
        <?php endif; ?>
        <a class="account-nav-link" href="<?= h(url('Account', 'index')) ?>" aria-label="Thông tin tài khoản và lịch sử mua hàng"><?= h(currentUser()['hoTen']) ?></a>
        <form method="post" action="<?= h(url('Auth', 'logout')) ?>" class="inline-form">
          <?= csrfField() ?><button type="submit">Đăng xuất</button>
        </form>
      <?php endif; ?>
    </nav>
  </div>
</header>
<?php if (!$isAdmin): ?>
  <a class="floating-cart" href="<?= h(url('Cart')) ?>" aria-label="Mở giỏ hàng, <?= (int)$cartCount ?> sản phẩm">
    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 4h2l2.1 10.1a2 2 0 0 0 2 1.6h7.8a2 2 0 0 0 1.9-1.4L21 8H7"/><circle cx="10" cy="20" r="1.4"/><circle cx="18" cy="20" r="1.4"/></svg>
    <span class="floating-cart-label">Giỏ hàng</span>
    <?php if ($cartCount > 0): ?><span class="floating-cart-count"><?= (int)$cartCount ?></span><?php endif; ?>
  </a>
<?php endif; ?>
<?php if ($adminShellOpen): ?><div class="admin-layout admin-site-shell"><?php require __DIR__ . '/../admin/_sidebar.php'; ?><div class="admin-main"><?php endif; ?>
<main>
<?php if (!$fullWidth): ?><div class="container page"><?php endif; ?>
