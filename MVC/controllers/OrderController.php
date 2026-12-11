<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../repositories/reOrder.php';
require_once __DIR__ . '/../repositories/reProduct.php';
require_once __DIR__ . '/../models/Order.php';
require_once __DIR__ . '/../models/OrderItem.php';
require_once __DIR__ . '/CartController.php';

// Phía khách: thanh toán, đặt hàng, theo dõi và hủy đơn. Tất cả đều yêu cầu đăng nhập.
class OrderController {
    private $orders;
    private $products;
    // COD = thanh toán khi nhận hàng, QR = chuyển khoản quét mã VietQR. (PayOS chưa bật.)
    private $allowedPayments = ['COD', 'QR'];

    public function __construct() {
        $db = (new Database())->connect();
        $this->orders = new reOrder($db);
        $this->products = new reProduct($db);
    }

    // Lịch sử đơn hàng
    public function index() {
        requireLogin();
        $allOrders = $this->orders->getByUser((int)currentUser()['maNguoiDung']);
        $allowedFilters = ['all', Order::STATUS_PENDING, Order::STATUS_PREPARING, Order::STATUS_DONE, Order::STATUS_CANCELLED];
        $statusFilter = $_GET['status'] ?? 'all';
        if (!is_string($statusFilter) || !in_array($statusFilter, $allowedFilters, true)) $statusFilter = 'all';
        $orderCounts = array_fill_keys($allowedFilters, 0);
        foreach ($allOrders as $order) {
            $orderCounts['all']++;
            if (isset($orderCounts[$order['trangThai']])) $orderCounts[$order['trangThai']]++;
        }
        $reviewPrompts = $this->orders->getReviewPrompts((int)currentUser()['maNguoiDung']);
        $orders = $statusFilter === 'all' ? $allOrders : array_values(array_filter($allOrders, static function ($order) use ($statusFilter) { return $order['trangThai'] === $statusFilter; }));
        $flash = $this->takeFlash();
        $pageTitle = 'Đơn hàng của tôi';
        require __DIR__ . '/../views/orders/index.php';
    }

    // Theo dõi một đơn
    public function detail() {
        requireLogin();
        $id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
        $order = ($id !== false && $id > 0) ? $this->orders->getDetail($id, (int)currentUser()['maNguoiDung']) : null;
        if (!$order) { http_response_code(404); exit('Không tìm thấy đơn hàng.'); }
        $qr = ($order['phuongThucThanhToan'] === 'QR' && $order['trangThai'] === Order::STATUS_PENDING) ? $this->qrInfo($order) : null;
        $flash = $this->takeFlash();
        $pageTitle = 'Đơn #' . (int)$order['maDonHang'];
        require __DIR__ . '/../views/orders/detail.php';
    }

    public function repurchase() {
        requireLogin();
        $id=filter_var($_POST['id'] ?? null,FILTER_VALIDATE_INT);
        $order=($id && $id>0) ? $this->orders->getDetail($id,(int)currentUser()['maNguoiDung']) : null;
        if (!$order) $this->redirect(url('Order'),'error','Không tìm thấy đơn hàng để mua lại.');
        foreach ($order['items'] as $item) {
            $productId=(int)$item['maSanPham'];
            $qty=(int)($_SESSION['cart'][$productId] ?? 0)+(int)$item['soLuong'];
            $_SESSION['cart'][$productId]=min(CartController::MAX_QTY,$qty);
        }
        header('Location: '.url('Order','checkout'),true,303); exit;
    }

    // Trang thanh toán (GET)
    public function checkout() {
        requireLogin();
        list($lines, $total) = CartController::buildLines($this->products);
        if (!$lines) $this->redirect(url('Cart'), 'error', 'Giỏ hàng đang trống.');
        $user = currentUser();
        $old = [
            'tenKhach' => $user['hoTen'] ?? '',
            'soDienThoai' => $user['soDienThoai'] ?? '',
            'diaChi' => '',
            'ghiChu' => '',
            'phuongThucThanhToan' => 'COD',
        ];
        $this->showCheckout($lines, $total, [], $old);
    }

