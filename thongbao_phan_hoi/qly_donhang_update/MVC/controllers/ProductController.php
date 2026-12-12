<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../repositories/reProduct.php';
require_once __DIR__ . '/../repositories/reCategory.php';
require_once __DIR__ . '/../repositories/reNotification.php';
class ProductController {
    private $repository;
    private $categoryRepository;
    private $notifications;
    public function __construct() {
        $db = (new Database())->connect();
        $this->repository = new reProduct($db);
        $this->categoryRepository = new reCategory($db);
        $this->notifications = new reNotification($db);
    }
    public function index() {
        $categories = $this->categoryRepository->getAll();
        $rawQ = $_GET['q'] ?? '';
        $rawCategoryId = $_GET['maDanhMuc'] ?? '';
        if (!is_string($rawQ) || !is_string($rawCategoryId)) { http_response_code(400); exit('Invalid parameters.'); }
        $q = trim($rawQ);
        $rawCategoryId = trim($rawCategoryId);
        $categoryId = null;
        if ($rawCategoryId !== '') {
            if (!ctype_digit($rawCategoryId) || (int)$rawCategoryId <= 0 || !$this->categoryRepository->exists((int)$rawCategoryId)) {
                http_response_code(400); exit('Invalid category.');
            }
            $categoryId = (int)$rawCategoryId;
        }
        $items = $this->repository->getAll($q, $categoryId);
        $pageTitle = 'Menu';
        require __DIR__ . '/../views/products/index.php';
    }
    public function detail() {
        $rawId = $_GET['id'] ?? '';
        if (!is_string($rawId) || !ctype_digit($rawId) || (int)$rawId <= 0) { http_response_code(400); exit('Invalid product id.'); }
        $item = $this->repository->getDetail((int)$rawId);
        if (!$item) { http_response_code(404); exit('Product not found.'); }
        $reviews = $this->repository->getReviews((int)$rawId);
        $reviewSummary = $this->repository->getReviewSummary((int)$rawId);
        $loggedInUser = currentUser();
        $hasReviewed = $loggedInUser
            ? $this->repository->hasUserReviewed((int)$rawId, (int)$loggedInUser['maNguoiDung'])
            : false;
        $hasPurchased = $loggedInUser
            ? $this->repository->hasUserPurchased((int)$rawId, (int)$loggedInUser['maNguoiDung'])
            : false;
        $reviewErrors = $_SESSION['review_errors'] ?? [];
        $reviewSuccess = $_SESSION['review_success'] ?? null;
        unset($_SESSION['review_errors'], $_SESSION['review_success']);
        $pageTitle = $item['tenSanPham'];
        require __DIR__ . '/../views/products/detail.php';
    }
     public function review() {
        requireLogin();
        $rawId = $_POST['maSanPham'] ?? '';
        if (!is_string($rawId) || !ctype_digit($rawId) || (int)$rawId <= 0) {
            http_response_code(400);
            exit('Mã sản phẩm không hợp lệ.');
        }
        $productId = (int)$rawId;
        if (!$this->repository->getDetail($productId)) {
            http_response_code(404);
            exit('Không tìm thấy sản phẩm.');
        }
        $userId = (int)currentUser()['maNguoiDung'];
        if (!$this->repository->hasUserPurchased($productId, $userId)) {
            $_SESSION['review_errors'] = ['Bạn cần đặt sản phẩm này thành công trước khi gửi đánh giá.'];
            header('Location: ' . url('Product', 'detail', ['id' => $productId]) . '#reviews', true, 303);
            exit;
        }
        if ($this->repository->hasUserReviewed($productId, $userId)) {
            $_SESSION['review_errors'] = ['Bạn đã đánh giá sản phẩm này rồi.'];
            header('Location: ' . url('Product', 'detail', ['id' => $productId]) . '#reviews', true, 303);
            exit;
        }
        $rating = filter_var($_POST['soSao'] ?? null, FILTER_VALIDATE_INT);
        $comment = isset($_POST['binhLuan']) && is_string($_POST['binhLuan'])
            ? trim($_POST['binhLuan']) : '';
        $errors = [];
        if ($rating === false || $rating < 1 || $rating > 5) {
            $errors[] = 'Vui lòng chọn số sao từ 1 đến 5.';
        }
        if ($comment === '' || mb_strlen($comment, 'UTF-8') > 2000) {
            $errors[] = 'Bình luận cần có từ 1 đến 2.000 ký tự.';
        }

        if ($errors) {
            $_SESSION['review_errors'] = $errors;
        } else {
            try {
                $this->repository->addReview($productId, $userId, (string)currentUser()['hoTen'], (int)$rating, $comment);
                $_SESSION['review_success'] = 'Đánh giá của bạn đã được đăng. Cảm ơn bạn đã chia sẻ cảm nhận!';
            } catch (PDOException $e) {
                $_SESSION['review_errors'] = ['Bạn đã đánh giá sản phẩm này rồi hoặc hệ thống đang bận.'];
            }
        }

        header('Location: ' . url('Product', 'detail', ['id' => $productId]) . '#reviews', true, 303);
        exit;
    }
    public function create() {
        requireRole('admin');
        $categories = $this->categoryRepository->getAll();
        $values = []; $errors = [];
        $pageTitle = 'Add product';
        require __DIR__ . '/../views/products/add.php';
    }
    public function store() {
        requireRole('admin');
        $categories = $this->categoryRepository->getAll();
        $values = $_POST; $errors = [];
        $name = isset($values['tenSanPham']) && is_string($values['tenSanPham']) ? trim($values['tenSanPham']) : '';
        $price = isset($values['gia']) && is_string($values['gia']) ? trim($values['gia']) : '';
        $desc = isset($values['moTa']) && is_string($values['moTa']) ? trim($values['moTa']) : '';
        $categoryId = $values['maDanhMuc'] ?? '';
        if ($name === '' || mb_strlen($name, 'UTF-8') > 150) $errors[] = 'Name is required and must be at most 150 characters.';
        if (!ctype_digit($price) || (int)$price < 1 || (int)$price > 10000000) $errors[] = 'Price must be a whole number between 1 and 10,000,000.';
        if (mb_strlen($desc, 'UTF-8') > 500) $errors[] = 'Description must be at most 500 characters.';
        $validCategory = (is_string($categoryId) || is_int($categoryId)) && ctype_digit((string)$categoryId)
            && (int)$categoryId > 0 && $this->categoryRepository->exists((int)$categoryId);
        if (!$validCategory) $errors[] = 'Please choose a valid category.';
        $values['tenSanPham'] = $name;
        $values['moTa'] = $desc;
        if (!$errors) {
            $product = new Product(null, $name, (int)$price, $desc === '' ? null : $desc, null, (int)$categoryId);
            if ($this->repository->create($product)) {
                header('Location: ' . url('Product'), true, 303);
                exit;
            }
            $errors[] = 'Could not save the product. Please try again.';
        }
        $pageTitle = 'Add product';
        require __DIR__ . '/../views/products/add.php';
    }
    public function adminReviews() {
        requireRole('admin');
        $status = $_GET['status'] ?? 'unanswered';
        if (!is_string($status) || !in_array($status, ['unanswered', 'all'], true)) {
            http_response_code(400); exit('Bộ lọc đánh giá không hợp lệ.');
        }
        $reviews = $this->repository->getReviewsForAdmin($status === 'unanswered');
        $pageTitle = 'Quản lý đánh giá';
        require __DIR__ . '/../views/products/admin_reviews.php';
    }

