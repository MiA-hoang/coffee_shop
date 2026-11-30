<?php
declare(strict_types=1);

final class Product
{
    public static function all(PDO $pdo): array
    {
        $products = $pdo->query('SELECT p.*, COALESCE(r.avg_rating, 0) AS avg_rating, COALESCE(r.review_count, 0) AS review_count
            FROM products p LEFT JOIN (SELECT product_id, AVG(rating) avg_rating, COUNT(*) review_count FROM product_reviews GROUP BY product_id) r
            ON r.product_id = p.id WHERE p.is_active = 1 ORDER BY p.id ASC')->fetchAll();
        return array_map([self::class, 'useCurrentProductImage'], $products);
    }

    public static function find(PDO $pdo, int $id): ?array
    {
        $stmt = $pdo->prepare('SELECT p.*, COALESCE(r.avg_rating, 0) AS avg_rating, COALESCE(r.review_count, 0) AS review_count
            FROM products p LEFT JOIN (SELECT product_id, AVG(rating) avg_rating, COUNT(*) review_count FROM product_reviews GROUP BY product_id) r
            ON r.product_id = p.id WHERE p.id = :id AND p.is_active = 1');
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
        $stmt = $pdo->prepare('SELECT reviewer_name, rating, comment, created_at FROM product_reviews WHERE product_id = :id ORDER BY created_at DESC, id DESC');
        $stmt->execute(['id' => $id]);
        return $stmt->fetchAll();
    }

    public static function addReview(PDO $pdo, int $id, string $name, int $rating, string $comment): void
    {
        $stmt = $pdo->prepare('INSERT INTO product_reviews (product_id, reviewer_name, rating, comment) VALUES (:product_id, :name, :rating, :comment)');
        $stmt->execute(['product_id' => $id, 'name' => $name, 'rating' => $rating, 'comment' => $comment]);
    }
}
