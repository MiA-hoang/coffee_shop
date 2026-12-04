UPDATE:
- database.php(gồm các bảng: tblDanhMuc, tblSanPham, tblNguoiDung, tblPasswordReset, tblDonHang, tblChiTietDonHang, tblDanhGiaSanPham
- Xử lí login cho khách hàng
- Thêm trang cho admin 
- Tạo 1 tài khoản admin tên đăng nhập: Admin, mật khẩu : Admin@12345 và 10 tài khoản khách hàng giả định lưu trong database với mật khẩu là: User@12345
- Luồng hoạt động: 
+ Khách hàng đặt đồ uống xong mới có quyền review sản phẩm, mọi khách hàng đều thấy review đó
+ Admin sẽ có quyền xóa review ko ổn và phản hồi 
+ Admin sẽ điều chỉnh trạng thái đơn hàng 

UPDATE (Dũng):
- Phân trang, sắp xếp, tìm kiếm, lọc sản phẩm
- Quản lý sản phẩm (thêm/sửa/xóa/ảnh), đổi tên danh mục, quản lý tồn kho
- File đã sửa: ProductController.php, reProduct.php, Product.php, CategoryController.php,
  reCategory.php, products/index|_item|detail|add.php, _pagination.php, inventory.php,
  categories/index.php, admin/_sidebar.php, index.php, database.sql, style.css, header.php
- Lưu ý: import lại database.sql (có thêm cột soLuongTon)