    // Xác nhận đặt hàng (POST)
    public function place() {
        requireLogin();
        list($lines, $total) = CartController::buildLines($this->products);
        if (!$lines) $this->redirect(url('Cart'), 'error', 'Giỏ hàng đang trống.');

        $old = [
            'tenKhach' => $this->text('tenKhach'),
            'soDienThoai' => $this->text('soDienThoai'),
            'diaChi' => $this->text('diaChi'),
            'ghiChu' => $this->text('ghiChu'),
            'phuongThucThanhToan' => $this->text('phuongThucThanhToan'),
        ];
        $errors = [];
        if ($old['tenKhach'] === '' || mb_strlen($old['tenKhach'], 'UTF-8') > 100) $errors[] = 'Vui lòng nhập họ tên, tối đa 100 ký tự.';
        $phone = preg_replace('/[ .-]/', '', $old['soDienThoai']);
        if (!preg_match('/^(?:\+?84|0)[0-9]{9,10}$/', $phone)) $errors[] = 'Vui lòng nhập số điện thoại Việt Nam hợp lệ.';
        if ($old['diaChi'] === '' || mb_strlen($old['diaChi'], 'UTF-8') > 255) $errors[] = 'Vui lòng nhập địa chỉ giao hàng, tối đa 255 ký tự.';
        if (mb_strlen($old['ghiChu'], 'UTF-8') > 500) $errors[] = 'Ghi chú tối đa 500 ký tự.';
        if (!in_array($old['phuongThucThanhToan'], $this->allowedPayments, true)) $errors[] = 'Phương thức thanh toán không hợp lệ.';

        if ($errors) {
            $this->showCheckout($lines, $total, $errors, $old);
            return;
        }

        // Chi tiết đơn lấy giá từ database (qua buildLines), không lấy từ form.
        $items = [];
        foreach ($lines as $line) {
            $items[] = new OrderItem(null, null, (int)$line['item']['maSanPham'], $line['soLuong'], (int)$line['item']['gia']);
        }
        $order = new Order(null, $old['tenKhach'], $phone, null, $total, (int)currentUser()['maNguoiDung'],
                           Order::STATUS_PENDING, $old['phuongThucThanhToan'], $old['diaChi'],
                           $old['ghiChu'] === '' ? null : $old['ghiChu'], $items);
        try {
            $orderId = $this->orders->create($order);
        } catch (PDOException $e) {
            error_log('Nau Coffee: không tạo được đơn hàng - ' . $e->getMessage());
            $this->showCheckout($lines, $total, ['Không thể tạo đơn hàng lúc này, vui lòng thử lại.'], $old);
            return;
        }
        unset($_SESSION['cart']);
        $okMsg = $old['phuongThucThanhToan'] === 'QR'
            ? 'Đặt hàng thành công! Vui lòng quét mã QR bên dưới để thanh toán, quán sẽ xác nhận đơn sau khi nhận được tiền.'
            : 'Đặt hàng thành công! Quán sẽ sớm xác nhận đơn của bạn.';
        $this->redirect(url('Order', 'detail', ['id' => $orderId]), 'ok', $okMsg);
    }

    // Hủy đơn (POST)
    public function cancel() {
        requireLogin();
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
        if ($id !== false && $id > 0 && $this->orders->cancel($id, (int)currentUser()['maNguoiDung'])) {
            $this->redirect(url('Order', 'detail', ['id' => $id]), 'ok', 'Đã hủy đơn hàng #' . $id . '.');
        }
        $target = ($id !== false && $id > 0) ? url('Order', 'detail', ['id' => $id]) : url('Order');
        $this->redirect($target, 'error', 'Không thể hủy đơn này (đơn không tồn tại hoặc quán đã xác nhận).');
    }

    // Tải hóa đơn PDF của chính khách (không xuất cho đơn đã hủy).
    public function invoice() {
        requireLogin();
        $id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
        $order = ($id !== false && $id > 0) ? $this->orders->getDetail($id, (int)currentUser()['maNguoiDung']) : null;
        if (!$order) { http_response_code(404); exit('Không tìm thấy đơn hàng.'); }
        if ($order['trangThai'] === Order::STATUS_CANCELLED) {
            $this->redirect(url('Order', 'detail', ['id' => $id]), 'error', 'Đơn hàng đã hủy nên không có hóa đơn.');
        }
        require_once __DIR__ . '/../lib/InvoicePdf.php';
        try {
            $pdf = InvoicePdf::build($order);
        } catch (Throwable $e) {
            error_log('Nau Coffee: không tạo được hóa đơn PDF - ' . $e->getMessage());
            http_response_code(500);
            exit('Không tạo được hóa đơn PDF. Kiểm tra thư mục assets/fonts (cần BeVietnamPro-Regular.ttf và BeVietnamPro-SemiBold.ttf).');
        }
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="HoaDon-DH' . str_pad((string)$id, 6, '0', STR_PAD_LEFT) . '.pdf"');
        header('Content-Length: ' . strlen($pdf));
        header('Cache-Control: private, no-store');
        echo $pdf;
        exit;
    }

    // Dữ liệu hiển thị mã QR thanh toán (VietQR). Số tiền và mã đơn lấy từ database.
    private function qrInfo($order) {
        $cfg = require __DIR__ . '/../config/payment.php';
        $content = $cfg['contentPrefix'] . (int)$order['maDonHang'];
        $img = 'https://img.vietqr.io/image/' . rawurlencode($cfg['bankId']) . '-' . rawurlencode($cfg['accountNo']) . '-' . rawurlencode($cfg['template']) . '.png?'
             . http_build_query(['amount' => (int)$order['tongTien'], 'addInfo' => $content, 'accountName' => $cfg['accountName']], '', '&', PHP_QUERY_RFC3986);
        return [
            'img' => $img,
            'bank' => $cfg['bankLabel'],
            'accountNo' => $cfg['accountNo'],
            'accountName' => $cfg['accountName'],
            'amount' => (int)$order['tongTien'],
            'content' => $content,
        ];
    }

    private function showCheckout($lines, $total, $errors, $old) {
        $pageTitle = 'Thanh toán';
        require __DIR__ . '/../views/orders/checkout.php';
    }
    private function text($key) {
        $v = $_POST[$key] ?? '';
        return is_string($v) ? trim($v) : '';
    }
    private function takeFlash() {
        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);
        return $flash;
    }
    private function redirect($to, $type, $msg) {
        $_SESSION['flash'] = ['type' => $type, 'msg' => $msg];
        header('Location: ' . $to, true, 303);
        exit;
    }
}
