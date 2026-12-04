<?php require __DIR__ . '/../layout/header.php'; ?>
<h1>Thực đơn</h1>
<?php if (!empty($_SESSION['adminFlash'])): $flash=$_SESSION['adminFlash']; unset($_SESSION['adminFlash']); ?><p class="<?= $flash['type']==='error' ? 'errors' : 'notice' ?>"><?= h($flash['message']) ?></p><?php endif; ?>
<form method="get" class="filter">
  <input type="hidden" name="controller" value="Product">
  <input type="hidden" name="action" value="index">
  <input type="search" name="q" placeholder="Tìm theo tên món" value="<?= h($q) ?>" aria-label="Tìm theo tên món">
  <select name="maDanhMuc" aria-label="Danh mục">
    <option value="">Tất cả danh mục</option>
    <?php foreach ($categories as $category): ?>
      <option value="<?= (int)$category['maDanhMuc'] ?>" <?= (string)$categoryId === (string)$category['maDanhMuc'] ? 'selected' : '' ?>><?= h($category['tenDanhMuc']) ?></option>
    <?php endforeach; ?>
  </select>
  <input type="number" name="giaMin" min="0" step="1000" placeholder="Giá từ (₫)" value="<?= h($filters['giaMin'] ?? '') ?>" aria-label="Giá thấp nhất" class="filter-price">
  <input type="number" name="giaMax" min="0" step="1000" placeholder="Đến (₫)" value="<?= h($filters['giaMax'] ?? '') ?>" aria-label="Giá cao nhất" class="filter-price">
  <select name="sort" aria-label="Sắp xếp">
    <?php foreach (['default','moi','gia_tang','gia_giam','ten_az','ten_za'] as $key): ?>
      <option value="<?= h($key) ?>" <?= $sort === $key ? 'selected' : '' ?>><?= h(reProduct::SORTS[$key]['label']) ?></option>
    <?php endforeach; ?>
  </select>
  <label class="filter-check"><input type="checkbox" name="tonKho" value="con" <?= ($filters['tonKho'] ?? '') === 'con' ? 'checked' : '' ?>> Chỉ món còn hàng</label>
  <button>Lọc</button>
  <?php if ($hasFilter || $sort !== 'default'): ?><a class="filter-reset" href="<?= h(url('Product')) ?>">Xóa lọc</a><?php endif; ?>
</form>
<?php if ($isAdmin): ?>
  <p class="list-tools"><a class="btn" href="<?= h(url('Product', 'create')) ?>">+ Thêm món</a> <a class="btn btn-ghost" href="<?= h(url('Product', 'inventory')) ?>">Quản lý tồn kho</a></p>
<?php endif; ?>
<?php if (!$items): ?>
  <p class="empty">Không có món phù hợp. Hãy thử từ khóa khác<?= $isAdmin ? ' hoặc <a href="' . h(url('Product', 'create')) . '">thêm món mới</a>' : '' ?>.</p>
<?php else: ?>
  <p class="result-count">Hiển thị <?= count($items) ?> / <?= (int)$total ?> món · Trang <?= (int)$page ?>/<?= (int)$totalPages ?></p>
  <ul class="menu">
    <?php foreach ($items as $item) { require __DIR__ . '/_item.php'; } ?>
  </ul>
  <?php require __DIR__ . '/_pagination.php'; ?>
<?php endif; ?>
<?php require __DIR__ . '/../layout/footer.php'; ?>
