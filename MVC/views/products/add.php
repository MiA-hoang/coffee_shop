<?php require __DIR__ . '/../layout/header.php'; ?>
<h1><?= !empty($isAdmin) ? 'Thêm sản phẩm mới' : 'Thêm món mới' ?></h1>
<?php if ($errors): ?>
  <div class="errors" role="alert">
    <?php foreach ($errors as $error): ?><p><?= h($error) ?></p><?php endforeach; ?>
  </div>
<?php endif; ?>
<form method="post" enctype="multipart/form-data" action="<?= h(url('Product', $isEditing ? 'update' : 'store')) ?>">
  <?= csrfField() ?>
  <?php if ($isEditing): ?><input type="hidden" name="id" value="<?= (int)$productId ?>"><?php endif; ?>
  <div class="field"><label for="tenSanPham">Tên sản phẩm</label>
    <input id="tenSanPham" name="tenSanPham" maxlength="150" value="<?= h($values['tenSanPham'] ?? '') ?>" required></div>
  <div class="field"><label for="gia">Giá (đ)</label>
    <input id="gia" name="gia" type="number" min="1" max="10000000" step="1" value="<?= h($values['gia'] ?? '') ?>" required></div>
  <div class="field"><label for="maDanhMuc">Danh mục</label>
    <select id="maDanhMuc" name="maDanhMuc" required>
      <option value="">Chọn danh mục</option>
      <?php foreach ($categories as $category): ?>
        <option value="<?= (int)$category['maDanhMuc'] ?>" <?= (string)($values['maDanhMuc'] ?? '') === (string)$category['maDanhMuc'] ? 'selected' : '' ?>><?= h($category['tenDanhMuc']) ?></option>
      <?php endforeach; ?>
    </select></div>
  <div class="field"><label for="soLuongTon">Số lượng tồn kho</label>
    <input id="soLuongTon" name="soLuongTon" type="number" min="0" max="100000" step="1" value="<?= h($values['soLuongTon'] ?? 0) ?>" required></div>
  <div class="field"><label for="moTa">Mô tả (không bắt buộc)</label>
    <textarea id="moTa" name="moTa" rows="3" maxlength="500"><?= h($values['moTa'] ?? '') ?></textarea></div>
  <div class="field"><label for="hinhAnh">Ảnh sản phẩm (JPG, PNG, WebP; tối đa 5 MB)</label>
    <?php if (!empty($values['hinhAnh']) && ($currentImage = productImage($values['hinhAnh']))): ?><p><img class="admin-product-preview" src="<?= h($currentImage) ?>" alt="Ảnh hiện tại"></p>
      <p><label><input type="checkbox" name="xoaAnh" value="1"> Xóa ảnh hiện tại (nếu không chọn ảnh mới)</label></p><?php endif; ?>
    <input id="hinhAnh" name="hinhAnh" type="file" accept="image/jpeg,image/png,image/webp"></div>
  <button><?= $isEditing ? 'Lưu thay đổi' : 'Lưu sản phẩm' ?></button>
</form>
<?php require __DIR__ . '/../layout/footer.php'; ?>
