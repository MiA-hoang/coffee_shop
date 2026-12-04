<?php require __DIR__ . '/../layout/header.php'; ?>
<p class="back"><a href="<?= h(url('Product', 'index', ['maDanhMuc' => (int)$item['maDanhMuc']])) ?>">← Quay lại <?= h($item['tenDanhMuc']) ?></a></p>
<?php if (($_GET['added'] ?? '') === '1'): ?><p class="cart-added-toast" role="status">Đã thêm vào giỏ hàng. Bạn có thể mở giỏ ở góc màn hình.</p><?php endif; ?>
<article class="detail">
  <?php $img = productImage($item['hinhAnh']); ?>
  <?php if ($img): ?>
    <img class="photo" src="<?= h($img) ?>" alt="<?= h($item['tenSanPham']) ?>">
  <?php else: ?>
    <div class="photo photo-empty" role="img" aria-label="Chưa có ảnh">Chưa có ảnh</div>
  <?php endif; ?>
  <div class="detail-info">
    <p class="eyebrow"><?= h($item['tenDanhMuc']) ?></p>
    <h1><?= h($item['tenSanPham']) ?></h1>
    <p class="detail-price"><?= h(formatPrice($item['gia'])) ?></p>
    <p class="detail-desc"><?= h($item['moTa'] ?? 'Chưa có mô tả.') ?></p>
    <div class="rating-overview">
      <span class="stars" aria-label="<?= number_format((float)$reviewSummary['diemTrungBinh'], 1) ?> trên 5 sao"><?= str_repeat('★', (int)round((float)$reviewSummary['diemTrungBinh'])) ?><?= str_repeat('☆', 5 - (int)round((float)$reviewSummary['diemTrungBinh'])) ?></span>
      <strong><?= number_format((float)$reviewSummary['diemTrungBinh'], 1) ?>/5</strong>
      <span><?= (int)$reviewSummary['soDanhGia'] ?> đánh giá</span>
    </div>
    <?php $ton = (int)$item['soLuongTon']; ?>
    <p class="stock-line <?= $ton < 1 ? 'stock-out' : ($ton <= reProduct::LOW_STOCK ? 'stock-low' : 'stock-ok') ?>">
      <?= $ton < 1 ? 'Hết hàng' : ($ton <= reProduct::LOW_STOCK ? 'Sắp hết – chỉ còn ' . $ton . ' phần' : 'Còn hàng') ?>
    </p>
    <?php if ($ton < 1): ?>
      <button class="btn" type="button" disabled>Tạm hết hàng</button>
    <?php else: ?>
    <form method="post" action="<?= h(url('Cart', 'add')) ?>" class="add-to-cart">
      <?= csrfField() ?>
      <input type="hidden" name="id" value="<?= (int)$item['maSanPham'] ?>">
      <label>Số lượng <input type="number" name="qty" value="1" min="1" max="<?= min(20, $ton) ?>"></label>
      <button class="btn" type="submit">Thêm vào giỏ</button>
    </form>
    <?php endif; ?>
  </div>
</article>

<section id="reviews" class="reviews-section">
  <div class="section-head">
    <h2>Đánh giá và bình luận</h2>
    <p>Chia sẻ trải nghiệm của bạn về món này.</p>
  </div>

  <?php if (!empty($reviewSuccess)): ?>
    <p class="review-success" role="status"><?= h($reviewSuccess) ?></p>
  <?php endif; ?>
  <?php foreach ($reviewErrors as $error): ?>
    <p class="review-error" role="alert"><?= h($error) ?></p>
  <?php endforeach; ?>

  <?php if (!$loggedInUser): ?>
    <div class="review-login-note">
      <p>Bạn cần đăng nhập tài khoản để đánh giá và bình luận sản phẩm.</p>
      <a class="btn" href="<?= h(url('Auth', 'login')) ?>">Đăng nhập để đánh giá</a>
      <a href="<?= h(url('Auth', 'register')) ?>">Chưa có tài khoản? Đăng ký ngay</a>
    </div>
  <?php elseif ($hasReviewed): ?>
    <?php if (empty($reviewSuccess)): ?><p class="review-success">Bạn đã gửi đánh giá cho sản phẩm này.</p><?php endif; ?>
  <?php elseif (!$hasOrdered): ?>
    <div class="review-gate"><span class="review-gate-icon" aria-hidden="true">☕</span><div><strong>Đánh giá sau khi đặt hàng</strong><p>Bạn có thể đánh giá món này sau khi đặt hàng thành công. Đơn đã hủy không được tính.</p></div></div>
  <?php else: ?>
    <form class="review-form" method="post" action="<?= h(url('Product', 'review')) ?>">
      <?= csrfField() ?>
      <input type="hidden" name="maSanPham" value="<?= (int)$item['maSanPham'] ?>">
      <div class="review-form-heading"><div><span class="eyebrow">ĐÁNH GIÁ CỦA BẠN</span><h3>Ly cà phê hôm nay thế nào?</h3></div><span class="review-author"><?= h($loggedInUser['hoTen']) ?></span></div>
      <fieldset class="rating-fieldset">
        <legend>Chọn số sao</legend>
        <div class="star-picker">
          <?php for ($i = 5; $i >= 1; $i--): ?>
            <input type="radio" id="star<?= $i ?>" name="soSao" value="<?= $i ?>" required>
            <label for="star<?= $i ?>" title="<?= $i ?> sao">★</label>
          <?php endfor; ?>
        </div>
      </fieldset>
      <label class="review-label" for="binhLuan">Chia sẻ cảm nhận</label>
      <textarea id="binhLuan" name="binhLuan" rows="4" maxlength="2000" required></textarea>
      <div class="review-form-footer"><small>Tối đa 2.000 ký tự</small><button class="btn" type="submit">Gửi đánh giá <span aria-hidden="true">→</span></button></div>
    </form>
  <?php endif; ?>

  <div class="review-list">
    <?php if (!$reviews): ?>
      <p>Chưa có đánh giá. Hãy là người đầu tiên chia sẻ nhé!</p>
    <?php endif; ?>
    <?php foreach ($reviews as $review): ?>
      <article class="review-item">
        <div class="review-heading">
          <strong><?= h($review['tenHienThi']) ?></strong>
          <span class="stars" aria-label="<?= (int)$review['soSao'] ?> sao"><?= str_repeat('★', (int)$review['soSao']) ?><?= str_repeat('☆', 5 - (int)$review['soSao']) ?></span>
        </div>
        <p><?= nl2br(h($review['binhLuan'])) ?></p>
        <?php if (!empty($review['phanHoiAdmin'])): ?><div class="review-admin-reply"><strong>Phản hồi từ Nâu Coffee</strong><p><?= nl2br(h($review['phanHoiAdmin'])) ?></p><?php if (!empty($review['ngayPhanHoi'])): ?><time datetime="<?= h($review['ngayPhanHoi']) ?>"><?= h(date('d/m/Y H:i', strtotime($review['ngayPhanHoi']))) ?></time><?php endif; ?></div><?php endif; ?>
        <time datetime="<?= h($review['ngayTao']) ?>"><?= h(date('d/m/Y H:i', strtotime($review['ngayTao']))) ?></time>
      </article>
    <?php endforeach; ?>
  </div>
</section>
<?php require __DIR__ . '/../layout/footer.php'; ?>
