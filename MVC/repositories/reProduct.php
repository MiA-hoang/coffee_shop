<?php
require_once __DIR__ . '/interface.php';
require_once __DIR__ . '/../models/Product.php';
class reProduct implements RepositoryInterface {
    const LOW_STOCK = 10;   // <= ngưỡng này (và > 0) được coi là "sắp hết"
    const PER_PAGE = 6;     // số sản phẩm mỗi trang
    // Các kiểu sắp xếp cho phép (whitelist -> chống SQL injection qua tham số sort).
    const SORTS = [
        'default'  => ['label' => 'Mặc định (theo danh mục)', 'sql' => 'c.maDanhMuc, p.tenSanPham'],
        'moi'      => ['label' => 'Mới nhất',                  'sql' => 'p.maSanPham DESC'],
        'gia_tang' => ['label' => 'Giá tăng dần',              'sql' => 'p.gia ASC, p.tenSanPham'],
        'gia_giam' => ['label' => 'Giá giảm dần',              'sql' => 'p.gia DESC, p.tenSanPham'],
        'ten_az'   => ['label' => 'Tên A → Z',                 'sql' => 'p.tenSanPham ASC'],
        'ten_za'   => ['label' => 'Tên Z → A',                 'sql' => 'p.tenSanPham DESC'],
        'ton_tang' => ['label' => 'Tồn kho thấp → cao',        'sql' => 'p.soLuongTon ASC, p.tenSanPham'],
        'ton_giam' => ['label' => 'Tồn kho cao → thấp',        'sql' => 'p.soLuongTon DESC, p.tenSanPham'],
    ];
    private $conn;
    public function __construct($db) { $this->conn = $db; }

