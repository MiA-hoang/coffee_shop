<?php
declare(strict_types=1);

final class Product
{
    public static function all(PDO $pdo): array
    {
        $products = $pdo->query('SELECT p.maSanPham AS id, p.tenSanPham AS name, p.gia AS price,
                p.moTa AS description, p.hinhAnh AS image,
                COALESCE(r.avg_rating, 0) AS avg_rating, COALESCE(r.review_count, 0) AS review_count
            FROM tblSanPham p
            LEFT JOIN (SELECT maSanPham, AVG(soSao) avg_rating, COUNT(*) review_count
                FROM tblDanhGiaSanPham GROUP BY maSanPham) r ON r.maSanPham = p.maSanPham
            WHERE p.dangBan = 1 ORDER BY p.maSanPham ASC')->fetchAll();
        return array_map([self::class, 'useCurrentProductImage'], $products);
    }

    public static function find(PDO $pdo, int $id): ?array
    {
        $stmt = $pdo->prepare('SELECT p.maSanPham AS id, p.tenSanPham AS name, p.gia AS price,
                p.moTa AS description, p.hinhAnh AS image,
                COALESCE(r.avg_rating, 0) AS avg_rating, COALESCE(r.review_count, 0) AS review_count
            FROM tblSanPham p
            LEFT JOIN (SELECT maSanPham, AVG(soSao) avg_rating, COUNT(*) review_count
                FROM tblDanhGiaSanPham GROUP BY maSanPham) r ON r.maSanPham = p.maSanPham
            WHERE p.maSanPham = :id AND p.dangBan = 1');
        $stmt->execute(['id' => $id]);
        $product = $stmt->fetch();
        return $product ? self::useCurrentProductImage($product) : null;
    }

    private static function useCurrentProductImage(array $product): array
    {
        $images = [
            'nâu signature' => 'assets/images/nâu.jpg',
            'bạc xỉu kem muối' => 'assets/images/cafemuoi.jpg',
            'cold brew cam sả' => 'assets/images/coldbrew.jpg',
            'cappuccino caramel' => 'assets/images/caramelcapucino.jpg',
            'cafe latte' => 'assets/images/cafelatte.jpg',
            'cappuccino dừa' => 'assets/images/cappuccinodua.jpg',
            'cà phê mocha' => 'assets/images/caphemocha.jpg',
            'chanh leo cam sả' => 'assets/images/chanhleocamsa.jpg',
            'mango coconut sparkling cooler' => 'assets/images/mangococonutsparklingcooler.jpg',
            'matcha latte' => 'assets/images/matchalatte.jpg',
            'trà cam' => 'assets/images/tracam.jpg',
            'trà vải' => 'assets/images/travai.jpg',
            'vanilla jasmine' => 'assets/images/vanillajasmine.jpg',
        ];
        $name = function_exists('mb_strtolower')
            ? mb_strtolower(trim((string)$product['name']), 'UTF-8')
            : strtolower(trim((string)$product['name']));
        if (isset($images[$name])) $product['image'] = $images[$name];
        return $product;
    }

    public static function reviews(PDO $pdo, int $id): array
    {
        $stmt = $pdo->prepare('SELECT tenNguoiDanhGia AS reviewer_name, soSao AS rating,
            binhLuan AS comment, ngayTao AS created_at FROM tblDanhGiaSanPham
            WHERE maSanPham = :id ORDER BY ngayTao DESC, maDanhGia DESC');
        $stmt->execute(['id' => $id]);
        return $stmt->fetchAll();
    }

    public static function addReview(PDO $pdo, int $id, string $name, int $rating, string $comment): void
    {
        $stmt = $pdo->prepare('INSERT INTO tblDanhGiaSanPham (maSanPham, tenNguoiDanhGia, soSao, binhLuan)
            VALUES (:product_id, :name, :rating, :comment)');
        $stmt->execute(['product_id' => $id, 'name' => $name, 'rating' => $rating, 'comment' => $comment]);
    }
}
