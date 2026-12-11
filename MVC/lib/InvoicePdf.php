<?php
require_once __DIR__ . '/SimplePdf.php';
require_once __DIR__ . '/../models/Order.php';

// Vẽ hóa đơn PDF (khổ A4) từ một đơn hàng dạng mảng (kết quả reOrder::getDetail).
class InvoicePdf {
    public static function build(array $order) {
        $cfg = require __DIR__ . '/../config/payment.php';
        $fontDir = __DIR__ . '/../assets/fonts/';
        $pdf = new SimplePdf([
            'F1' => $fontDir . 'BeVietnamPro-Regular.ttf',
            'F2' => $fontDir . 'BeVietnamPro-SemiBold.ttf',
        ], 'Hóa đơn #' . (int)$order['maDonHang']);

        $L = 40; $R = SimplePdf::W - 40; $maxY = SimplePdf::H - 90;
        $cols = ['stt' => $L, 'ten' => $L + 34, 'sl' => $L + 290, 'gia' => $L + 400, 'tt' => $R]; // x; gia/tt căn phải
        $money = function ($v) { return number_format((int)$v, 0, ',', '.') . ' ₫'; };
        $code = 'DH' . str_pad((string)(int)$order['maDonHang'], 6, '0', STR_PAD_LEFT);

        $drawTableHead = function ($y) use ($pdf, $L, $R, $cols) {
            $pdf->fillColor(0.94, 0.90, 0.84);
            $pdf->rect($L, $y, $R - $L, 24);
            $pdf->fillColor(0.23, 0.15, 0.10);
            $pdf->font('F2', 9.5);
            $pdf->text($cols['stt'] + 6, $y + 16, 'STT');
            $pdf->text($cols['ten'], $y + 16, 'Tên món');
            $pdf->textRight($cols['sl'] + 40, $y + 16, 'SL');
            $pdf->textRight($cols['gia'], $y + 16, 'Đơn giá');
            $pdf->textRight($cols['tt'] - 6, $y + 16, 'Thành tiền');
            return $y + 24;
        };

        $pdf->addPage();
        // ----- Đầu hóa đơn -----
        $pdf->fillColor(0.36, 0.24, 0.16);
        $pdf->font('F2', 20);
        $pdf->text($L, 62, $cfg['shopName']);
        $pdf->fillColor(0.40, 0.34, 0.30);
        $pdf->font('F1', 9);
        $pdf->text($L, 80, $cfg['shopAddress']);
        $pdf->text($L, 93, 'ĐT: ' . $cfg['shopPhone'] . '  ·  ' . $cfg['shopEmail']);
        $pdf->fillColor(0.23, 0.15, 0.10);
        $pdf->font('F2', 22);
        $pdf->textRight($R, 62, 'HÓA ĐƠN');
        $pdf->font('F1', 10);
        $pdf->textRight($R, 80, 'Số: ' . $code);
        $pdf->textRight($R, 94, 'Ngày: ' . date('d/m/Y H:i', strtotime($order['ngayDat'])));
        $pdf->strokeColor(0.36, 0.24, 0.16);
        $pdf->line($L, 108, $R, 108, 1.2);

        // ----- Thông tin khách / thanh toán -----
        $y = 132;
        $info = [
            ['Khách hàng', $order['tenKhach']],
            ['Số điện thoại', $order['soDienThoai']],
            ['Địa chỉ giao hàng', $order['diaChi'] ?? ''],
            ['Thanh toán', Order::paymentLabel($order['phuongThucThanhToan'])],
            ['Tình trạng', Order::paymentStatus($order['phuongThucThanhToan'], $order['trangThai'])],
        ];
        foreach ($info as $row) {
            $pdf->font('F1', 10);
            $pdf->fillColor(0.45, 0.38, 0.33);
            $pdf->text($L, $y, $row[0] . ':');
            $pdf->fillColor(0.13, 0.10, 0.08);
            $lines = $pdf->wrap((string)$row[1], $R - $L - 120);
            foreach ($lines as $i => $ln) { $pdf->text($L + 120, $y + $i * 14, $ln); }
            $y += 16 + (count($lines) - 1) * 14;
        }

        // ----- Bảng món -----
        $y = $drawTableHead($y + 12);
        $stt = 0;
        foreach ($order['items'] as $it) {
            $stt++;
            $pdf->font('F1', 10);
            $nameLines = $pdf->wrap($it['tenSanPham'], 240);
            $rowH = max(24, count($nameLines) * 14 + 10);
            if ($y + $rowH > $maxY) { // sang trang mới
                $pdf->addPage();
                $y = $drawTableHead(50);
            }
            $pdf->fillColor(0.13, 0.10, 0.08);
            $pdf->font('F1', 10);
            $pdf->text($cols['stt'] + 8, $y + 16, (string)$stt);
            foreach ($nameLines as $i => $ln) $pdf->text($cols['ten'], $y + 16 + $i * 14, $ln);
            $pdf->textRight($cols['sl'] + 40, $y + 16, (string)(int)$it['soLuong']);
            $pdf->textRight($cols['gia'], $y + 16, $money($it['donGia']));
            $pdf->textRight($cols['tt'] - 6, $y + 16, $money((int)$it['soLuong'] * (int)$it['donGia']));
            $y += $rowH;
            $pdf->strokeColor(0.85, 0.80, 0.72);
            $pdf->line($L, $y, $R, $y, 0.5);
        }

        // ----- Tổng cộng -----
        if ($y + 70 > $maxY) { $pdf->addPage(); $y = 50; }
        $y += 22;
        $pdf->fillColor(0.23, 0.15, 0.10);
        $pdf->font('F2', 12);
        $pdf->textRight($cols['gia'], $y, 'Tổng cộng');
        $pdf->font('F2', 14);
        $pdf->fillColor(0.36, 0.24, 0.16);
        $pdf->textRight($cols['tt'] - 6, $y, $money($order['tongTien']));

        if (!empty($order['ghiChu'])) {
            $y += 34;
            $pdf->font('F2', 10);
            $pdf->fillColor(0.23, 0.15, 0.10);
            $pdf->text($L, $y, 'Ghi chú:');
            $pdf->font('F1', 10);
            $pdf->fillColor(0.13, 0.10, 0.08);
            foreach ($pdf->wrap($order['ghiChu'], $R - $L - 60) as $i => $ln) $pdf->text($L + 52, $y + $i * 14, $ln);
        }

        // ----- Chân trang (mọi trang) -----
        for ($pg = 0; $pg < $pdf->pageCount(); $pg++) {
            $pdf->setPage($pg);
            $pdf->strokeColor(0.85, 0.80, 0.72);
            $pdf->line($L, SimplePdf::H - 70, $R, SimplePdf::H - 70, 0.5);
            $pdf->fillColor(0.40, 0.34, 0.30);
            $pdf->font('F1', 9.5);
            $pdf->textCenter(SimplePdf::W / 2, SimplePdf::H - 52, 'Cảm ơn quý khách đã ủng hộ ' . $cfg['shopName'] . '!');
            $pdf->font('F1', 8);
            $pdf->textCenter(SimplePdf::W / 2, SimplePdf::H - 38, 'Hóa đơn được tạo tự động từ hệ thống website, không cần chữ ký và đóng dấu.  ·  Trang ' . ($pg + 1) . '/' . $pdf->pageCount());
        }

        return $pdf->output();
    }
}