    private function buildWhere($filters, &$params) {
        $conditions = [];
        $q = $filters['q'] ?? '';
        if ($q !== '') {
            // Search the name only; escape \, % and _ so they match literally.
            $conditions[] = 'p.tenSanPham LIKE :q';
            $params['q'] = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q) . '%';
        }
        if (($filters['categoryId'] ?? null) !== null) {
            $conditions[] = 'p.maDanhMuc = :maDanhMuc';
            $params['maDanhMuc'] = (int)$filters['categoryId'];
        }
        if (($filters['giaMin'] ?? null) !== null) {
            $conditions[] = 'p.gia >= :giaMin';
            $params['giaMin'] = (int)$filters['giaMin'];
        }
        if (($filters['giaMax'] ?? null) !== null) {
            $conditions[] = 'p.gia <= :giaMax';
            $params['giaMax'] = (int)$filters['giaMax'];
        }
        switch ($filters['tonKho'] ?? '') {
            case 'con':     $conditions[] = 'p.soLuongTon > 0'; break;
            case 'het':     $conditions[] = 'p.soLuongTon = 0'; break;
            case 'sap_het': $conditions[] = 'p.soLuongTon BETWEEN 1 AND ' . (int)self::LOW_STOCK; break;
        }
        return $conditions ? ' WHERE ' . implode(' AND ', $conditions) : '';
    }

    // Tìm kiếm + lọc + sắp xếp + phân trang. Trả về ['items','total','page','perPage','totalPages'].
    public function search($filters = [], $sort = 'default', $page = 1, $perPage = self::PER_PAGE) {
        $perPage = max(1, (int)$perPage);
        $orderBy = (self::SORTS[$sort] ?? self::SORTS['default'])['sql'];
        $from = ' FROM tblSanPham p INNER JOIN tblDanhMuc c ON c.maDanhMuc = p.maDanhMuc';
        $params = [];
        $where = $this->buildWhere($filters, $params);

        $countStmt = $this->conn->prepare('SELECT COUNT(*)' . $from . $where);
        $countStmt->execute($params);
        $total = (int)$countStmt->fetchColumn();
        $totalPages = max(1, (int)ceil($total / $perPage));
        $page = min(max(1, (int)$page), $totalPages);   // trang quá lớn -> về trang cuối

        $sql = 'SELECT p.maSanPham, p.tenSanPham, p.gia, p.moTa, p.hinhAnh, p.maDanhMuc, p.soLuongTon, c.tenDanhMuc'
             . $from . $where . ' ORDER BY ' . $orderBy . ', p.maSanPham LIMIT :limit OFFSET :offset';
        $stmt = $this->conn->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue(':' . $key, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', ($page - 1) * $perPage, PDO::PARAM_INT);
        $stmt->execute();
        return ['items' => $stmt->fetchAll(), 'total' => $total, 'page' => $page, 'perPage' => $perPage, 'totalPages' => $totalPages];
    }

    public function getFeatured($limit = 4) {
        $sql = 'SELECT p.maSanPham, p.tenSanPham, p.gia, p.moTa, p.hinhAnh, p.maDanhMuc, c.tenDanhMuc
                FROM tblSanPham p INNER JOIN tblDanhMuc c ON c.maDanhMuc = p.maDanhMuc
                ORDER BY (p.hinhAnh IS NULL), p.maSanPham DESC LIMIT ' . (int)$limit;
        return $this->conn->query($sql)->fetchAll();
    }
    // One product as an array, including its category name (used by the detail page).
    public function getDetail($id) {
        $stmt = $this->conn->prepare('SELECT p.*, c.tenDanhMuc FROM tblSanPham p
                                      INNER JOIN tblDanhMuc c ON c.maDanhMuc = p.maDanhMuc
                                      WHERE p.maSanPham = :id');
        $stmt->execute(['id' => $id]);
        return $stmt->fetch() ?: null;
    }
    public function create($object) {
        $stmt = $this->conn->prepare('INSERT INTO tblSanPham (tenSanPham, gia, moTa, hinhAnh, maDanhMuc, soLuongTon)
                                      VALUES (:ten, :gia, :moTa, :hinhAnh, :maDanhMuc, :ton)');
        return $stmt->execute([
            'ten' => $object->getTenSanPham(),
            'gia' => $object->getGia(),
            'moTa' => $object->getMoTa(),
            'hinhAnh' => $object->getHinhAnh(),
            'maDanhMuc' => $object->getMaDanhMuc(),
            'ton' => $object->getSoLuongTon()
        ]);
    }
    public function getById($id) {
        $stmt = $this->conn->prepare('SELECT * FROM tblSanPham WHERE maSanPham = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        if (!$row) return null;
        return new Product($row['maSanPham'], $row['tenSanPham'], $row['gia'], $row['moTa'], $row['hinhAnh'], $row['maDanhMuc'], $row['soLuongTon'] ?? 0);
    }
    // Statistics per category (LEFT JOIN keeps empty categories).
    public function summary() {
        $sql = 'SELECT c.tenDanhMuc,
                       COUNT(p.maSanPham) AS soSanPham,
                       COALESCE(ROUND(AVG(p.gia)), 0) AS giaTrungBinh,
                       COALESCE(MAX(p.gia), 0) AS giaCaoNhat
                FROM tblDanhMuc c
                LEFT JOIN tblSanPham p ON p.maDanhMuc = c.maDanhMuc
                GROUP BY c.maDanhMuc, c.tenDanhMuc
                ORDER BY c.maDanhMuc';
        return $this->conn->query($sql)->fetchAll();
    }
    public function update($object) {
        $stmt = $this->conn->prepare('UPDATE tblSanPham SET tenSanPham=:ten, gia=:gia, moTa=:moTa, hinhAnh=:hinhAnh, maDanhMuc=:maDanhMuc, soLuongTon=:ton WHERE maSanPham=:id');
        return $stmt->execute(['ten'=>$object->getTenSanPham(),'gia'=>$object->getGia(),'moTa'=>$object->getMoTa(),'hinhAnh'=>$object->getHinhAnh(),'maDanhMuc'=>$object->getMaDanhMuc(),'ton'=>$object->getSoLuongTon(),'id'=>$object->getMaSanPham()]);
    }
    public function delete($id) {
        $stmt = $this->conn->prepare('DELETE FROM tblSanPham WHERE maSanPham=:id');
        return $stmt->execute(['id'=>$id]);
    }
    // ----- Tồn kho -----
    public function setStock($id, $qty) {
        $stmt = $this->conn->prepare('UPDATE tblSanPham SET soLuongTon = :qty WHERE maSanPham = :id');
        $stmt->execute(['qty' => (int)$qty, 'id' => (int)$id]);
        return $stmt->rowCount() > 0 || $this->exists($id);
    }
    // Số sản phẩm theo tình trạng kho (cho thẻ thống kê trang tồn kho).
    public function stockSummary() {
        $sql = 'SELECT COUNT(*) AS tong,
                       COALESCE(SUM(soLuongTon = 0), 0) AS hetHang,
                       COALESCE(SUM(soLuongTon BETWEEN 1 AND ' . (int)self::LOW_STOCK . '), 0) AS sapHet,
                       COALESCE(SUM(soLuongTon), 0) AS tongTon
                FROM tblSanPham';
        return $this->conn->query($sql)->fetch();
    }
    public function exists($id) {
        $stmt = $this->conn->prepare('SELECT 1 FROM tblSanPham WHERE maSanPham = :id');
        $stmt->execute(['id' => (int)$id]);
        return (bool)$stmt->fetchColumn();
    }
    // Số sản phẩm khác đang dùng cùng một file ảnh (để biết có được xóa file không).
    public function countByImage($file, $exceptId = 0) {
        $stmt = $this->conn->prepare('SELECT COUNT(*) FROM tblSanPham WHERE hinhAnh = :f AND maSanPham <> :id');
        $stmt->execute(['f' => $file, 'id' => (int)$exceptId]);
        return (int)$stmt->fetchColumn();
    }
}
