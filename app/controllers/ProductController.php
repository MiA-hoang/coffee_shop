<?php
declare(strict_types=1);

require_once __DIR__ . '/../models/Product.php';

final class ProductController
{
    public function index(PDO $pdo, string $base): void
    {
        $products = Product::all($pdo);
        $pageTitle = 'Thực đơn – Nâu Coffee';
        require __DIR__ . '/../views/products/index.php';
    }

    public function detail(PDO $pdo, string $base, int $id): void
    {
        $product = Product::find($pdo, $id);
        if (!$product) { http_response_code(404); $pageTitle = 'Không tìm thấy sản phẩm'; require __DIR__ . '/../views/products/not-found.php'; return; }
        $reviews = Product::reviews($pdo, $id);
        $pageTitle = $product['name'] . ' – Nâu Coffee';
        $errors = $_SESSION['review_errors'] ?? [];
        $old = $_SESSION['review_old'] ?? [];
        unset($_SESSION['review_errors'], $_SESSION['review_old']);
        require __DIR__ . '/../views/products/detail.php';
    }

    public function review(PDO $pdo, int $id, string $base): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: ' . $base . '/index.php?page=product&id=' . $id); exit; }
        $token = (string)($_POST['csrf_token'] ?? '');
        if (!hash_equals($_SESSION['csrf_token'] ?? '', $token)) { http_response_code(403); exit('Yêu cầu không hợp lệ. Vui lòng tải lại trang.'); }
        $name = trim((string)($_POST['reviewer_name'] ?? ''));
        $rating = filter_var($_POST['rating'] ?? null, FILTER_VALIDATE_INT);
        $comment = trim((string)($_POST['comment'] ?? ''));
        $errors = [];
        preg_match_all('/./us', $name, $nameChars);
        preg_match_all('/./us', $comment, $commentChars);
        if ($name === '' || count($nameChars[0]) > 80) $errors[] = 'Tên cần có từ 1 đến 80 ký tự.';
        if ($rating === false || $rating < 1 || $rating > 5) $errors[] = 'Vui lòng chọn số sao từ 1 đến 5.';
        if ($comment === '' || count($commentChars[0]) > 2000) $errors[] = 'Bình luận cần có từ 1 đến 2.000 ký tự.';
        if (!Product::find($pdo, $id)) { http_response_code(404); exit('Không tìm thấy sản phẩm.'); }
        if ($errors) {
            $_SESSION['review_errors'] = $errors;
            $_SESSION['review_old'] = ['reviewer_name' => $name, 'rating' => $rating ?: 0, 'comment' => $comment];
        } else {
            Product::addReview($pdo, $id, $name, (int)$rating, $comment);
            $_SESSION['review_success'] = 'Cảm ơn bạn đã gửi đánh giá!';
        }
        header('Location: ' . $base . '/index.php?page=product&id=' . $id . '#reviews');
        exit;
    }
}
