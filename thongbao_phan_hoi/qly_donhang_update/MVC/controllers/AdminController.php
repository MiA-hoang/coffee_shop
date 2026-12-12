<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/Order.php';
require_once __DIR__ . '/../repositories/reAdminOrder.php';

class AdminController {
    public function index() {
        requireRole('admin');
        $db = (new Database())->connect();
        $analytics = $this->analytics($db);
        $pageTitle = 'Quản trị';
        require __DIR__ . '/../views/admin/index.php';
    }
    public function report() {
        requireRole('admin');
        $db = (new Database())->connect();
        $analytics = $this->analytics($db);
        $pageTitle = 'Báo cáo thống kê';
        require __DIR__ . '/../views/admin/report.php';
    }
    public function customers() {
        requireRole('admin');
        $db=(new Database())->connect(); $raw=$_GET['q'] ?? '';
        if (!is_string($raw)) { http_response_code(400); exit('Từ khóa không hợp lệ.'); }
        $q=trim($raw);
        $sql="SELECT u.maNguoiDung,u.hoTen,u.tenDangNhap,u.email,u.soDienThoai,COUNT(o.maDonHang) AS soDon,COALESCE(SUM(CASE WHEN o.trangThai='hoan_thanh' THEN o.tongTien ELSE 0 END),0) AS tongMua FROM tblNguoiDung u LEFT JOIN tblDonHang o ON o.maNguoiDung=u.maNguoiDung WHERE u.vaiTro='customer'";
        $params=[];
        if ($q!=='') { $sql.=' AND (u.hoTen LIKE :q1 OR u.tenDangNhap LIKE :q2 OR u.email LIKE :q3 OR u.soDienThoai LIKE :q4)'; $term='%'.$q.'%'; $params=['q1'=>$term,'q2'=>$term,'q3'=>$term,'q4'=>$term]; }
        $sql.=' GROUP BY u.maNguoiDung ORDER BY soDon DESC,u.hoTen LIMIT 200';
        $stmt=$db->prepare($sql); $stmt->execute($params); $customers=$stmt->fetchAll();
        $pageTitle='Quản lý khách hàng'; require __DIR__.'/../views/admin/customers.php';
    }
    public function customerDetail() {
        requireRole('admin'); $id=filter_var($_GET['id'] ?? null,FILTER_VALIDATE_INT);
        if (!$id || $id<1) { http_response_code(400); exit('Mã khách hàng không hợp lệ.'); }
        $db=(new Database())->connect(); $stmt=$db->prepare("SELECT maNguoiDung,hoTen,tenDangNhap,email,soDienThoai FROM tblNguoiDung WHERE maNguoiDung=:id AND vaiTro='customer'");
        $stmt->execute(['id'=>$id]); $customer=$stmt->fetch();
        if (!$customer) { http_response_code(404); exit('Không tìm thấy khách hàng.'); }
        $stmt=$db->prepare('SELECT maDonHang,ngayDat,tongTien,trangThai FROM tblDonHang WHERE maNguoiDung=:id ORDER BY ngayDat DESC,maDonHang DESC');
        $stmt->execute(['id'=>$id]); $orders=$stmt->fetchAll();
        $pageTitle='Khách hàng · '.$customer['hoTen']; require __DIR__.'/../views/admin/customer_detail.php';
    }
    public function updateCustomer() {
        requireRole('admin'); $id=filter_var($_POST['id'] ?? null,FILTER_VALIDATE_INT);
        $name=$_POST['hoTen'] ?? ''; $email=$_POST['email'] ?? ''; $phone=$_POST['soDienThoai'] ?? '';
        if (!$id || !is_string($name) || !is_string($email) || !is_string($phone)) { http_response_code(400); exit('Thông tin khách hàng không hợp lệ.'); }
        $name=trim($name); $email=strtolower(trim($email)); $phone=trim($phone);
        if ($name==='' || mb_strlen($name,'UTF-8')>100 || ($email!=='' && (!filter_var($email,FILTER_VALIDATE_EMAIL) || strlen($email)>255)) || strlen($phone)>20) {
            $_SESSION['adminFlash']=['type'=>'error','message'=>'Vui lòng kiểm tra họ tên, email và số điện thoại.'];
        } else {
            try { $db=(new Database())->connect(); $stmt=$db->prepare("UPDATE tblNguoiDung SET hoTen=:name,email=:email,soDienThoai=:phone WHERE maNguoiDung=:id AND vaiTro='customer'"); $stmt->execute(['name'=>$name,'email'=>$email===''?null:$email,'phone'=>$phone===''?null:$phone,'id'=>$id]); $_SESSION['adminFlash']=['type'=>'success','message'=>'Đã cập nhật thông tin khách hàng.']; }
            catch (PDOException $e) { $_SESSION['adminFlash']=['type'=>'error','message'=>'Email này đã được tài khoản khác sử dụng.']; }
        }
        header('Location: '.url('Admin','customerDetail',['id'=>$id]),true,303); exit;
    }
    private function analytics($db) {
        $monthStart = date('Y-m-01');
        $nextMonth = date('Y-m-01', strtotime('+1 month'));
        $previousStart = date('Y-m-01', strtotime('-1 month'));
        $todayStart = date('Y-m-d 00:00:00');
        $tomorrowStart = date('Y-m-d 00:00:00', strtotime('+1 day'));
        $o = (new reAdminOrder($db))->dashboardCounters($todayStart, $tomorrowStart);
        $rating = $db->query('SELECT COALESCE(AVG(soSao),0) AS avgStar, COUNT(*) AS n FROM tblDanhGiaSanPham')->fetch();
        $stats = [
            'orders' => (int)$o['orders'],
            'customers' => (int)$db->query("SELECT COUNT(*) FROM tblNguoiDung WHERE vaiTro='customer'")->fetchColumn(),
            'products' => (int)$db->query('SELECT COUNT(*) FROM tblSanPham')->fetchColumn(),
            'averageRating' => (float)$rating['avgStar'],
            'pendingOrders' => (int)$o['pending'],
            'preparingOrders' => (int)$o['preparing'],
            'reviewCount' => (int)$rating['n'],
            'completedOrders' => (int)$o['completed'],
            'cancelledOrders' => (int)$o['cancelled'],
            'todayOrders' => (int)$o['todayOrders'],
            'todayRevenue' => (int)$o['todayRevenue'],
        ];
        $revenueStmt = $db->prepare("SELECT COALESCE(SUM(tongTien),0) FROM tblDonHang WHERE trangThai='hoan_thanh' AND ngayDat >= :start AND ngayDat < :end");
        $revenueStmt->execute(['start'=>$monthStart,'end'=>$nextMonth]); $revenue=(int)$revenueStmt->fetchColumn();
        $revenueStmt->execute(['start'=>$previousStart,'end'=>$monthStart]); $previousRevenue=(int)$revenueStmt->fetchColumn();
        $dailyStmt=$db->prepare("SELECT DAY(ngayDat) AS ngay,SUM(tongTien) AS doanhThu FROM tblDonHang WHERE trangThai='hoan_thanh' AND ngayDat >= :start AND ngayDat < :end GROUP BY DAY(ngayDat)");
        $dailyStmt->execute(['start'=>$monthStart,'end'=>$nextMonth]); $daily=array_fill(1,(int)date('t'),0);
        foreach($dailyStmt->fetchAll() as $row) $daily[(int)$row['ngay']]=(int)$row['doanhThu'];
        $stmt=$db->prepare("SELECT p.maSanPham,p.tenSanPham,p.hinhAnh,SUM(d.soLuong) AS soLuongBan,SUM(d.soLuong*d.donGia) AS doanhThu FROM tblChiTietDonHang d JOIN tblDonHang o ON o.maDonHang=d.maDonHang JOIN tblSanPham p ON p.maSanPham=d.maSanPham WHERE o.trangThai='hoan_thanh' AND o.ngayDat >= :start AND o.ngayDat < :end GROUP BY p.maSanPham,p.tenSanPham,p.hinhAnh ORDER BY soLuongBan DESC,doanhThu DESC LIMIT 5");
        $stmt->execute(['start'=>$monthStart,'end'=>$nextMonth]); $bestSellers=$stmt->fetchAll();
        $stmt=$db->prepare("SELECT u.maNguoiDung,u.hoTen,COUNT(o.maDonHang) AS soDon,SUM(o.tongTien) AS tongChi FROM tblNguoiDung u JOIN tblDonHang o ON o.maNguoiDung=u.maNguoiDung WHERE u.vaiTro='customer' AND o.trangThai='hoan_thanh' AND o.ngayDat >= :start AND o.ngayDat < :end GROUP BY u.maNguoiDung,u.hoTen ORDER BY soDon DESC,tongChi DESC LIMIT 5");
        $stmt->execute(['start'=>$monthStart,'end'=>$nextMonth]); $topCustomers=$stmt->fetchAll();
        $recentOrders=$db->query('SELECT o.maDonHang,o.tenKhach,o.ngayDat,o.tongTien,o.trangThai,COALESCE(SUM(d.soLuong),0) AS soMon FROM tblDonHang o LEFT JOIN tblChiTietDonHang d ON d.maDonHang=o.maDonHang GROUP BY o.maDonHang ORDER BY o.ngayDat DESC,o.maDonHang DESC LIMIT 5')->fetchAll();
        $revenueChange = $previousRevenue > 0 ? (($revenue - $previousRevenue) / $previousRevenue) * 100 : null;
        return ['stats'=>$stats,'revenue'=>$revenue,'previousRevenue'=>$previousRevenue,'revenueChange'=>$revenueChange,'daily'=>$daily,'bestSellers'=>$bestSellers,'topCustomers'=>$topCustomers,'recentOrders'=>$recentOrders,'monthLabel'=>date('m/Y')];
    }
    // ---------- Quản lý đơn hàng (admin) ----------

