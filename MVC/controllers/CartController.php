<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../repositories/reProduct.php';

// Giỏ hàng lưu trong $_SESSION['cart'] dạng [maSanPham => soLuong].
// Giá luôn được lấy lại từ database, không tin dữ liệu từ trình duyệt.
class CartController {
    const MAX_QTY = 20; // tối đa mỗi món
    private $products;

    public function __construct() {
        $this->products = new reProduct((new Database())->connect());
    }

    // Trả về [$lines, $total]. Món không còn trong database sẽ tự bị bỏ khỏi giỏ.
    public static function buildLines($products) {
        $lines = [];
        $total = 0;
        foreach (($_SESSION['cart'] ?? []) as $id => $qty) {
            $item = $products->getDetail((int)$id);
            if (!$item) { unset($_SESSION['cart'][$id]); continue; }
            $qty = max(1, min(self::MAX_QTY, (int)$qty));
            $sub = (int)$item['gia'] * $qty;
            $lines[] = ['item' => $item, 'soLuong' => $qty, 'thanhTien' => $sub];
            $total += $sub;
        }
        return [$lines, $total];
    }

    public function index() {
        list($lines, $total) = self::buildLines($this->products);
        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);
        $pageTitle = 'Giỏ hàng';
        require __DIR__ . '/../views/cart/index.php';
    }

    public function add() {
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
        $qty = filter_var($_POST['qty'] ?? 1, FILTER_VALIDATE_INT);
        if ($id === false || $id < 1 || !$this->products->getDetail($id)) {
            $this->redirectCart('error', 'Không tìm thấy sản phẩm này.');
        }
        if ($qty === false || $qty < 1) $qty = 1;
        $_SESSION['cart'][$id] = min(self::MAX_QTY, (int)($_SESSION['cart'][$id] ?? 0) + $qty);
        header('Location: ' . url('Product', 'detail', ['id' => $id, 'added' => '1']), true, 303);
        exit;
    }

    public function update() {
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
        $qty = filter_var($_POST['qty'] ?? null, FILTER_VALIDATE_INT);
        if ($id === false || $qty === false || !isset($_SESSION['cart'][$id])) {
            $this->redirectCart('error', 'Không thể cập nhật giỏ hàng.');
        }
        if ($qty <= 0) {
            unset($_SESSION['cart'][$id]);
            $this->redirectCart('ok', 'Đã xóa món khỏi giỏ hàng.');
        }
        $_SESSION['cart'][$id] = min(self::MAX_QTY, $qty);
        $this->redirectCart('ok', 'Đã cập nhật số lượng.');
    }

    public function remove() {
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
        if ($id !== false) unset($_SESSION['cart'][$id]);
        $this->redirectCart('ok', 'Đã xóa món khỏi giỏ hàng.');
    }

    private function redirectCart($type, $msg) {
        $_SESSION['flash'] = ['type' => $type, 'msg' => $msg];
        header('Location: ' . url('Cart'), true, 303);
        exit;
    }
}
