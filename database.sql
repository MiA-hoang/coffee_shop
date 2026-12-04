
CREATE DATABASE IF NOT EXISTS db_coffeeshop CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE db_coffeeshop;
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS tblDanhMuc (
 maDanhMuc INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 tenDanhMuc VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS tblSanPham (
 maSanPham INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 tenSanPham VARCHAR(150) NOT NULL,
 gia INT UNSIGNED NOT NULL,
 moTa VARCHAR(500) NULL,
 hinhAnh VARCHAR(255) NULL,
 maDanhMuc INT UNSIGNED NOT NULL,
 FOREIGN KEY (maDanhMuc) REFERENCES tblDanhMuc(maDanhMuc) ON DELETE RESTRICT,
 CHECK (gia > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS tblNguoiDung (
 maNguoiDung INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 tenDangNhap VARCHAR(50) NOT NULL UNIQUE,
 email VARCHAR(255) NULL UNIQUE,
 soDienThoai VARCHAR(20) NULL,
 matKhau VARCHAR(255) NOT NULL,
 hoTen VARCHAR(100) NOT NULL,
 vaiTro ENUM('admin','customer') NOT NULL DEFAULT 'customer'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO tblNguoiDung
 (tenDangNhap, email, soDienThoai, matKhau, hoTen, vaiTro)
VALUES
 ('admin', 'admin@coffeeshop.local', '0900000000',
  '$2y$12$IVi4re7bPXCthiRTw8dJ4uZGfTXdWNeVucuQlaN6aNUOO3wvZ5You',
  'Quản trị viên', 'admin');

INSERT IGNORE INTO tblNguoiDung
 (tenDangNhap, email, soDienThoai, matKhau, hoTen, vaiTro)
VALUES
 ('ngocanh01', 'ngocanh01@example.com', '0900000001',
  '$2y$12$k.WLAKmx96477Yy9J6mH9OxQIq6/gQYLGAyVG9kBHGagX/Nkf4Ane',
  'Nguyễn Ngọc Anh', 'customer'),
 ('minhthu02', 'minhthu02@example.com', '0900000002',
  '$2y$12$k.WLAKmx96477Yy9J6mH9OxQIq6/gQYLGAyVG9kBHGagX/Nkf4Ane',
  'Trần Minh Thư', 'customer'),
 ('hoangnam03', 'hoangnam03@example.com', '0900000003',
  '$2y$12$k.WLAKmx96477Yy9J6mH9OxQIq6/gQYLGAyVG9kBHGagX/Nkf4Ane',
  'Lê Hoàng Nam', 'customer'),
 ('thanhha04', 'thanhha04@example.com', '0900000004',
  '$2y$12$k.WLAKmx96477Yy9J6mH9OxQIq6/gQYLGAyVG9kBHGagX/Nkf4Ane',
  'Phạm Thanh Hà', 'customer'),
 ('quocbao05', 'quocbao05@example.com', '0900000005',
  '$2y$12$k.WLAKmx96477Yy9J6mH9OxQIq6/gQYLGAyVG9kBHGagX/Nkf4Ane',
  'Đỗ Quốc Bảo', 'customer'),
 ('linhchi06', 'linhchi06@example.com', '0900000006',
  '$2y$12$k.WLAKmx96477Yy9J6mH9OxQIq6/gQYLGAyVG9kBHGagX/Nkf4Ane',
  'Vũ Linh Chi', 'customer'),
 ('tuananh07', 'tuananh07@example.com', '0900000007',
  '$2y$12$k.WLAKmx96477Yy9J6mH9OxQIq6/gQYLGAyVG9kBHGagX/Nkf4Ane',
  'Ngô Tuấn Anh', 'customer'),
 ('phuonguyen08', 'phuonguyen08@example.com', '0900000008',
  '$2y$12$k.WLAKmx96477Yy9J6mH9OxQIq6/gQYLGAyVG9kBHGagX/Nkf4Ane',
  'Bùi Phương Uyên', 'customer'),
 ('ducanh09', 'ducanh09@example.com', '0900000009',
  '$2y$12$k.WLAKmx96477Yy9J6mH9OxQIq6/gQYLGAyVG9kBHGagX/Nkf4Ane',
  'Đặng Đức Anh', 'customer'),
 ('thuyduong10', 'thuyduong10@example.com', '0900000010',
  '$2y$12$k.WLAKmx96477Yy9J6mH9OxQIq6/gQYLGAyVG9kBHGagX/Nkf4Ane',
  'Phan Thùy Dương', 'customer');


CREATE TABLE IF NOT EXISTS tblPasswordReset (
 maReset BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 maNguoiDung INT UNSIGNED NOT NULL,
 tokenHash CHAR(64) NOT NULL UNIQUE,
 expiresAt DATETIME NOT NULL,
 usedAt DATETIME NULL,
 createdAt DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 INDEX idx_password_reset_user (maNguoiDung),
 FOREIGN KEY (maNguoiDung) REFERENCES tblNguoiDung(maNguoiDung) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS tblDonHang (
 maDonHang INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 maNguoiDung INT UNSIGNED NULL,
 tenKhach VARCHAR(100) NOT NULL,
 soDienThoai VARCHAR(20) NOT NULL,
 ngayDat DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 tongTien INT UNSIGNED NOT NULL DEFAULT 0,
 trangThai ENUM('cho_xac_nhan','dang_chuan_bi','hoan_thanh','da_huy') NOT NULL DEFAULT 'cho_xac_nhan',
 phuongThucThanhToan VARCHAR(20) NOT NULL DEFAULT 'COD',
 diaChi VARCHAR(255) NULL,
 ghiChu VARCHAR(500) NULL,
 INDEX idx_order_customer (maNguoiDung),
 FOREIGN KEY (maNguoiDung) REFERENCES tblNguoiDung(maNguoiDung) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS tblChiTietDonHang (
 maChiTiet INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 maDonHang INT UNSIGNED NOT NULL,
 maSanPham INT UNSIGNED NOT NULL,
 soLuong SMALLINT UNSIGNED NOT NULL,
 donGia INT UNSIGNED NOT NULL,
 FOREIGN KEY (maDonHang) REFERENCES tblDonHang(maDonHang) ON DELETE CASCADE,
 FOREIGN KEY (maSanPham) REFERENCES tblSanPham(maSanPham) ON DELETE RESTRICT,
 CHECK (soLuong > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO tblDanhMuc (maDanhMuc,tenDanhMuc) VALUES
(1,'Espresso'),(2,'Latte'),(3,'Cold Brew'),(4,'Tea'),(5,'Pastry'),(6,'Seasonal');

INSERT INTO tblSanPham (tenSanPham,gia,moTa,maDanhMuc)
SELECT 'Espresso',35000,'Double shot, thick crema, bittersweet finish.',1 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM tblSanPham WHERE tenSanPham='Espresso')
UNION ALL SELECT 'Americano',39000,'Espresso lengthened with hot water.',1 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM tblSanPham WHERE tenSanPham='Americano')
UNION ALL SELECT 'Ristretto',37000,'A shorter, sweeter pull of espresso.',1 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM tblSanPham WHERE tenSanPham='Ristretto')
UNION ALL SELECT 'Latte',49000,'Espresso with steamed milk and a thin layer of foam.',2 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM tblSanPham WHERE tenSanPham='Latte')
UNION ALL SELECT 'Vanilla Latte',55000,'Latte sweetened with house-made vanilla syrup.',2 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM tblSanPham WHERE tenSanPham='Vanilla Latte')
UNION ALL SELECT 'Mocha',55000,'Espresso, dark chocolate and steamed milk.',2 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM tblSanPham WHERE tenSanPham='Mocha')
UNION ALL SELECT 'Classic Cold Brew',49000,'Steeped for 18 hours, smooth and low in acidity.',3 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM tblSanPham WHERE tenSanPham='Classic Cold Brew')
UNION ALL SELECT 'Cold Brew Tonic',55000,'Cold brew over tonic water and orange peel.',3 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM tblSanPham WHERE tenSanPham='Cold Brew Tonic')
UNION ALL SELECT 'Peach Tea',45000,'Black tea, peach slices and lemongrass.',4 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM tblSanPham WHERE tenSanPham='Peach Tea')
UNION ALL SELECT 'Jasmine Green Tea',40000,'Lightly floral, served hot or iced.',4 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM tblSanPham WHERE tenSanPham='Jasmine Green Tea')
UNION ALL SELECT 'Butter Croissant',35000,'Baked each morning.',5 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM tblSanPham WHERE tenSanPham='Butter Croissant')
UNION ALL SELECT 'Basque Cheesecake',52000,'Burnt top, creamy centre.',5 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM tblSanPham WHERE tenSanPham='Basque Cheesecake');