    public function respondReview() {
        requireRole('admin');
        $rawId = $_POST['maDanhGia'] ?? '';
        $reply = $_POST['phanHoiAdmin'] ?? null;
        if (!is_string($rawId) || !ctype_digit($rawId) || (int)$rawId <= 0 || !is_string($reply)) {
            http_response_code(400); exit('Dữ liệu phản hồi không hợp lệ.');
        }
        $reply = trim($reply);
        if (mb_strlen($reply, 'UTF-8') > 2000) {
            $_SESSION['adminFlash'] = ['type' => 'error', 'message' => 'Phản hồi không được vượt quá 2.000 ký tự.'];
        } else {
            $reviewId = (int)$rawId;
            $target = null;
            try { $target = $this->notifications->reviewTarget($reviewId); } catch (Throwable $e) { error_log('reviewTarget: ' . $e->getMessage()); }
            $this->repository->updateReviewReply($reviewId, $reply);

            // Thông báo cho khách: chỉ khi phản hồi mới hoặc đã đổi nội dung, và đánh giá còn gắn với một tài khoản.
            // Lỗi ở phần thông báo (ví dụ chưa tạo bảng tblThongBao) không được làm mất phản hồi vừa lưu.
            $notified = false;
            try {
                if ($reply === '') {
                    $this->notifications->retractReviewReply($reviewId);
                } elseif ($target && $target['maNguoiDung'] !== null && trim((string)$target['phanHoiAdmin']) !== $reply) {
                    $notified = $this->notifications->notifyReviewReply((int)$target['maNguoiDung'], $reviewId, $target['tenSanPham']);
                }
            } catch (Throwable $e) {
                error_log('notifyReviewReply: ' . $e->getMessage());
            }
            $_SESSION['adminFlash'] = ['type' => 'success', 'message' => $reply === ''
                ? 'Đã xóa phản hồi.'
                : ($notified ? 'Đã lưu phản hồi và gửi thông báo tới khách hàng.' : 'Đã lưu phản hồi cho khách hàng.')];
        }
        header('Location: ' . url('Product', 'adminReviews'), true, 303);
        exit;
    }

    public function deleteReview() {
        requireRole('admin');
        $rawId = $_POST['maDanhGia'] ?? '';
        if (!is_string($rawId) || !ctype_digit($rawId) || (int)$rawId <= 0) {
            http_response_code(400); exit('Mã đánh giá không hợp lệ.');
        }
        $this->repository->deleteReview((int)$rawId);
        $_SESSION['adminFlash'] = ['type' => 'success', 'message' => 'Đã xóa đánh giá.'];
        header('Location: ' . url('Product', 'adminReviews'), true, 303);
        exit;
    }

    public function report() {
        requireRole('admin');
        $summary = $this->repository->summary();
        $pageTitle = 'Report';
        require __DIR__ . '/../views/products/report.php';
    }
}
