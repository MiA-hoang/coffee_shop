<?php
/**
 * @var array  $notifications Thông báo của người dùng (mới nhất trước)
 * @var int    $unreadCount   Số thông báo chưa đọc
 * @var string $flash|null    Thông báo hệ thống (nếu có)
 */
require __DIR__ . '/../layout/header.php';
?>
<section class="notifications-page">
  <div class="my-orders-heading">
    <div><p class="eyebrow">TÀI KHOẢN CỦA BẠN</p><h1>Thông báo</h1><p>Cập nhật từ Nâu Coffee dành riêng cho bạn.</p></div>
    <?php if ($unreadCount > 0): ?>
      <form method="post" action="<?= h(url('Notification', 'readAll')) ?>">
        <?= csrfField() ?><button class="btn btn-ghost" type="submit">Đánh dấu tất cả đã đọc (<?= (int)$unreadCount ?>)</button>
      </form>
    <?php endif; ?>
  </div>
  <?php if (!empty($flash)): ?><p class="notice"><?= h($flash) ?></p><?php endif; ?>

  <?php if (!$notifications): ?>
    <div class="my-orders-empty"><span aria-hidden="true">🔔</span><h2>Chưa có thông báo nào</h2><p>Khi Nâu Coffee phản hồi đánh giá của bạn, thông báo sẽ hiện ở đây.</p></div>
  <?php else: ?>
    <ul class="notification-list">
      <?php foreach ($notifications as $n): $unread = !(int)$n['daDoc']; ?>
        <li class="notification-item<?= $unread ? ' is-unread' : '' ?>">
          <div class="notification-body">
            <strong><?= h($n['tieuDe']) ?><?php if ($unread): ?> <span class="notification-new">Mới</span><?php endif; ?></strong>
            <p><?= h($n['noiDung']) ?></p>
            <small><?= h(date('d/m/Y H:i', strtotime($n['ngayTao']))) ?></small>
          </div>
          <form method="post" action="<?= h(url('Notification', 'open')) ?>">
            <?= csrfField() ?><input type="hidden" name="id" value="<?= (int)$n['maThongBao'] ?>">
            <button class="btn btn-ghost" type="submit">Xem <span aria-hidden="true">→</span></button>
          </form>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>
</section>
<?php require __DIR__ . '/../layout/footer.php'; ?>
