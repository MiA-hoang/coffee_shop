-- Tùy chọn: tăng tốc trang Đơn hàng khi có nhiều đơn (lọc theo trạng thái + ngày, sắp xếp theo ngày).
-- Chạy một lần trên db_coffeeshop. Nếu nhóm đồng ý, chép 2 dòng INDEX này vào CREATE TABLE tblDonHang trong database.sql.
ALTER TABLE tblDonHang
  ADD INDEX idx_order_status_date (trangThai, ngayDat),
  ADD INDEX idx_order_date (ngayDat);
