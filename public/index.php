<?php
session_start();
if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
// Đường dẫn gốc tới thư mục public (hoạt động với http://localhost/coffee_shop/public/index.php)
$base = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/');
$page = (string)($_GET['page'] ?? 'home');
if (in_array($page, ['products', 'product', 'review'], true)) {
    require_once __DIR__ . '/../app/config/database.php';
    require_once __DIR__ . '/../app/controllers/ProductController.php';
    try {
        $pdo = db();
        $controller = new ProductController();
        if ($page === 'products') $controller->index($pdo, $base);
        elseif ($page === 'review') $controller->review($pdo, max(1, (int)($_POST['product_id'] ?? 0)), $base);
        else $controller->detail($pdo, $base, max(1, (int)($_GET['id'] ?? 0)));
    } catch (PDOException $e) {
        http_response_code(503);
        $pageTitle = 'Chưa kết nối được cơ sở dữ liệu';
        require __DIR__ . '/../app/views/products/database-error.php';
    }
    exit;
}
$pageTitle = 'Nâu Coffee – Cà phê rang xay thủ công';

// Món nổi bật trên trang chủ; ảnh dùng trực tiếp từ thư mục assets/images.
$featured = [
    ['name' => 'Nâu Signature', 'desc' => 'Espresso đậm, sữa tươi và lớp kem cốt dừa béo nhẹ.', 'price' => 45000, 'tag' => 'Món của quán', 'image' => 'nâu.jpg'],
    ['name' => 'Bạc xỉu kem muối', 'desc' => 'Vị sữa ngọt dịu, phủ kem muối mặn nhẹ ở cuối ngụm.', 'price' => 42000, 'tag' => 'Bán chạy', 'image' => 'cafemuoi.jpg'],
    ['name' => 'Cold brew cam sả', 'desc' => 'Ủ lạnh 18 giờ, thêm cam tươi và chút sả thơm.', 'price' => 55000, 'tag' => 'Mới', 'image' => 'coldbrew.jpg'],
    ['name' => 'Cappuccino caramel', 'desc' => 'Bọt sữa mịn, caramel cháy nhẹ trên nền espresso.', 'price' => 49000, 'tag' => '', 'image' => 'caramelcapucino.jpg'],
    ['name' => 'Cafe Latte', 'desc' => 'Espresso đậm hòa cùng sữa tươi, phủ lớp latte art mềm mịn.', 'price' => 45000, 'tag' => 'Mới', 'image' => 'cafelatte.jpg'],
    ['name' => 'Cappuccino dừa', 'desc' => 'Cappuccino thơm béo với lớp kem dừa nhẹ nhàng.', 'price' => 52000, 'tag' => 'Mới', 'image' => 'cappuccinodua.jpg'],
    ['name' => 'Cà phê Mocha', 'desc' => 'Espresso hòa quyện chocolate và sữa tươi, vị đậm thơm dễ uống.', 'price' => 52000, 'tag' => 'Mới', 'image' => 'caphemocha.jpg'],
    ['name' => 'Chanh leo cam sả', 'desc' => 'Chanh leo chua dịu kết hợp cam tươi và hương sả thơm.', 'price' => 48000, 'tag' => 'Mới', 'image' => 'chanhleocamsa.jpg'],
    ['name' => 'Mango Coconut Sparkling Cooler', 'desc' => 'Xoài chín, dừa mát và soda sủi nhẹ cho ngày nắng.', 'price' => 55000, 'tag' => 'Mới', 'image' => 'mangococonutsparklingcooler.jpg'],
    ['name' => 'Matcha Latte', 'desc' => 'Matcha thơm dịu hòa cùng sữa tươi, phủ lớp kem mịn.', 'price' => 50000, 'tag' => 'Mới', 'image' => 'matchalatte.jpg'],
    ['name' => 'Trà cam', 'desc' => 'Trà thanh mát kết hợp cam tươi và chút hương thảo mộc.', 'price' => 42000, 'tag' => 'Mới', 'image' => 'tracam.jpg'],
    ['name' => 'Trà vải', 'desc' => 'Trà thơm nhẹ dùng cùng vải ngọt và đá mát lạnh.', 'price' => 45000, 'tag' => 'Mới', 'image' => 'travai.jpg'],
    ['name' => 'Vanilla Jasmine', 'desc' => 'Vị vanilla dịu ngọt hòa cùng hương hoa nhài thanh tao.', 'price' => 48000, 'tag' => 'Mới', 'image' => 'vanillajasmine.jpg'],
];
$ratingByName = [];
try {
    require_once __DIR__ . '/../app/config/database.php';
    require_once __DIR__ . '/../app/models/Product.php';
    foreach (Product::all(db()) as $product) $ratingByName[mb_strtolower(trim($product['name']), 'UTF-8')] = $product;
} catch (Throwable $e) {
    // Trang chủ vẫn hiển thị món và ảnh khi database chưa được cấu hình.
}
$values = [
    ['num' => '2018', 'label' => 'Năm quán mở cửa'],
    ['num' => '12',   'label' => 'Nông trại cung cấp hạt'],
    ['num' => '7–22', 'label' => 'Giờ mở cửa mỗi ngày'],
];

require __DIR__ . '/../app/views/layouts/header.php';
?>

