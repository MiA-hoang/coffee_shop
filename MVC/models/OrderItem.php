<?php
// Model chi tiết đơn hàng (bảng tblChiTietDonHang).
class OrderItem {
    public $maChiTiet, $maDonHang, $maSanPham, $soLuong, $donGia;
    public function __construct($maChiTiet, $maDonHang, $maSanPham, $soLuong, $donGia) {
        $this->maChiTiet = $maChiTiet; $this->maDonHang = $maDonHang;
        $this->maSanPham = $maSanPham; $this->soLuong = $soLuong; $this->donGia = $donGia;
    }
    public function getMaChiTiet() { return $this->maChiTiet; }
    public function getMaDonHang() { return $this->maDonHang; }
    public function getMaSanPham() { return $this->maSanPham; }
    public function getSoLuong() { return $this->soLuong; }
    public function getDonGia() { return $this->donGia; }
    public function getThanhTien() { return (int)$this->soLuong * (int)$this->donGia; }
}
