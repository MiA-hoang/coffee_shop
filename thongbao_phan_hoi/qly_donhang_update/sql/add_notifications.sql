-- Thông báo cho khách hàng (hiện dùng cho: admin phản hồi đánh giá).
-- Chạy một lần trên db_coffeeshop nếu database đã có sẵn. Cơ sở dữ liệu mới nạp từ database.sql thì không cần.
CREATE TABLE IF NOT EXISTS tblThongBao (
 maThongBao BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 maNguoiDung INT UNSIGNED NOT NULL,
 loai VARCHAR(30) NOT NULL,
 tieuDe VARCHAR(150) NOT NULL,
 noiDung VARCHAR(500) NOT NULL,
 maLienQuan BIGINT UNSIGNED NULL,
 daDoc TINYINT(1) NOT NULL DEFAULT 0,
 ngayTao TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 INDEX idx_thong_bao_nguoi_dung (maNguoiDung, daDoc, ngayTao),
 INDEX idx_thong_bao_lien_quan (loai, maLienQuan),
 CONSTRAINT fk_thong_bao_nguoi_dung FOREIGN KEY (maNguoiDung)
   REFERENCES tblNguoiDung(maNguoiDung) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
