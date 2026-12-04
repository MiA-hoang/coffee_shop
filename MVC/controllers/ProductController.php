<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../repositories/reProduct.php';
require_once __DIR__ . '/../repositories/reCategory.php';
class ProductController {
    private $repository;
    private $categoryRepository;
    private $db;
    public function __construct() {
        $db = (new Database())->connect();
        $this->db = $db;
        $this->repository = new reProduct($db);
        $this->categoryRepository = new reCategory($db);
    }
    // Đọc & kiểm tra các tham số lọc dùng chung cho trang thực đơn và trang tồn kho.
    private function readListParams($allowStockFilter) {
        foreach (['q', 'maDanhMuc', 'giaMin', 'giaMax', 'sort', 'tonKho', 'page'] as $key) {
            // Wrong parameter type (e.g. an array) -> HTTP 400
            if (isset($_GET[$key]) && !is_string($_GET[$key])) { http_response_code(400); exit('Invalid parameters.'); }
        }
        $q = trim($_GET['q'] ?? '');
        $rawCategoryId = trim($_GET['maDanhMuc'] ?? '');
        $categoryId = null;
        if ($rawCategoryId !== '') {
            // Not a positive number, or no such category -> HTTP 400
            if (!ctype_digit($rawCategoryId) || (int)$rawCategoryId <= 0 || !$this->categoryRepository->exists((int)$rawCategoryId)) {
                http_response_code(400); exit('Invalid category.');
            }
            $categoryId = (int)$rawCategoryId;
        }
        // Giá: bỏ qua giá trị không hợp lệ; nếu nhập ngược (min > max) thì đổi chỗ.
        $giaMin = $this->readPrice('giaMin');
        $giaMax = $this->readPrice('giaMax');
        if ($giaMin !== null && $giaMax !== null && $giaMin > $giaMax) { $t = $giaMin; $giaMin = $giaMax; $giaMax = $t; }
        $sort = trim($_GET['sort'] ?? '');
        if (!isset(reProduct::SORTS[$sort])) $sort = 'default';
        $tonKho = trim($_GET['tonKho'] ?? '');
        $allowed = $allowStockFilter ? ['con', 'het', 'sap_het'] : ['con'];
        if (!in_array($tonKho, $allowed, true)) $tonKho = '';
        $page = ctype_digit(trim($_GET['page'] ?? '')) ? max(1, (int)$_GET['page']) : 1;
        return [
            'filters' => ['q' => $q, 'categoryId' => $categoryId, 'giaMin' => $giaMin, 'giaMax' => $giaMax, 'tonKho' => $tonKho],
            'sort' => $sort, 'page' => $page,
        ];
    }
    private function readPrice($key) {
        $v = trim($_GET[$key] ?? '');
        return ($v !== '' && ctype_digit($v) && strlen($v) <= 9) ? (int)$v : null;
    }
    // Tham số hiện tại (bỏ giá trị rỗng/mặc định) để dựng link phân trang giữ nguyên bộ lọc.
    private function listQuery($filters, $sort) {
        $params = [
            'q' => $filters['q'], 'maDanhMuc' => $filters['categoryId'], 'giaMin' => $filters['giaMin'],
            'giaMax' => $filters['giaMax'], 'tonKho' => $filters['tonKho'], 'sort' => $sort === 'default' ? '' : $sort,
        ];
        return array_filter($params, static function ($v) { return $v !== null && $v !== ''; });
    }
    public function index() {
        $categories = $this->categoryRepository->getAll();
        $p = $this->readListParams(false);
        $filters = $p['filters']; $sort = $p['sort'];
        $result = $this->repository->search($filters, $sort, $p['page'], reProduct::PER_PAGE);
        $items = $result['items'];
        $total = $result['total']; $page = $result['page']; $totalPages = $result['totalPages'];
        $q = $filters['q']; $categoryId = $filters['categoryId'];
        $queryParams = $this->listQuery($filters, $sort);
        $hasFilter = (bool)array_diff_key($queryParams, ['sort' => 1]);
        $pageTitle = 'Thực đơn';
        require __DIR__ . '/../views/products/index.php';
    }
    // Trang quản lý tồn kho (admin): danh sách có lọc/sắp xếp/phân trang và cập nhật nhanh số lượng.
    public function inventory() {
        requireRole('admin');
        $categories = $this->categoryRepository->getAll();
        $p = $this->readListParams(true);
        $filters = $p['filters'];
        // Trang tồn kho mặc định xếp theo tồn kho thấp -> cao để thấy món sắp hết trước.
        $sort = ($p['sort'] !== 'default') ? $p['sort'] : 'ton_tang';
        $result = $this->repository->search($filters, $sort, $p['page'], 10);
        $items = $result['items'];
        $total = $result['total']; $page = $result['page']; $totalPages = $result['totalPages'];
        $q = $filters['q']; $categoryId = $filters['categoryId'];
        $queryParams = $this->listQuery($filters, $sort);
        $queryParams['sort'] = $sort; // luôn giữ sort để link phân trang không về mặc định
        $stockSummary = $this->repository->stockSummary();
        $pageTitle = 'Quản lý tồn kho';
        require __DIR__ . '/../views/products/inventory.php';
    }
    public function updateStock() {
        requireRole('admin');
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
        $qty = $_POST['soLuongTon'] ?? '';
        $back = [];
        foreach (['q', 'maDanhMuc', 'giaMin', 'giaMax', 'tonKho', 'sort', 'page'] as $k) {
            if (isset($_POST[$k]) && is_string($_POST[$k]) && $_POST[$k] !== '') $back[$k] = $_POST[$k];
        }
        if (!$id || $id < 1 || !is_string($qty) || !ctype_digit(trim($qty)) || (int)trim($qty) > 100000) {
            $_SESSION['adminFlash'] = ['type' => 'error', 'message' => 'Số lượng tồn kho phải là số nguyên từ 0 đến 100.000.'];
        } elseif (!$this->repository->exists($id)) {
            $_SESSION['adminFlash'] = ['type' => 'error', 'message' => 'Không tìm thấy sản phẩm.'];
        } else {
            $this->repository->setStock($id, (int)trim($qty));
            $_SESSION['adminFlash'] = ['type' => 'success', 'message' => 'Đã cập nhật tồn kho.'];
        }
        header('Location: ' . url('Product', 'inventory', $back), true, 303); exit;
    }
    public function detail() {
        $rawId = $_GET['id'] ?? '';
        if (!is_string($rawId) || !ctype_digit($rawId) || (int)$rawId <= 0) { http_response_code(400); exit('Invalid product id.'); }
        $item = $this->repository->getDetail((int)$rawId);
        if (!$item) { http_response_code(404); exit('Product not found.'); }
        $summaryStmt = $this->db->prepare('SELECT COUNT(*) AS soDanhGia, COALESCE(AVG(soSao), 0) AS diemTrungBinh FROM tblDanhGiaSanPham WHERE maSanPham = :id');
        $summaryStmt->execute(['id' => (int)$rawId]);
        $reviewSummary = $summaryStmt->fetch();
        $replyColumns = $this->reviewReplyColumnsExist();
        $replySelect = $replyColumns ? 'r.phanHoiAdmin, r.ngayPhanHoi' : 'NULL AS phanHoiAdmin, NULL AS ngayPhanHoi';
        $reviewsStmt = $this->db->prepare("SELECT COALESCE(u.hoTen, r.tenNguoiDanhGia, 'Khách hàng') AS tenHienThi, r.soSao, r.binhLuan, r.ngayTao, $replySelect FROM tblDanhGiaSanPham r LEFT JOIN tblNguoiDung u ON u.maNguoiDung = r.maNguoiDung WHERE r.maSanPham = :id ORDER BY r.ngayTao DESC");
        $reviewsStmt->execute(['id' => (int)$rawId]);
        $reviews = $reviewsStmt->fetchAll();
        $loggedInUser = currentUser();
        $hasReviewed = false;
        $hasOrdered = false;
        if ($loggedInUser && ($loggedInUser['vaiTro'] ?? '') === 'customer') {
            $stmt=$this->db->prepare('SELECT 1 FROM tblDanhGiaSanPham WHERE maSanPham=:pid AND maNguoiDung=:uid LIMIT 1');
            $stmt->execute(['pid'=>(int)$rawId,'uid'=>(int)$loggedInUser['maNguoiDung']]);
            $hasReviewed=(bool)$stmt->fetchColumn();
            $stmt=$this->db->prepare("SELECT 1 FROM tblDonHang o JOIN tblChiTietDonHang d ON d.maDonHang=o.maDonHang WHERE o.maNguoiDung=:uid AND o.trangThai <> 'da_huy' AND d.maSanPham=:pid LIMIT 1");
            $stmt->execute(['uid'=>(int)$loggedInUser['maNguoiDung'],'pid'=>(int)$rawId]);
            $hasOrdered=(bool)$stmt->fetchColumn();
        }
        $reviewSuccess=$_SESSION['reviewSuccess'] ?? null;
        unset($_SESSION['reviewSuccess']);
        $reviewErrors=$_SESSION['reviewErrors'] ?? []; unset($_SESSION['reviewErrors']);
        $pageTitle = $item['tenSanPham'];
        require __DIR__ . '/../views/products/detail.php';
    }
    public function create() {
        requireRole('admin');
        $categories = $this->categoryRepository->getAll();
        $values = ['soLuongTon' => 50]; $errors = []; $isEditing = false;
        $pageTitle = 'Thêm sản phẩm';
        require __DIR__ . '/../views/products/add.php';
    }
    public function store() {
        requireRole('admin');
        $categories = $this->categoryRepository->getAll();
        $values = $_POST; $errors = []; $isEditing = false;
        $name = isset($values['tenSanPham']) && is_string($values['tenSanPham']) ? trim($values['tenSanPham']) : '';
        $price = isset($values['gia']) && is_string($values['gia']) ? trim($values['gia']) : '';
        $desc = isset($values['moTa']) && is_string($values['moTa']) ? trim($values['moTa']) : '';
        $categoryId = $values['maDanhMuc'] ?? '';
        $stock = isset($values['soLuongTon']) && is_string($values['soLuongTon']) ? trim($values['soLuongTon']) : '';
        if (!ctype_digit($stock) || (int)$stock > 100000) $errors[] = 'Số lượng tồn kho phải là số nguyên từ 0 đến 100.000.';
        if ($name === '' || mb_strlen($name, 'UTF-8') > 150) $errors[] = 'Name is required and must be at most 150 characters.';
        if (!ctype_digit($price) || (int)$price < 1 || (int)$price > 10000000) $errors[] = 'Price must be a whole number between 1 and 10,000,000.';
        if (mb_strlen($desc, 'UTF-8') > 500) $errors[] = 'Description must be at most 500 characters.';
        $validCategory = (is_string($categoryId) || is_int($categoryId)) && ctype_digit((string)$categoryId)
            && (int)$categoryId > 0 && $this->categoryRepository->exists((int)$categoryId);
        if (!$validCategory) $errors[] = 'Please choose a valid category.';
        $values['tenSanPham'] = $name;
        $values['moTa'] = $desc;
        $image = null;
        if (!$errors) $image = $this->uploadProductImage(null, $errors);
        if (!$errors) {
            $product = new Product(null, $name, (int)$price, $desc === '' ? null : $desc, $image, (int)$categoryId, (int)$stock);
            if ($this->repository->create($product)) {
                $_SESSION['adminFlash'] = ['type'=>'success','message'=>'Đã thêm sản phẩm mới.'];
                header('Location: ' . url('Product'), true, 303);
                exit;
            }
            $errors[] = 'Could not save the product. Please try again.';
        }
        $pageTitle = 'Thêm sản phẩm';
        require __DIR__ . '/../views/products/add.php';
    }
    public function update() {
        requireRole('admin');
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
        $current = ($id && $id > 0) ? $this->repository->getById($id) : null;
        if (!$current) { http_response_code(404); exit('Không tìm thấy sản phẩm.'); }
        $categories = $this->categoryRepository->getAll(); $values = $_POST; $errors = [];
        $name = isset($values['tenSanPham']) && is_string($values['tenSanPham']) ? trim($values['tenSanPham']) : '';
        $price = isset($values['gia']) && is_string($values['gia']) ? trim($values['gia']) : '';
        $desc = isset($values['moTa']) && is_string($values['moTa']) ? trim($values['moTa']) : '';
        $categoryId = $values['maDanhMuc'] ?? '';
        $stock = isset($values['soLuongTon']) && is_string($values['soLuongTon']) ? trim($values['soLuongTon']) : '';
        if (!ctype_digit($stock) || (int)$stock > 100000) $errors[] = 'Số lượng tồn kho phải là số nguyên từ 0 đến 100.000.';
        if ($name === '' || mb_strlen($name, 'UTF-8') > 150) $errors[] = 'Tên sản phẩm bắt buộc, tối đa 150 ký tự.';
        if (!ctype_digit($price) || (int)$price < 1 || (int)$price > 10000000) $errors[] = 'Giá phải từ 1 đến 10.000.000 đồng.';
        if (mb_strlen($desc, 'UTF-8') > 500) $errors[] = 'Mô tả tối đa 500 ký tự.';
        if (!((is_string($categoryId) || is_int($categoryId)) && ctype_digit((string)$categoryId) && (int)$categoryId > 0 && $this->categoryRepository->exists((int)$categoryId))) $errors[] = 'Vui lòng chọn danh mục hợp lệ.';
        $image = $current->hinhAnh;
        if (!$errors) $image = $this->uploadProductImage($current->hinhAnh, $errors);
        // Tick "Xóa ảnh hiện tại" mà không chọn ảnh mới -> bỏ ảnh.
        if (!$errors && !empty($_POST['xoaAnh']) && $image === $current->hinhAnh) $image = null;
        $values = array_merge($values, ['tenSanPham'=>$name,'gia'=>$price,'moTa'=>$desc,'maDanhMuc'=>$categoryId,'hinhAnh'=>$image,'soLuongTon'=>$stock]);
        $isEditing = true; $productId = (int)$id;
        if (!$errors) {
            $product = new Product((int)$id,$name,(int)$price,$desc === '' ? null : $desc,$image,(int)$categoryId,(int)$stock);
            if ($this->repository->update($product)) { if ($image !== $current->hinhAnh) $this->removeImageIfUnused($current->hinhAnh, (int)$id); $_SESSION['adminFlash']=['type'=>'success','message'=>'Đã cập nhật sản phẩm.']; header('Location: '.url('Product'),true,303); exit; }
            $errors[] = 'Không thể lưu sản phẩm.';
        }
        $pageTitle = 'Sửa sản phẩm';
        require __DIR__ . '/../views/products/add.php';
    }
    public function delete() {
        requireRole('admin');
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
        if (!$id || $id < 1) { http_response_code(400); exit('Mã sản phẩm không hợp lệ.'); }
        $reviewCheck=$this->db->prepare('SELECT COUNT(*) FROM tblDanhGiaSanPham WHERE maSanPham=:id');
        $reviewCheck->execute(['id'=>$id]);
        if ((int)$reviewCheck->fetchColumn()>0) {
            $_SESSION['adminFlash']=['type'=>'error','message'=>'Sản phẩm đã có đánh giá nên không thể xóa.'];
        } else {
            try {
                $old = $this->repository->getById($id);
                $this->repository->delete($id);
                if ($old) $this->removeImageIfUnused($old->hinhAnh, $id);
                $_SESSION['adminFlash']=['type'=>'success','message'=>'Đã xóa sản phẩm.'];
            }
            catch (PDOException $e) { $_SESSION['adminFlash']=['type'=>'error','message'=>'Sản phẩm đã xuất hiện trong đơn hàng nên không thể xóa.']; }
        }
        header('Location: '.url('Product'),true,303); exit;
    }
    // Xóa file ảnh khỏi ổ đĩa khi không còn sản phẩm nào dùng nó (tránh rác khi thay/xóa ảnh).
    private function removeImageIfUnused($file, $exceptId) {
        $file = basename((string)$file);
        if ($file === '' || $file === '.gitkeep') return;
        if ($this->repository->countByImage($file, $exceptId) > 0) return;
        $path = __DIR__ . '/../assets/images/products/' . $file;
        if (is_file($path)) @unlink($path);
    }
    private function uploadProductImage($existing, &$errors) {
        if (!isset($_FILES['hinhAnh']) || $_FILES['hinhAnh']['error'] === UPLOAD_ERR_NO_FILE) return $existing;
        $file = $_FILES['hinhAnh'];
        if ($file['error'] !== UPLOAD_ERR_OK || $file['size'] > 5 * 1024 * 1024 || !is_uploaded_file($file['tmp_name'])) { $errors[]='Ảnh phải nhỏ hơn 5 MB.'; return $existing; }
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        $extensions = ['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'];
        if (!isset($extensions[$mime]) || !getimagesize($file['tmp_name'])) { $errors[]='Ảnh chỉ nhận JPG, PNG hoặc WebP.'; return $existing; }
        $name = bin2hex(random_bytes(12)).'.'.$extensions[$mime];
        if (!move_uploaded_file($file['tmp_name'],__DIR__.'/../assets/images/products/'.$name)) { $errors[]='Không lưu được ảnh sản phẩm.'; return $existing; }
        return $name;
    }
    public function edit() {
        requireRole('admin');
        $id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
        $product = ($id && $id > 0) ? $this->repository->getById($id) : null;
        if (!$product) { http_response_code(404); exit('Không tìm thấy sản phẩm.'); }
        $categories = $this->categoryRepository->getAll();
        $values = ['tenSanPham'=>$product->tenSanPham,'gia'=>$product->gia,'moTa'=>$product->moTa,'maDanhMuc'=>$product->maDanhMuc,'hinhAnh'=>$product->hinhAnh,'soLuongTon'=>$product->soLuongTon];
        $errors = []; $isEditing = true; $productId = (int)$id;
        $pageTitle = 'Sửa sản phẩm';
        require __DIR__ . '/../views/products/add.php';
    }
    public function report() {
        requireRole('admin');
        $summary = $this->repository->summary();
        $pageTitle = 'Report';
        require __DIR__ . '/../views/products/report.php';
    }
    public function review() {
        requireRole('customer');
        $productId=filter_var($_POST['maSanPham'] ?? null,FILTER_VALIDATE_INT);
        $stars=filter_var($_POST['soSao'] ?? null,FILTER_VALIDATE_INT);
        $comment=$_POST['binhLuan'] ?? '';
        $errors=[];
        if (!$productId || $productId<1 || !$this->repository->getDetail($productId)) $errors[]='Không tìm thấy sản phẩm.';
        if (!$stars || $stars<1 || $stars>5) $errors[]='Vui lòng chọn số sao từ 1 đến 5.';
        if (!is_string($comment)) $comment='';
        $comment=trim($comment);
        $stmt=$this->db->prepare("SELECT 1 FROM tblDonHang o JOIN tblChiTietDonHang d ON d.maDonHang=o.maDonHang WHERE o.maNguoiDung=:uid AND o.trangThai <> 'da_huy' AND d.maSanPham=:pid LIMIT 1");
        $stmt->execute(['uid'=>(int)currentUser()['maNguoiDung'],'pid'=>(int)$productId]);
        if (!$stmt->fetchColumn()) $errors[]='Bạn chỉ có thể đánh giá sản phẩm sau khi đặt hàng thành công.';
        if ($comment==='' || mb_strlen($comment,'UTF-8')>2000) $errors[]='Nội dung đánh giá bắt buộc và tối đa 2.000 ký tự.';
        $stmt=$this->db->prepare('SELECT maDanhGia FROM tblDanhGiaSanPham WHERE maSanPham=:pid AND maNguoiDung=:uid LIMIT 1');
        $stmt->execute(['pid'=>(int)$productId,'uid'=>(int)currentUser()['maNguoiDung']]);
        if ($stmt->fetchColumn()) $errors[]='Bạn đã gửi đánh giá cho sản phẩm này.';
        if ($errors) {
            $_SESSION['reviewErrors']=$errors;
        } else {
            try {
                $stmt=$this->db->prepare("INSERT INTO tblDanhGiaSanPham (maSanPham,maNguoiDung,tenNguoiDanhGia,soSao,binhLuan,trangThaiDuyet) VALUES (:pid,:uid,:name,:stars,:comment,'da_duyet')");
                $stmt->execute(['pid'=>(int)$productId,'uid'=>(int)currentUser()['maNguoiDung'],'name'=>currentUser()['hoTen'],'stars'=>(int)$stars,'comment'=>$comment]);
                $_SESSION['reviewSuccess']='Cảm ơn bạn! Đánh giá đã được đăng công khai.';
            } catch (PDOException $e) { $_SESSION['reviewErrors']=['Bạn đã gửi đánh giá cho sản phẩm này.']; }
        }
        header('Location: '.url('Product','detail',['id'=>(int)$productId]).'#reviews',true,303); exit;
    }
    public function adminReviews() {
        requireRole('admin');
        try {
            $this->ensureReviewReplyColumns();
            $replyColumns = true;
        } catch (PDOException $e) {
            error_log('Nau Coffee: cannot prepare review reply columns - ' . $e->getMessage());
            $replyColumns = false;
        }
        $canReply = $replyColumns;
        $replySelect = $replyColumns ? 'r.phanHoiAdmin,r.ngayPhanHoi' : 'NULL AS phanHoiAdmin,NULL AS ngayPhanHoi';
        $reviews=$this->db->query("SELECT r.maDanhGia,r.soSao,r.binhLuan,r.ngayTao,$replySelect,p.tenSanPham,COALESCE(u.hoTen,r.tenNguoiDanhGia,'Khách hàng') AS tenHienThi FROM tblDanhGiaSanPham r JOIN tblSanPham p ON p.maSanPham=r.maSanPham LEFT JOIN tblNguoiDung u ON u.maNguoiDung=r.maNguoiDung ORDER BY r.ngayTao DESC,r.maDanhGia DESC")->fetchAll();
        $pageTitle='Đánh giá khách hàng';
        require __DIR__.'/../views/products/admin_reviews.php';
    }
    public function respondReview() {
        requireRole('admin');
        if (!$this->reviewReplyColumnsExist()) {
            $_SESSION['adminFlash']=['type'=>'error','message'=>'Cần chạy cập nhật database.sql để bật chức năng phản hồi đánh giá.'];
            header('Location: '.url('Product','adminReviews'),true,303); exit;
        }
        $id=filter_var($_POST['maDanhGia'] ?? null,FILTER_VALIDATE_INT);
        $reply=$_POST['phanHoiAdmin'] ?? '';
        if (!$id || !is_string($reply) || mb_strlen(trim($reply),'UTF-8')>2000) { http_response_code(400); exit('Nội dung phản hồi không hợp lệ.'); }
        $reply=trim($reply);
        $stmt=$this->db->prepare('UPDATE tblDanhGiaSanPham SET phanHoiAdmin=:reply,ngayPhanHoi=:repliedAt WHERE maDanhGia=:id');
        $stmt->execute(['reply'=>$reply===''?null:$reply,'repliedAt'=>$reply===''?null:date('Y-m-d H:i:s'),'id'=>$id]);
        $_SESSION['adminFlash']=['type'=>'success','message'=>$reply===''?'Đã xóa phản hồi của quán.':'Đã lưu phản hồi cho đánh giá.'];
        header('Location: '.url('Product','adminReviews'),true,303); exit;
    }
    public function deleteReview() {
        requireRole('admin');
        $id=filter_var($_POST['maDanhGia'] ?? null,FILTER_VALIDATE_INT);
        if (!$id || $id<1) { http_response_code(400); exit('Mã đánh giá không hợp lệ.'); }
        $stmt=$this->db->prepare('DELETE FROM tblDanhGiaSanPham WHERE maDanhGia=:id');
        $stmt->execute(['id'=>$id]);
        $_SESSION['adminFlash']=['type'=>'success','message'=>'Đã xóa đánh giá.'];
        header('Location: '.url('Product','adminReviews'),true,303); exit;
    }
    private function reviewReplyColumnsExist() {
        $stmt=$this->db->query("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='tblDanhGiaSanPham' AND COLUMN_NAME IN ('phanHoiAdmin','ngayPhanHoi')");
        return (int)$stmt->fetchColumn() === 2;
    }
    private function ensureReviewReplyColumns() {
        $columns = [
            'phanHoiAdmin' => 'ALTER TABLE tblDanhGiaSanPham ADD COLUMN phanHoiAdmin VARCHAR(2000) NULL',
            'ngayPhanHoi' => 'ALTER TABLE tblDanhGiaSanPham ADD COLUMN ngayPhanHoi DATETIME NULL',
        ];
        foreach ($columns as $name => $sql) {
            $check = $this->db->prepare("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='tblDanhGiaSanPham' AND COLUMN_NAME=:name");
            $check->execute(['name' => $name]);
            if (!(int)$check->fetchColumn()) $this->db->exec($sql);
        }
    }
}
