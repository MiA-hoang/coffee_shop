<?php
// Thông báo gửi tới khách hàng. Tiêu đề và nội dung được lưu sẵn tại thời điểm tạo nên
// vẫn đọc được dù sản phẩm hoặc đánh giá liên quan sau đó bị sửa hay xóa.
class reNotification {
    const TYPE_REVIEW_REPLY = 'phan_hoi_danh_gia';
    private $conn;
    public function __construct($db) { $this->conn = $db; }

    // Thông tin của một đánh giá, gọi TRƯỚC khi lưu phản hồi mới để biết phản hồi cũ.
    public function reviewTarget($reviewId) {
        $stmt = $this->conn->prepare(
            'SELECT r.maNguoiDung, r.maSanPham, r.phanHoiAdmin, p.tenSanPham
             FROM tblDanhGiaSanPham r INNER JOIN tblSanPham p ON p.maSanPham = r.maSanPham
             WHERE r.maDanhGia = :id'
        );
        $stmt->execute(['id' => $reviewId]);
        return $stmt->fetch() ?: null;
    }

    // Báo cho tác giả đánh giá rằng admin đã phản hồi. Nếu đang có thông báo chưa đọc về
    // cùng đánh giá này (admin sửa phản hồi nhiều lần) thì làm mới nó thay vì tạo thêm.
    public function notifyReviewReply($userId, $reviewId, $productName) {
        $title = 'Nâu Coffee đã phản hồi đánh giá của bạn';
        $body = mb_substr('Phản hồi cho đánh giá của bạn về “' . $productName . '”.', 0, 500, 'UTF-8');
        $now = date('Y-m-d H:i:s');
        $stmt = $this->conn->prepare(
            'SELECT maThongBao FROM tblThongBao
             WHERE maNguoiDung = :u AND loai = :t AND maLienQuan = :r AND daDoc = 0 LIMIT 1'
        );
        $stmt->execute(['u' => $userId, 't' => self::TYPE_REVIEW_REPLY, 'r' => $reviewId]);
        $existing = $stmt->fetchColumn();
        if ($existing !== false) {
            $up = $this->conn->prepare('UPDATE tblThongBao SET tieuDe = :title, noiDung = :body, ngayTao = :now WHERE maThongBao = :id');
            return $up->execute(['title' => $title, 'body' => $body, 'now' => $now, 'id' => $existing]);
        }
        $ins = $this->conn->prepare(
            'INSERT INTO tblThongBao (maNguoiDung, loai, tieuDe, noiDung, maLienQuan, ngayTao)
             VALUES (:u, :t, :title, :body, :r, :now)'
        );
        return $ins->execute(['u' => $userId, 't' => self::TYPE_REVIEW_REPLY, 'title' => $title, 'body' => $body, 'r' => $reviewId, 'now' => $now]);
    }

    // Admin xóa phản hồi: gỡ thông báo chưa đọc về phản hồi đó (thông báo đã đọc được giữ lại làm lịch sử).
    public function retractReviewReply($reviewId) {
        $stmt = $this->conn->prepare('DELETE FROM tblThongBao WHERE loai = :t AND maLienQuan = :r AND daDoc = 0');
        return $stmt->execute(['t' => self::TYPE_REVIEW_REPLY, 'r' => $reviewId]);
    }

    public function countUnread($userId) {
        $stmt = $this->conn->prepare('SELECT COUNT(*) FROM tblThongBao WHERE maNguoiDung = :u AND daDoc = 0');
        $stmt->execute(['u' => $userId]);
        return (int)$stmt->fetchColumn();
    }

    public function listForUser($userId, $limit = 50) {
        // LIMIT đã ép kiểu int nên nối thẳng vào câu lệnh (EMULATE_PREPARES = false).
        $stmt = $this->conn->prepare('SELECT maThongBao, loai, tieuDe, noiDung, maLienQuan, daDoc, ngayTao
            FROM tblThongBao WHERE maNguoiDung = :u ORDER BY ngayTao DESC, maThongBao DESC LIMIT ' . (int)$limit);
        $stmt->execute(['u' => $userId]);
        return $stmt->fetchAll();
    }

    // Chỉ trả về thông báo của đúng người dùng, kèm mã sản phẩm của đánh giá (null nếu đánh giá đã bị xóa).
    public function findOwned($id, $userId) {
        $stmt = $this->conn->prepare(
            'SELECT t.maThongBao, t.loai, t.maLienQuan, r.maSanPham
             FROM tblThongBao t
             LEFT JOIN tblDanhGiaSanPham r ON t.loai = :t AND r.maDanhGia = t.maLienQuan
             WHERE t.maThongBao = :id AND t.maNguoiDung = :u'
        );
        $stmt->execute(['t' => self::TYPE_REVIEW_REPLY, 'id' => $id, 'u' => $userId]);
        return $stmt->fetch() ?: null;
    }

    public function markRead($id, $userId) {
        $stmt = $this->conn->prepare('UPDATE tblThongBao SET daDoc = 1 WHERE maThongBao = :id AND maNguoiDung = :u');
        return $stmt->execute(['id' => $id, 'u' => $userId]);
    }

    public function markAllRead($userId) {
        $stmt = $this->conn->prepare('UPDATE tblThongBao SET daDoc = 1 WHERE maNguoiDung = :u AND daDoc = 0');
        return $stmt->execute(['u' => $userId]);
    }
}
