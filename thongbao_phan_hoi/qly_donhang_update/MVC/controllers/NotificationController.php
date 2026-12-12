<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../repositories/reNotification.php';

// Phía khách: xem và đánh dấu đã đọc thông báo. Tất cả đều yêu cầu đăng nhập.
class NotificationController {
    private $notices;
    public function __construct() {
        $this->notices = new reNotification((new Database())->connect());
    }

    public function index() {
        requireLogin();
        $userId = (int)currentUser()['maNguoiDung'];
        $notifications = $this->notices->listForUser($userId);
        $unreadCount = $this->notices->countUnread($userId);
        $flash = $_SESSION['noticeFlash'] ?? null;
        unset($_SESSION['noticeFlash']);
        $pageTitle = 'Thông báo';
        require __DIR__ . '/../views/notifications/index.php';
    }

    // Đánh dấu đã đọc rồi chuyển tới nội dung liên quan. Dùng POST vì có thay đổi dữ liệu.
    public function open() {
        requireLogin();
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
        if (!$id || $id < 1) { http_response_code(400); exit('Mã thông báo không hợp lệ.'); }
        $userId = (int)currentUser()['maNguoiDung'];
        $notice = $this->notices->findOwned($id, $userId);
        if (!$notice) { http_response_code(404); exit('Không tìm thấy thông báo.'); }
        $this->notices->markRead($id, $userId);

        if ($notice['loai'] === reNotification::TYPE_REVIEW_REPLY) {
            if ($notice['maSanPham']) {
                header('Location: ' . url('Product', 'detail', ['id' => (int)$notice['maSanPham']]) . '#reviews', true, 303);
                exit;
            }
            $_SESSION['noticeFlash'] = 'Đánh giá này không còn tồn tại.';
        }
        header('Location: ' . url('Notification'), true, 303);
        exit;
    }

    public function readAll() {
        requireLogin();
        $this->notices->markAllRead((int)currentUser()['maNguoiDung']);
        header('Location: ' . url('Notification'), true, 303);
        exit;
    }
}
