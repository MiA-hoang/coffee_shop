Admin tên đăng nhập là Admin, mật khẩu là Admin@12345 
Có 1 tài khoản admin và 10 tài khoản người dùng lưu trong db với mật khẩu là: User@12345
Các bảng dữ liệu
- tblNguoiDung
- tblDanhMuc
- tblSanPham
- tblDonHang 
- tblChiTietDonHang
- tblDanhGiaSanPham
- tblPasswordReset 
Phân quyền
Admin Quản lý sản phẩm, danh mục, khách hàng, đơn hàng, đánh giá và báo cáo thống kê.
CustomerXem sản phẩm, đặt hàng, theo dõi đơn hàng và đánh giá sản phẩm.
Luồng đánh giá
- Người dùng phải đăng nhập để đánh giá sản phẩm.
- Mỗi tài khoản chỉ được đánh giá một lần trên mỗi sản phẩm.
- Chỉ đơn hàng đã hoàn thành mới đủ điều kiện đánh giá.
- Đánh giá phải được Admin duyệt trước khi hiển thị công khai.