UPDATE tblSanPham SET hinhAnh = 'espresso.jpg' WHERE tenSanPham = 'Espresso' AND hinhAnh IS NULL;
UPDATE tblSanPham SET hinhAnh = 'americano.jpg' WHERE tenSanPham = 'Americano' AND hinhAnh IS NULL;
UPDATE tblSanPham SET hinhAnh = 'latte.jpg' WHERE tenSanPham = 'Latte' AND hinhAnh IS NULL;
UPDATE tblSanPham SET hinhAnh = 'vanilla-latte.jpg' WHERE tenSanPham = 'Vanilla Latte' AND hinhAnh IS NULL;
UPDATE tblSanPham SET hinhAnh = 'mocha.jpg' WHERE tenSanPham = 'Mocha' AND hinhAnh IS NULL;
UPDATE tblSanPham SET hinhAnh = 'cold-brew.jpg' WHERE tenSanPham = 'Classic Cold Brew' AND hinhAnh IS NULL;
UPDATE tblSanPham SET hinhAnh = 'ristretto.jpg' WHERE tenSanPham = 'Ristretto' AND hinhAnh IS NULL;
UPDATE tblSanPham SET hinhAnh = 'coldbrewtonic.png' WHERE tenSanPham = 'Cold Brew Tonic' AND hinhAnh IS NULL;
UPDATE tblSanPham SET hinhAnh = 'peachtea.jpg' WHERE tenSanPham = 'Peach Tea' AND hinhAnh IS NULL;
UPDATE tblSanPham SET hinhAnh = 'jasminegreentea.jpg' WHERE tenSanPham = 'Jasmine Green Tea' AND hinhAnh IS NULL;
UPDATE tblSanPham SET hinhAnh = 'buttercroissant.jpg' WHERE tenSanPham = 'Butter Croissant' AND hinhAnh IS NULL;
UPDATE tblSanPham SET hinhAnh = 'basquecheesecake.jpg' WHERE tenSanPham = 'Basque Cheesecake' AND hinhAnh IS NULL;

