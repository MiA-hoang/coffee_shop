<?php
require_once __DIR__ . '/../models/Order.php';
// Truy vấn đơn hàng dành cho trang quản trị. Tách riêng khỏi reOrder.php (phía khách: đặt/hủy đơn)
// để hai phần không dẫm lên nhau khi ghép code.
class reAdminOrder {
    private $conn;
    public function __construct($db) { $this->conn = $db; }

    // $f = ['status'=>, 'from'=>, 'to'=>, 'q'=>] đã được controller kiểm tra định dạng.
    private function where(array $f) {
        $where = []; $params = [];
        if (($f['status'] ?? '') !== '') { $where[] = 'trangThai = :status'; $params['status'] = $f['status']; }
        if (($f['from'] ?? '') !== '')   { $where[] = 'ngayDat >= :from';    $params['from'] = $f['from'] . ' 00:00:00'; }
        if (($f['to'] ?? '') !== '')     { $where[] = 'ngayDat < :toNext';   $params['toNext'] = date('Y-m-d', strtotime($f['to'] . ' +1 day')) . ' 00:00:00'; }
        if (($f['q'] ?? '') !== '') {
            // Mỗi LIKE một tên tham số riêng: PDO (EMULATE_PREPARES = false) không cho lặp tên.
            $term = '%' . addcslashes(ltrim($f['q'], '#'), '%_\\') . '%';
            $where[] = '(CAST(maDonHang AS CHAR) LIKE :q1 OR tenKhach LIKE :q2 OR soDienThoai LIKE :q3)';
            $params['q1'] = $term; $params['q2'] = $term; $params['q3'] = $term;
        }
        return [$where ? ' WHERE ' . implode(' AND ', $where) : '', $params];
    }

    public function countMatching(array $f) {
        [$sql, $params] = $this->where($f);
        $stmt = $this->conn->prepare('SELECT COUNT(*) FROM tblDonHang' . $sql);
        $stmt->execute($params);
        return (int)$stmt->fetchColumn();
    }

    public function findPage(array $f, $limit, $offset) {
        [$sql, $params] = $this->where($f);
        // LIMIT/OFFSET đã ép kiểu int nên nối thẳng vào câu lệnh.
        $stmt = $this->conn->prepare('SELECT maDonHang, tenKhach, soDienThoai, ngayDat, tongTien, trangThai, phuongThucThanhToan FROM tblDonHang' . $sql
            . ' ORDER BY ngayDat DESC, maDonHang DESC LIMIT ' . (int)$limit . ' OFFSET ' . (int)$offset);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    // Số đơn theo trạng thái, áp dụng ngày + từ khóa nhưng bỏ qua trạng thái đang chọn.
    public function statusCounts(array $f) {
        $f['status'] = '';
        [$sql, $params] = $this->where($f);
        $stmt = $this->conn->prepare('SELECT trangThai, COUNT(*) AS n FROM tblDonHang' . $sql . ' GROUP BY trangThai');
        $stmt->execute($params);
        $counts = array_fill_keys(array_keys(Order::STATUSES), 0);
        foreach ($stmt->fetchAll() as $row) $counts[$row['trangThai']] = (int)$row['n'];
        return $counts;
    }

    public function find($id) {
        $stmt = $this->conn->prepare('SELECT * FROM tblDonHang WHERE maDonHang = :id');
        $stmt->execute(['id' => $id]);
        return $stmt->fetch() ?: null;
    }

    public function items($id) {
        $stmt = $this->conn->prepare('SELECT d.soLuong, d.donGia, p.tenSanPham FROM tblChiTietDonHang d LEFT JOIN tblSanPham p ON p.maSanPham = d.maSanPham WHERE d.maDonHang = :id ORDER BY d.maChiTiet');
        $stmt->execute(['id' => $id]);
        return $stmt->fetchAll();
    }

    // Trạng thái hiện tại, hoặc null nếu không có đơn.
    public function currentStatus($id) {
        $stmt = $this->conn->prepare('SELECT trangThai FROM tblDonHang WHERE maDonHang = :id');
        $stmt->execute(['id' => $id]);
        $v = $stmt->fetchColumn();
        return $v === false ? null : $v;
    }

    // Chỉ cập nhật khi trạng thái vẫn là $old; trả về false nếu người khác vừa đổi trước.
    public function changeStatus($id, $old, $new) {
        $stmt = $this->conn->prepare('UPDATE tblDonHang SET trangThai = :new WHERE maDonHang = :id AND trangThai = :old');
        $stmt->execute(['new' => $new, 'id' => $id, 'old' => $old]);
        return $stmt->rowCount() > 0;
    }

    // Trả về statement để controller đọc từng dòng khi xuất CSV (không tải hết vào bộ nhớ).
    public function exportCursor(array $f) {
        [$sql, $params] = $this->where($f);
        $stmt = $this->conn->prepare('SELECT maDonHang, tenKhach, soDienThoai, diaChi, tongTien, phuongThucThanhToan, trangThai, ngayDat FROM tblDonHang' . $sql . ' ORDER BY ngayDat DESC, maDonHang DESC');
        $stmt->execute($params);
        return $stmt;
    }

    // Các bộ đếm đơn của dashboard trong MỘT câu truy vấn.
    public function dashboardCounters($todayStart, $tomorrowStart) {
        $stmt = $this->conn->prepare("SELECT COUNT(*) AS orders,
                SUM(trangThai = 'cho_xac_nhan') AS pending,
                SUM(trangThai = 'dang_chuan_bi') AS preparing,
                SUM(trangThai = 'hoan_thanh') AS completed,
                SUM(trangThai = 'da_huy') AS cancelled,
                SUM(ngayDat >= :s1 AND ngayDat < :e1) AS todayOrders,
                SUM(CASE WHEN trangThai = 'hoan_thanh' AND ngayDat >= :s2 AND ngayDat < :e2 THEN tongTien ELSE 0 END) AS todayRevenue
            FROM tblDonHang");
        $stmt->execute(['s1' => $todayStart, 'e1' => $tomorrowStart, 's2' => $todayStart, 'e2' => $tomorrowStart]);
        $o = $stmt->fetch();
        return array_map('intval', $o);
    }
}
