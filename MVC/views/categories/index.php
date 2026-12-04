<?php require __DIR__ . '/../layout/header.php'; ?>
<h1><?= !empty($isAdmin) ? 'Quản lý danh mục' : 'Danh mục' ?></h1>
<?php if (!empty($_SESSION['adminFlash'])): $flash=$_SESSION['adminFlash']; unset($_SESSION['adminFlash']); ?><p class="<?= $flash['type']==='error' ? 'errors' : 'notice' ?>"><?= h($flash['message']) ?></p><?php endif; ?>
<?php if (!empty($isAdmin)): ?>
<form class="admin-category-create" method="post" action="<?= h(url('Category','create')) ?>">
  <?= csrfField() ?><label for="tenDanhMuc">Thêm danh mục</label><input id="tenDanhMuc" name="tenDanhMuc" maxlength="100" placeholder="Tên danh mục" required><button type="submit">Thêm</button>
</form>
<?php endif; ?>
<ul class="menu">
<?php foreach ($categories as $category): ?>
  <li class="menu-item">
    <div class="menu-line">
      <a class="menu-name" href="<?= h(url('Product', 'index', ['maDanhMuc' => (int)$category['maDanhMuc']])) ?>"><?= h($category['tenDanhMuc']) ?></a>
      <span class="leader" aria-hidden="true"></span>
      <span class="menu-price"><?= (int)$category['soSanPham'] ?> sản phẩm</span>
    </div>
    <?php if (!empty($isAdmin)): ?><form class="admin-category-rename" method="post" action="<?= h(url('Category','update')) ?>">
      <?= csrfField() ?><input type="hidden" name="id" value="<?= (int)$category['maDanhMuc'] ?>"><input name="tenDanhMuc" maxlength="100" value="<?= h($category['tenDanhMuc']) ?>" aria-label="Tên danh mục" required><button class="btn btn-ghost" type="submit">Đổi tên</button>
    </form><form class="admin-category-delete" method="post" action="<?= h(url('Category','delete')) ?>" onsubmit="return confirm('Xóa danh mục này? Danh mục có sản phẩm sẽ không thể xóa.')">
      <?= csrfField() ?><input type="hidden" name="id" value="<?= (int)$category['maDanhMuc'] ?>"><button class="btn btn-ghost btn-danger" type="submit"<?= (int)$category['soSanPham'] > 0 ? ' disabled title="Danh mục đang có sản phẩm"' : '' ?>>Xóa</button>
    </form><?php endif; ?>
  </li>
<?php endforeach; ?>
</ul>
<?php require __DIR__ . '/../layout/footer.php'; ?>
