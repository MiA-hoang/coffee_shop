<?php require __DIR__ . '/../layouts/header.php'; ?>
<main class="section product-menu-page"><div class="container">
    <div class="section-head"><h1>Thực đơn Nâu Coffee</h1><p>Chọn món bạn yêu thích và xem đánh giá từ khách hàng.</p></div>
    <?php if (!$products): ?><p>Hiện chưa có sản phẩm.</p><?php else: ?>
    <?php $badges = ['Bạc xỉu kem muối' => 'Bán chạy', 'Cold brew cam sả' => 'Mới', 'Cafe Latte' => 'Mới', 'Cappuccino dừa' => 'Mới', 'Cà phê Mocha' => 'Mới', 'Chanh leo cam sả' => 'Mới', 'Mango Coconut Sparkling Cooler' => 'Mới', 'Matcha Latte' => 'Mới', 'Trà cam' => 'Mới', 'Trà vải' => 'Mới', 'Vanilla Jasmine' => 'Mới']; ?>
    <div class="grid product-grid">
        <?php foreach ($products as $item): ?>
        <article class="card">
            <a class="product-card-link" href="<?= $base ?>/index.php?page=product&amp;id=<?= (int)$item['id'] ?>">
                <div class="card-media product-card-media">
                    <?php if (isset($badges[$item['name']])): ?><span class="badge"><?= htmlspecialchars($badges[$item['name']], ENT_QUOTES, 'UTF-8') ?></span><?php endif; ?>
                    <?php if (!empty($item['image'])): ?><img src="<?= htmlspecialchars($base . '/' . ltrim($item['image'], '/'), ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($item['name'], ENT_QUOTES, 'UTF-8') ?>">
                    <?php else: ?><span aria-hidden="true">☕</span><?php endif; ?>
                </div><div class="card-body"><h2><?= htmlspecialchars($item['name'], ENT_QUOTES, 'UTF-8') ?></h2>
                <p><?= htmlspecialchars($item['description'], ENT_QUOTES, 'UTF-8') ?></p>
                <div class="product-meta"><span class="price"><?= number_format((float)$item['price'], 0, ',', '.') ?>đ</span><span>★ <?= number_format((float)$item['avg_rating'], 1) ?> (<?= (int)$item['review_count'] ?>)</span></div>
            </div></a>
        </article><?php endforeach; ?>
    </div><?php endif; ?>
</div></main>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
