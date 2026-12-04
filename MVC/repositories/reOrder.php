<?php
require_once __DIR__ . '/interface.php';
require_once __DIR__ . '/../models/Order.php';
require_once __DIR__ . '/../models/OrderItem.php';

class reOrder implements RepositoryInterface {
    private $conn;
    public function __construct($db) { $this->conn = $db; }

    // Lưu đơn + chi tiết trong MỘT transaction. Trả về mã đơn mới.
    public function create($order) {
        $this->conn->beginTransaction();
        try {
            $stmt = $this->conn->prepare(
                'INSERT INTO tblDonHang (maNguoiDung, tenKhach, soDienThoai, tongTien, trangThai, phuongThucThanhToan, diaChi, ghiChu)
                 VALUES (:uid, :ten, :sdt, :tong, :tt, :pt, :dc, :gc)'
            );
            $stmt->execute([
                'uid'  => $order->getMaNguoiDung(),
                'ten'  => $order->getTenKhach(),
                'sdt'  => $order->getSoDienThoai(),
                'tong' => $order->getTongTien(),
                'tt'   => $order->getTrangThai(),
                'pt'   => $order->getPhuongThucThanhToan(),
                'dc'   => $order->getDiaChi(),
                'gc'   => $order->getGhiChu(),
            ]);
            $orderId = (int)$this->conn->lastInsertId();

            $itemStmt = $this->conn->prepare(
                'INSERT INTO tblChiTietDonHang (maDonHang, maSanPham, soLuong, donGia)
                 VALUES (:dh, :sp, :sl, :dg)'
            );
            foreach ($order->getItems() as $item) {
                $itemStmt->execute([
                    'dh' => $orderId,
                    'sp' => $item->getMaSanPham(),
                    'sl' => $item->getSoLuong(),
                    'dg' => $item->getDonGia(),
                ]);
            }
            $this->conn->commit();
            return $orderId;
        } catch (Throwable $e) {
            if ($this->conn->inTransaction()) $this->conn->rollBack();
            throw $e;
        }
    }

    // Một đơn dạng object Order (không kèm chi tiết).
    public function getById($id) {
        $stmt = $this->conn->prepare('SELECT * FROM tblDonHang WHERE maDonHang = :id');
        $stmt->execute(['id' => $id]);
        $r = $stmt->fetch();
        if (!$r) return null;
        return new Order($r['maDonHang'], $r['tenKhach'], $r['soDienThoai'], $r['ngayDat'], $r['tongTien'],
                         $r['maNguoiDung'], $r['trangThai'], $r['phuongThucThanhToan'], $r['diaChi'], $r['ghiChu']);
    }

    // Lịch sử đơn của một khách (mới nhất trước), kèm tổng số món.
    public function getByUser($userId) {
        $stmt = $this->conn->prepare(
            'SELECT d.*, COALESCE(SUM(c.soLuong), 0) AS soMon
             FROM tblDonHang d
             LEFT JOIN tblChiTietDonHang c ON c.maDonHang = d.maDonHang
             WHERE d.maNguoiDung = :uid
             GROUP BY d.maDonHang
             ORDER BY d.ngayDat DESC, d.maDonHang DESC'
        );
        $stmt->execute(['uid' => $userId]);
        $orders = $stmt->fetchAll();
        if (!$orders) return [];
        $ids = array_map(static function ($order) { return (int)$order['maDonHang']; }, $orders);
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $itemsStmt = $this->conn->prepare(
            "SELECT c.maDonHang,c.maSanPham,c.soLuong,c.donGia,p.tenSanPham,p.hinhAnh
             FROM tblChiTietDonHang c JOIN tblSanPham p ON p.maSanPham=c.maSanPham
             WHERE c.maDonHang IN ($placeholders) ORDER BY c.maChiTiet"
        );
        $itemsStmt->execute($ids);
        $itemsByOrder = [];
        foreach ($itemsStmt->fetchAll() as $item) $itemsByOrder[(int)$item['maDonHang']][] = $item;
        foreach ($orders as &$order) $order['items'] = $itemsByOrder[(int)$order['maDonHang']] ?? [];
        unset($order);
        return $orders;
    }

    // Products from completed orders that the customer has not reviewed yet.
    public function getReviewPrompts($userId) {
        $stmt = $this->conn->prepare(
            "SELECT DISTINCT p.maSanPham, p.tenSanPham
             FROM tblDonHang o
             INNER JOIN tblChiTietDonHang c ON c.maDonHang = o.maDonHang
             INNER JOIN tblSanPham p ON p.maSanPham = c.maSanPham
             LEFT JOIN tblDanhGiaSanPham r
               ON r.maSanPham = p.maSanPham AND r.maNguoiDung = o.maNguoiDung
             WHERE o.maNguoiDung = :uid AND o.trangThai = 'hoan_thanh'
               AND r.maDanhGia IS NULL
             ORDER BY p.tenSanPham"
        );
        $stmt->execute(['uid' => $userId]);
        return $stmt->fetchAll();
    }

    // Chi tiết một đơn (mảng, có khóa 'items'). Chỉ trả về nếu đơn thuộc đúng khách này.
    public function getDetail($orderId, $userId) {
        $stmt = $this->conn->prepare('SELECT * FROM tblDonHang WHERE maDonHang = :id AND maNguoiDung = :uid');
        $stmt->execute(['id' => $orderId, 'uid' => $userId]);
        $order = $stmt->fetch();
        if (!$order) return null;
        $itemStmt = $this->conn->prepare(
            'SELECT c.maSanPham, c.soLuong, c.donGia, p.tenSanPham, p.hinhAnh
             FROM tblChiTietDonHang c
             INNER JOIN tblSanPham p ON p.maSanPham = c.maSanPham
             WHERE c.maDonHang = :id
             ORDER BY c.maChiTiet'
        );
        $itemStmt->execute(['id' => $orderId]);
        $order['items'] = $itemStmt->fetchAll();
        return $order;
    }

    // Hủy đơn: chỉ thành công khi đơn của khách này VÀ còn "chờ xác nhận".
    // Điều kiện nằm trong cùng câu UPDATE nên không bị lỗi khi hai thao tác chạy cùng lúc.
    public function cancel($orderId, $userId) {
        $stmt = $this->conn->prepare(
            "UPDATE tblDonHang SET trangThai = 'da_huy'
             WHERE maDonHang = :id AND maNguoiDung = :uid AND trangThai = 'cho_xac_nhan'"
        );
        $stmt->execute(['id' => $orderId, 'uid' => $userId]);
        return $stmt->rowCount() > 0;
    }

    // Phía user không sửa/xóa đơn; việc cập nhật trạng thái là của trang admin.
    public function update($object) { throw new BadMethodCallException('Dùng cancel() để hủy đơn.'); }
    public function delete($id) { throw new BadMethodCallException('Không hỗ trợ xóa đơn hàng.'); }
}
