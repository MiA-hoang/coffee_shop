<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../repositories/reCategory.php';
class CategoryController {
    private $repository;
    public function __construct() {
        $this->repository = new reCategory((new Database())->connect());
    }
    public function index() {
        $categories = $this->repository->getAllWithCount();
        $pageTitle = 'Danh mục sản phẩm';
        require __DIR__ . '/../views/categories/index.php';
    }
    public function create() {
        requireRole('admin');
        $name = $_POST['tenDanhMuc'] ?? '';
        if (!is_string($name)) { http_response_code(400); exit('Tên danh mục không hợp lệ.'); }
        $name = trim($name);
        if ($name === '' || mb_strlen($name, 'UTF-8') > 100) $_SESSION['adminFlash']=['type'=>'error','message'=>'Tên danh mục phải có từ 1 đến 100 ký tự.'];
        else { try { $this->repository->create($name); $_SESSION['adminFlash']=['type'=>'success','message'=>'Đã thêm danh mục.']; } catch (PDOException $e) { $_SESSION['adminFlash']=['type'=>'error','message'=>'Tên danh mục đã tồn tại.']; } }
        header('Location: '.url('Category'),true,303); exit;
    }
    public function update() {
        requireRole('admin');
        $id=filter_var($_POST['id'] ?? null,FILTER_VALIDATE_INT);
        $name=$_POST['tenDanhMuc'] ?? '';
        if (!$id || $id<1 || !is_string($name)) { http_response_code(400); exit('Thông tin danh mục không hợp lệ.'); }
        $name=trim($name);
        if ($name==='' || mb_strlen($name,'UTF-8')>100) $_SESSION['adminFlash']=['type'=>'error','message'=>'Tên danh mục phải có từ 1 đến 100 ký tự.'];
        elseif (!$this->repository->exists($id)) $_SESSION['adminFlash']=['type'=>'error','message'=>'Không tìm thấy danh mục.'];
        else { try { $this->repository->update($id,$name); $_SESSION['adminFlash']=['type'=>'success','message'=>'Đã đổi tên danh mục.']; } catch (PDOException $e) { $_SESSION['adminFlash']=['type'=>'error','message'=>'Tên danh mục đã tồn tại.']; } }
        header('Location: '.url('Category'),true,303); exit;
    }
    public function delete() {
        requireRole('admin');
        $id=filter_var($_POST['id'] ?? null,FILTER_VALIDATE_INT);
        if (!$id || $id<1) { http_response_code(400); exit('Mã danh mục không hợp lệ.'); }
        try { $this->repository->delete($id); $_SESSION['adminFlash']=['type'=>'success','message'=>'Đã xóa danh mục.']; }
        catch (PDOException $e) { $_SESSION['adminFlash']=['type'=>'error','message'=>'Danh mục đang có sản phẩm nên không thể xóa.']; }
        header('Location: '.url('Category'),true,303); exit;
    }
}
