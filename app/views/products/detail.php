<?php
if (isset($_SESSION['review_success'])) { $success = $_SESSION['review_success']; unset($_SESSION['review_success']); }
require __DIR__ . '/../layouts/header.php';
$e = static fn($value) => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
$rating = (float)$product['avg_rating'];
?>
<main class="section"><div class="container product-detail">
    <a class="back-link" href="<?= $base ?>/index.php?page=products">← Trở lại thực đơn</a>
    <section class="product-summary">
        <div class="product-detail-image">
            <?php if (!empty($product['image'])): ?><img src="<?= $e($base . '/' . ltrim($product['image'], '/')) ?>" alt="<?= $e($product['name']) ?>"><?php else: ?><span aria-hidden="true">☕</span><?php endif; ?>
        </div>
        <div><p class="eyebrow">NÂU COFFEE</p><h1><?= $e($product['name']) ?></h1>
            <p class="price detail-price"><?= number_format((float)$product['price'], 0, ',', '.') ?>đ</p>
            <p><?= nl2br($e($product['description'])) ?></p>
            <div class="rating-overview"><span class="stars" aria-label="<?= number_format($rating, 1) ?> trên 5 sao"><?= str_repeat('★', (int)round($rating)) ?><?= str_repeat('☆', 5 - (int)round($rating)) ?></span>
                <strong><?= number_format($rating, 1) ?>/5</strong><span><?= (int)$product['review_count'] ?> đánh giá</span></div>
        </div>
    </section>
    <section id="reviews" class="reviews-section">
        <div class="section-head"><h2>Đánh giá và bình luận</h2><p>Chia sẻ trải nghiệm của bạn về món này.</p></div>
        <?php if (!empty($success)): ?><p class="review-success" role="status"><?= $e($success) ?></p><?php endif; ?>
        <?php foreach ($errors as $error): ?><p class="review-error" role="alert"><?= $e($error) ?></p><?php endforeach; ?>
        <form class="review-form" method="post" action="<?= $base ?>/index.php?page=review">
            <input type="hidden" name="csrf_token" value="<?= $e($_SESSION['csrf_token']) ?>"><input type="hidden" name="product_id" value="<?= (int)$product['id'] ?>">
            <label for="reviewer_name">Tên hiển thị</label><input id="reviewer_name" name="reviewer_name" maxlength="80" required value="<?= $e($old['reviewer_name'] ?? '') ?>">
            <fieldset><legend>Chọn số sao</legend><div class="star-picker">
                <?php for ($i = 5; $i >= 1; $i--): ?><input type="radio" id="star<?= $i ?>" name="rating" value="<?= $i ?>" required <?= (int)($old['rating'] ?? 0) === $i ? 'checked' : '' ?>><label for="star<?= $i ?>" title="<?= $i ?> sao">★</label><?php endfor; ?>
            </div></fieldset>
            <label for="comment">Bình luận</label><textarea id="comment" name="comment" rows="4" maxlength="2000" required><?= $e($old['comment'] ?? '') ?></textarea>
            <button class="btn btn-primary" type="submit">Gửi đánh giá</button>
        </form>
        <div class="review-list">
            <?php if (!$reviews): ?><p>Chưa có đánh giá. Hãy là người đầu tiên chia sẻ nhé!</p><?php endif; ?>
            <?php foreach ($reviews as $review): ?><article class="review-item"><div class="review-heading"><strong><?= $e($review['reviewer_name']) ?></strong><span class="stars" aria-label="<?= (int)$review['rating'] ?> sao"><?= str_repeat('★', (int)$review['rating']) ?><?= str_repeat('☆', 5 - (int)$review['rating']) ?></span></div><p><?= nl2br($e($review['comment'])) ?></p><time datetime="<?= $e($review['created_at']) ?>"><?= $e(date('d/m/Y H:i', strtotime($review['created_at']))) ?></time></article><?php endforeach; ?>
        </div>
    </section>
</div></main>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
