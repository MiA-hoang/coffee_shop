<?php require __DIR__ . '/../layout/header.php'; ?>
<section class="admin-review-page">
    <div class="admin-welcome"><div><p class="admin-eyebrow">CHĂM SÓC KHÁCH HÀNG</p><h1>Đánh giá sản phẩm</h1><p>Xem chia sẻ của khách, phản hồi khi cần hoặc xóa nội dung không phù hợp.</p></div></div>
    <nav class="review-admin-filters" aria-label="Lọc đánh giá">
      <?php foreach (['unanswered'=>'Chưa phản hồi','all'=>'Tất cả đánh giá'] as $key=>$label): ?>
        <a href="<?= h(url('Product','adminReviews',['status'=>$key])) ?>" class="<?= (($_GET['status'] ?? 'unanswered') === $key) ? 'active' : '' ?>"><?= h($label) ?><?= $key === 'unanswered' && $unansweredReviewCount > 0 ? ' · ' . (int)$unansweredReviewCount : '' ?></a>
      <?php endforeach; ?>
    </nav>
    <?php if (!empty($_SESSION['adminFlash'])): $flash = $_SESSION['adminFlash']; unset($_SESSION['adminFlash']); ?>
      <p class="admin-flash admin-flash-<?= h($flash['type']) ?>" role="status"><?= h($flash['message']) ?></p>
    <?php endif; ?>
    <?php if (!$reviews): ?>
      <section class="admin-panel"><p class="admin-muted">Chưa có đánh giá nào.</p></section>
    <?php else: ?>
      <section class="admin-review-grid">
        <?php foreach ($reviews as $review): ?>
          <article class="admin-panel admin-review-card">
            <header class="admin-review-card-head"><div><p class="admin-eyebrow"><?= h($review['tenSanPham']) ?> · <?= empty($review['phanHoiAdmin']) ? 'Cần phản hồi' : 'Đã phản hồi' ?></p><h2><?= h($review['tenHienThi']) ?></h2><time datetime="<?= h($review['ngayTao']) ?>"><?= h(date('d/m/Y H:i', strtotime($review['ngayTao']))) ?></time></div><span class="admin-review-stars" aria-label="<?= (int)$review['soSao'] ?> trên 5 sao"><?= str_repeat('★', (int)$review['soSao']) ?><span><?= str_repeat('★', 5 - (int)$review['soSao']) ?></span></span></header>
            <blockquote><?= nl2br(h($review['binhLuan'])) ?></blockquote>
            <form method="post" action="<?= h(url('Product', 'respondReview')) ?>" class="admin-review-reply-form">
              <?= csrfField() ?><input type="hidden" name="maDanhGia" value="<?= (int)$review['maDanhGia'] ?>">
              <label for="reply-<?= (int)$review['maDanhGia'] ?>">Phản hồi từ quán</label>
              <textarea id="reply-<?= (int)$review['maDanhGia'] ?>" name="phanHoiAdmin" rows="3" maxlength="2000" placeholder="Viết lời phản hồi thân thiện..."><?= h($review['phanHoiAdmin'] ?? '') ?></textarea>
              <button class="btn" type="submit">Lưu phản hồi</button>
              <?php if (!empty($review['ngayPhanHoi'])): ?><small>Đã phản hồi <?= h(date('d/m/Y H:i', strtotime($review['ngayPhanHoi']))) ?></small><?php endif; ?>
            </form>
            <form method="post" action="<?= h(url('Product', 'deleteReview')) ?>" class="admin-review-delete" onsubmit="return confirm('Xóa đánh giá này? Thao tác không thể hoàn tác.');">
              <?= csrfField() ?><input type="hidden" name="maDanhGia" value="<?= (int)$review['maDanhGia'] ?>"><button type="submit" class="admin-review-delete-button">Xóa đánh giá</button>
            </form>
          </article>
        <?php endforeach; ?>
      </section>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/../layout/footer.php'; ?>