<main>
    <section class="hero">
        <div class="container hero-inner">
            <div class="hero-text">
                <h1>Một tách nâu, một buổi chiều chậm lại.</h1>
                <p class="lead">Nâu Coffee rang xay hạt theo từng mẻ nhỏ, pha thủ công và phục vụ trong không gian yên tĩnh. Ghé quán, ngồi xuống và uống từ từ.</p>
                <div class="hero-actions">
                    <a class="btn btn-light" href="#thuc-don">Xem món nổi bật</a>
                    <a class="btn btn-ghost" href="#lien-he">Tìm đường đến quán</a>
                </div>
                <p class="hero-hours">Mở cửa hằng ngày, 7:00 – 22:00</p>
            </div>

            <div class="hero-visual">
                <img src="<?= $base ?>/assets/images/cafemuoi.jpg" alt="Ly cà phê muối kem sữa của Nâu Coffee">
                <span class="hero-image-caption">Đậm vị cà phê, dịu lớp kem muối</span>
            </div>
        </div>
    </section>

    <section class="highlights" aria-label="Điểm nổi bật của Nâu Coffee">
        <div class="container highlights-inner">
            <article><span class="highlight-icon" aria-hidden="true">✳</span><div><h2>Hạt chọn kỹ</h2><p>Chọn lọc từ những nông trại Tây Nguyên.</p></div></article>
            <article><span class="highlight-icon" aria-hidden="true">♨</span><div><h2>Rang mỗi ngày</h2><p>Rang mẻ nhỏ để giữ hương thơm tự nhiên.</p></div></article>
            <article><span class="highlight-icon" aria-hidden="true">♡</span><div><h2>Pha thủ công</h2><p>Mỗi ly được pha mới khi bạn gọi món.</p></div></article>
            <article><span class="highlight-icon" aria-hidden="true">⌂</span><div><h2>Góc quán yên</h2><p>Chậm lại một chút giữa ngày bận rộn.</p></div></article>
        </div>
    </section>

    <section class="section" id="thuc-don">
        <div class="container">
            <div class="section-head">
                <h2>Món nổi bật trong tuần</h2>
                <p>Bốn thức uống được khách gọi nhiều nhất, pha từ hạt rang trong ngày.</p>
            </div>

            <div class="grid">
                <?php foreach ($featured as $item): ?>
                    <?php $rating = $ratingByName[mb_strtolower(trim($item['name']), 'UTF-8')] ?? null; ?>
                    <article class="card menu-card">
                        <a class="menu-card-link" href="<?= $base ?>/index.php?page=<?= $rating ? 'product&amp;id=' . (int)$rating['id'] : 'products' ?>" aria-label="Xem chi tiết <?= htmlspecialchars($item['name'], ENT_QUOTES, 'UTF-8') ?>">
                        <div class="card-media menu-card-media">
                            <?php if ($item['tag'] !== ''): ?>
                                <span class="badge"><?= htmlspecialchars($item['tag'], ENT_QUOTES, 'UTF-8') ?></span>
                            <?php endif; ?>
                            <img src="<?= $base ?>/assets/images/<?= rawurlencode($item['image']) ?>" alt="<?= htmlspecialchars($item['name'], ENT_QUOTES, 'UTF-8') ?>">
                        </div>
                        <div class="card-body">
                            <div class="card-title-row">
                                <h3><?= htmlspecialchars($item['name'], ENT_QUOTES, 'UTF-8') ?></h3>
                                <span class="leader" aria-hidden="true"></span>
                                <span class="price"><?= number_format($item['price'], 0, ',', '.') ?>đ</span>
                            </div>
                            <p><?= htmlspecialchars($item['desc'], ENT_QUOTES, 'UTF-8') ?></p>
                            <div class="menu-card-rating" aria-label="<?= $rating ? number_format((float)$rating['avg_rating'], 1) . ' trên 5 sao' : 'Chưa có đánh giá' ?>">
                                <span class="stars" aria-hidden="true"><?= $rating && (int)$rating['review_count'] > 0 ? str_repeat('★', (int)round((float)$rating['avg_rating'])) . str_repeat('☆', 5 - (int)round((float)$rating['avg_rating'])) : '☆☆☆☆☆' ?></span>
                                <span><?= $rating && (int)$rating['review_count'] > 0 ? number_format((float)$rating['avg_rating'], 1) . ' (' . (int)$rating['review_count'] . ' đánh giá)' : 'Chưa có đánh giá' ?></span>
                            </div>
                        </div>
                        </a>
                    </article>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <section class="section about" id="cau-chuyen">
        <div class="container about-inner">
            <div class="about-visual">
                <p class="about-quote">Cà phê ngon bắt đầu từ việc không vội.</p>
                <p class="about-sign">Nhóm rang xay Nâu Coffee</p>
            </div>

            <div class="about-text">
                <h2>Quán nhỏ, hạt chọn kỹ</h2>
                <p>Chúng mình chọn hạt trực tiếp từ các nông trại Tây Nguyên, rang vừa tay để giữ vị chua nhẹ, hậu ngọt và mùi thơm của hạt. Mỗi ly được pha theo từng phần nhỏ, không pha sẵn.</p>
                <p>Không gian quán dùng gỗ, vải lanh và nhiều cây xanh, để bạn làm việc, đọc sách hoặc chỉ ngồi nhìn mưa.</p>

                <ul class="values">
                    <?php foreach ($values as $v): ?>
                        <li>
                            <strong><?= htmlspecialchars($v['num'], ENT_QUOTES, 'UTF-8') ?></strong>
                            <span><?= htmlspecialchars($v['label'], ENT_QUOTES, 'UTF-8') ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
    </section>
</main>

<?php require __DIR__ . '/../app/views/layouts/footer.php'; ?>