CREATE TABLE IF NOT EXISTS tblDanhGiaSanPham (
 maDanhGia BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 maSanPham INT UNSIGNED NOT NULL,
 maNguoiDung INT UNSIGNED NULL,
 tenNguoiDanhGia VARCHAR(80) NULL,
 soSao TINYINT UNSIGNED NOT NULL,
 binhLuan VARCHAR(2000) NOT NULL,
 ngayTao TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 phanHoiAdmin VARCHAR(2000) NULL,
 ngayPhanHoi DATETIME NULL,
 INDEX idx_danh_gia_san_pham (maSanPham, ngayTao),
 UNIQUE KEY uq_danh_gia_tai_khoan (maSanPham, maNguoiDung),
 CONSTRAINT fk_danh_gia_san_pham FOREIGN KEY (maSanPham)
   REFERENCES tblSanPham(maSanPham) ON DELETE CASCADE,
 CONSTRAINT fk_danh_gia_tai_khoan FOREIGN KEY (maNguoiDung)
   REFERENCES tblNguoiDung(maNguoiDung) ON DELETE SET NULL,
 CHECK (soSao BETWEEN 1 AND 5)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Đánh giá mẫu cho các sản phẩm; chỉ thêm khi tài khoản chưa đánh giá sản phẩm đó.
INSERT INTO tblDanhGiaSanPham (maSanPham, maNguoiDung, tenNguoiDanhGia, soSao, binhLuan)
SELECT p.maSanPham, u.maNguoiDung, u.hoTen, mau.soSao, mau.binhLuan
FROM (
 SELECT 'Espresso' AS tenSanPham, 'ngocanh01' AS tenDangNhap, 5 AS soSao, 'Cà phê đậm, thơm và lớp crema rất đẹp.' AS binhLuan
 UNION ALL SELECT 'Americano', 'minhthu02', 5, 'Vị cân bằng, dễ uống, hợp để bắt đầu buổi sáng.'
 UNION ALL SELECT 'Ristretto', 'hoangnam03', 5, 'Hương vị cô đọng, hậu vị ngọt và thơm.'
 UNION ALL SELECT 'Latte', 'thanhha04', 5, 'Sữa mịn, vị cà phê rõ mà không quá đắng.'
 UNION ALL SELECT 'Vanilla Latte', 'quocbao05', 4, 'Thơm mùi vanilla, độ ngọt vừa phải.'
 UNION ALL SELECT 'Mocha', 'linhchi06', 5, 'Chocolate và cà phê hòa quyện rất ngon.'
 UNION ALL SELECT 'Classic Cold Brew', 'tuananh07', 5, 'Êm, ít chua và uống lạnh rất sảng khoái.'
 UNION ALL SELECT 'Cold Brew Tonic', 'phuonguyen08', 4, 'Vị tonic tươi mát, kết hợp với cold brew khá thú vị.'
 UNION ALL SELECT 'Peach Tea', 'ducanh09', 5, 'Trà thơm, vị đào dễ chịu và không quá ngọt.'
 UNION ALL SELECT 'Jasmine Green Tea', 'thuyduong10', 5, 'Hương hoa nhài nhẹ, uống nóng hay lạnh đều hợp.'
 UNION ALL SELECT 'Butter Croissant', 'ngocanh01', 5, 'Bánh thơm bơ, vỏ giòn và ruột mềm.'
 UNION ALL SELECT 'Basque Cheesecake', 'minhthu02', 5, 'Bánh béo mịn, phần mặt cháy thơm rất đặc trưng.'
) AS mau
INNER JOIN tblSanPham p ON p.tenSanPham = mau.tenSanPham
INNER JOIN tblNguoiDung u ON u.tenDangNhap = mau.tenDangNhap
WHERE NOT EXISTS (
 SELECT 1 FROM tblDanhGiaSanPham dg
 WHERE dg.maSanPham = p.maSanPham AND dg.maNguoiDung = u.maNguoiDung
);