    // Đọc và kiểm tra bộ lọc từ mảng $src ($_GET hoặc $_POST). Giá trị sai bị bỏ qua.
    private function readOrderFilters($src, $prefix = '') {
        $get = function ($key) use ($src, $prefix) {
            $v = $src[$prefix . $key] ?? '';
            return is_string($v) ? trim($v) : '';
        };
        $status = $get('status');
        if (!isset(Order::STATUSES[$status])) $status = '';
        $validDate = function ($d) {
            $dt = DateTime::createFromFormat('Y-m-d', $d);
            return $dt && $dt->format('Y-m-d') === $d ? $d : '';
        };
        $from = $validDate($get('from'));
        $to = $validDate($get('to'));
        if ($from !== '' && $to !== '' && $from > $to) { $tmp = $from; $from = $to; $to = $tmp; }
        $q = mb_substr($get('q'), 0, 100, 'UTF-8');
        return ['status' => $status, 'from' => $from, 'to' => $to, 'q' => $q];
    }

    // Link về danh sách đơn, giữ nguyên bộ lọc đang chọn.
    private function orderListUrl($f, $page = 1) {
        $params = array_filter($f, static function ($v) { return $v !== ''; });
        if ($page > 1) $params['page'] = $page;
        return url('Admin', 'orders', $params);
    }

