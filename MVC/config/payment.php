<?php
// Cấu hình thanh toán QR và thông tin quán in trên hóa đơn.
// >>> NHÓM CẦN ĐỔI 3 DÒNG "bank..." / "account..." thành tài khoản ngân hàng thật của nhóm/quán. <<<
return [
    // Mã ngân hàng theo VietQR (ví dụ: MB, VCB, TCB, ACB, BIDV, VPB, TPB, ICB). Xem danh sách: https://api.vietqr.io/v2/banks
    'bankId'      => 'MB',
    'accountNo'   => '0000000000',        // số tài khoản nhận tiền
    'accountName' => 'NAU COFFEE',        // tên chủ tài khoản (viết hoa, không dấu)
    'bankLabel'   => 'MB Bank',           // tên ngân hàng hiển thị cho khách
    'template'    => 'compact2',          // kiểu ảnh QR của VietQR: compact2 | compact | qr_only | print
    'contentPrefix' => 'NAUCOFFEE DH',    // nội dung chuyển khoản = tiền tố + mã đơn, ví dụ "NAUCOFFEE DH12"

    // Thông tin quán in trên hóa đơn PDF (khớp phần chân trang website).
    'shopName'    => 'Nâu Coffee',
    'shopAddress' => '123 Đường Cà Phê, Phường Trung Tâm',
    'shopPhone'   => '0900 123 456',
    'shopEmail'   => 'hello@naucoffee.vn',
];
