<?php
// Model đơn hàng (bảng tblDonHang). $items là danh sách OrderItem khi tạo đơn mới.
class Order {
    const STATUS_PENDING = 'cho_xac_nhan';
    const STATUS_PREPARING = 'dang_chuan_bi';
    const STATUS_DONE = 'hoan_thanh';
    const STATUS_CANCELLED = 'da_huy';

    const STATUSES = [
        'cho_xac_nhan'  => 'Chờ xác nhận',
        'dang_chuan_bi' => 'Đang chuẩn bị',
        'hoan_thanh'    => 'Hoàn thành',
        'da_huy'        => 'Đã hủy',
    ];
    const PAYMENTS = [
        'COD'   => 'Thanh toán khi nhận hàng (COD)',
        'QR'    => 'Chuyển khoản qua mã QR',
        'PAYOS' => 'Thanh toán online qua PayOS',
    ];

    public $maDonHang, $tenKhach, $soDienThoai, $ngayDat, $tongTien;
    public $maNguoiDung, $trangThai, $phuongThucThanhToan, $diaChi, $ghiChu, $items;

    public function __construct($maDonHang, $tenKhach, $soDienThoai, $ngayDat, $tongTien,
                                $maNguoiDung = null, $trangThai = 'cho_xac_nhan', $phuongThucThanhToan = 'COD',
                                $diaChi = null, $ghiChu = null, $items = []) {
        $this->maDonHang = $maDonHang; $this->tenKhach = $tenKhach;
        $this->soDienThoai = $soDienThoai; $this->ngayDat = $ngayDat; $this->tongTien = $tongTien;
        $this->maNguoiDung = $maNguoiDung; $this->trangThai = $trangThai;
        $this->phuongThucThanhToan = $phuongThucThanhToan; $this->diaChi = $diaChi;
        $this->ghiChu = $ghiChu; $this->items = $items;
    }
    public function getMaDonHang() { return $this->maDonHang; }
    public function getTenKhach() { return $this->tenKhach; }
    public function getSoDienThoai() { return $this->soDienThoai; }
    public function getNgayDat() { return $this->ngayDat; }
    public function getTongTien() { return $this->tongTien; }
    public function getMaNguoiDung() { return $this->maNguoiDung; }
    public function getTrangThai() { return $this->trangThai; }
    public function getPhuongThucThanhToan() { return $this->phuongThucThanhToan; }
    public function getDiaChi() { return $this->diaChi; }
    public function getGhiChu() { return $this->ghiChu; }
    public function getItems() { return $this->items; }

    public static function statusLabel($code) { return self::STATUSES[$code] ?? (string)$code; }
    public static function paymentLabel($code) { return self::PAYMENTS[$code] ?? (string)$code; }
    // Tình trạng thanh toán hiển thị cho khách (suy ra từ phương thức + trạng thái đơn):
    // QR: quán chỉ xác nhận đơn sau khi nhận được tiền; COD: thu tiền khi giao, hoàn thành = đã thu.
    public static function paymentStatus($method, $status) {
        if ($status === self::STATUS_CANCELLED) return 'Đã hủy';
        if ($method === 'QR') return $status === self::STATUS_PENDING ? 'Chờ thanh toán' : 'Đã thanh toán';
        return $status === self::STATUS_DONE ? 'Đã thanh toán' : 'Thanh toán khi nhận hàng';
    }
    // Khách chỉ được hủy khi quán chưa xác nhận đơn.
    public static function canCancel($status) { return $status === self::STATUS_PENDING; }

    // Luồng trạng thái hợp lệ phía admin: chờ xác nhận → đang chuẩn bị → hoàn thành; hủy được khi chưa hoàn thành.
    const TRANSITIONS = [
        'cho_xac_nhan'  => ['dang_chuan_bi', 'da_huy'],
        'dang_chuan_bi' => ['hoan_thanh', 'da_huy'],
        'hoan_thanh'    => [],
        'da_huy'        => [],
    ];
    public static function allowedTransitions($from) { return self::TRANSITIONS[$from] ?? []; }
    public static function canTransition($from, $to) { return in_array($to, self::allowedTransitions($from), true); }
}