    public function orders() {
        requireRole('admin');
        $repo = new reAdminOrder((new Database())->connect());
        $filters = $this->readOrderFilters($_GET);

        // Phân trang: 20 đơn mỗi trang.
        $perPage = 20;
        $matchedCount = $repo->countMatching($filters);
        $pageCount = max(1, (int)ceil($matchedCount / $perPage));
        $page = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT);
        $page = min($pageCount, max(1, $page ?: 1));
        $orders = $repo->findPage($filters, $perPage, ($page - 1) * $perPage);

        // Số trên mỗi nút lọc nhanh khớp với số đơn hiện ra khi bấm nút đó.
        $statusCounts = $repo->statusCounts($filters);
        $totalCount = array_sum($statusCounts);
        $isFiltered = $filters['status'] !== '' || $filters['from'] !== '' || $filters['to'] !== '' || $filters['q'] !== '';
        $exportUrl = url('Admin', 'exportOrders', array_filter($filters, static function ($v) { return $v !== ''; }));

        $pageTitle = 'Quản lý đơn hàng';
        require __DIR__ . '/../views/admin/orders.php';
    }

    public function orderDetail() {
        requireRole('admin');
        $id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
        if (!$id || $id < 1) { http_response_code(400); exit('Mã đơn hàng không hợp lệ.'); }
        $repo = new reAdminOrder((new Database())->connect());
        $order = $repo->find($id);
        if (!$order) { http_response_code(404); exit('Không tìm thấy đơn hàng.'); }
        $items = $repo->items($id);
        $nextStatuses = Order::allowedTransitions($order['trangThai']);
        $pageTitle = 'Đơn hàng #' . (int)$id;
        require __DIR__ . '/../views/admin/order_detail.php';
    }

    public function updateOrderStatus() {
        requireRole('admin');
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
        $status = $_POST['trangThai'] ?? '';
        if (!$id || $id < 1 || !is_string($status) || !isset(Order::STATUSES[$status])) {
            http_response_code(400);
            exit('Thông tin trạng thái đơn hàng không hợp lệ.');
        }
        $repo = new reAdminOrder((new Database())->connect());
        $current = $repo->currentStatus($id);
        if ($current === null) { http_response_code(404); exit('Không tìm thấy đơn hàng.'); }

        if ($current === $status) {
            // Thường gặp khi form đang mở đã cũ vì người khác vừa đổi trạng thái đơn này.
            $_SESSION['adminFlash'] = ['type' => 'error', 'message' => 'Đơn #' . $id . ' đã ở trạng thái "' . Order::statusLabel($status) . '" (có thể người khác vừa cập nhật). Vui lòng kiểm tra lại.'];
        } elseif (!Order::canTransition($current, $status)) {
            $_SESSION['adminFlash'] = ['type' => 'error', 'message' => 'Không thể chuyển đơn #' . $id . ' từ "' . Order::statusLabel($current) . '" sang "' . Order::statusLabel($status) . '".'];
        } elseif ($repo->changeStatus($id, $current, $status)) {
            $_SESSION['adminFlash'] = ['type' => 'success', 'message' => 'Đã chuyển đơn #' . $id . ' sang "' . Order::statusLabel($status) . '".'];
        } else {
            // Điều kiện trạng thái cũ nằm trong UPDATE nên hai admin thao tác cùng lúc không ghi đè nhau.
            $_SESSION['adminFlash'] = ['type' => 'error', 'message' => 'Đơn #' . $id . ' vừa được người khác cập nhật. Vui lòng kiểm tra lại.'];
        }

        if (($_POST['returnTo'] ?? '') === 'detail') {
            header('Location: ' . url('Admin', 'orderDetail', ['id' => $id]), true, 303);
        } else {
            $page = filter_var($_POST['f_page'] ?? 1, FILTER_VALIDATE_INT);
            header('Location: ' . $this->orderListUrl($this->readOrderFilters($_POST, 'f_'), max(1, $page ?: 1)), true, 303);
        }
        exit;
    }

    // Xuất CSV theo đúng bộ lọc đang chọn.
    public function exportOrders() {
        requireRole('admin');
        $stmt = (new reAdminOrder((new Database())->connect()))->exportCursor($this->readOrderFilters($_GET));

        // Chặn CSV injection: ô bắt đầu bằng = + - @ sẽ bị Excel hiểu là công thức.
        $safe = static function ($v) {
            $v = (string)$v;
            return $v !== '' && strpos("=+-@\t\r", $v[0]) !== false ? "'" . $v : $v;
        };
        // Excel tự bỏ số 0 đầu của SĐT; dạng ="0900..." buộc Excel giữ nguyên chuỗi (chỉ áp dụng cho chuỗi toàn chữ số).
        $phone = static function ($v) use ($safe) {
            $v = (string)$v;
            return preg_match('/^[0-9]+$/', $v) ? '="' . $v . '"' : $safe($v);
        };
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="don_hang_' . date('Ymd_His') . '.csv"');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, ['Mã đơn', 'Khách hàng', 'Số điện thoại', 'Địa chỉ', 'Tổng tiền', 'Thanh toán', 'Trạng thái', 'Ngày đặt'], ';');
        while ($o = $stmt->fetch()) {
            fputcsv($out, [
                '#' . $o['maDonHang'], $safe($o['tenKhach']), $phone($o['soDienThoai']), $safe($o['diaChi'] ?? ''),
                (int)$o['tongTien'], Order::paymentLabel($o['phuongThucThanhToan']),
                Order::statusLabel($o['trangThai']), date('d/m/Y H:i', strtotime($o['ngayDat'])),
            ], ';');
        }
        fclose($out);
        exit;
    }
}
