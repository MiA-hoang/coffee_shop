<?php require __DIR__ . '/../layout/header.php'; ?>
<h1>Quản lý tồn kho</h1>
<?php if (!empty($_SESSION['adminFlash'])): $flash=$_SESSION['adminFlash']; unset($_SESSION['adminFlash']); ?><p class="<?= $flash['type']==='error' ? 'errors' : 'notice' ?>"><?= h($flash['message']) ?></p><?php endif; ?>
<div class="stock-summary">
  <div><strong><?= (int)$stockSummary['tong'] ?></strong><span>Sản phẩm</span></div>
  <div><strong><?= (int)$stockSummary['tongTon'] ?></strong><span>Tổng tồn kho</span></div>
  <div class="warn"><strong><?= (int)$stockSummary['sapHet'] ?></strong><span>Sắp hết (≤ <?= (int)reProduct::LOW_STOCK ?>)</span></div>
  <div class="bad"><strong><?= (int)$stockSummary['hetHang'] ?></strong><span>Hết hàng</span></div>
</div>
<form method="get" class="filter">
  <input type="hidden" name="controller" value="Product"><input type="hidden" name="action" value="inventory">
  <input type="search" name="q" placeholder="Tìm theo tên món" value="<?= h($q) ?>" aria-label="Tìm theo tên món">
  <select name="maDanhMuc" aria-label="Danh mục"><option value="">Tất cả danh mục</option>
    <?php foreach ($categories as $category): ?><option value="<?= (int)$category['maDanhMuc'] ?>" <?= (string)$categoryId === (string)$category['maDanhMuc'] ? 'selected' : '' ?>><?= h($category['tenDanhMuc']) ?></option><?php endforeach; ?>
  </select>
  <select name="tonKho" aria-label="Tình trạng kho">
    <option value="">Mọi tình trạng</option>
    <?php foreach (['con' => 'Còn hàng', 'sap_het' => 'Sắp hết', 'het' => 'Hết hàng'] as $k => $label): ?><option value="<?= $k ?>" <?= ($filters['tonKho'] ?? '') === $k ? 'selected' : '' ?>><?= h($label) ?></option><?php endforeach; ?>
  </select>
  <select name="sort" aria-label="Sắp xếp">
    <?php foreach (['ton_tang','ton_giam','ten_az','ten_za','gia_tang','gia_giam','moi'] as $key): ?><option value="<?= h($key) ?>" <?= $sort === $key ? 'selected' : '' ?>><?= h(reProduct::SORTS[$key]['label']) ?></option><?php endforeach; ?>
  </select>
  <button>Lọc</button>
</form>
<?php if (!$items): ?>
  <p class="empty">Không có sản phẩm phù hợp.</p>
<?php else: ?>
<p class="result-count"><?= (int)$total ?> sản phẩm · Trang <?= (int)$page ?>/<?= (int)$totalPages ?></p>
<div class="admin-table-wrap"><table class="admin-table">
  <thead><tr><th>Sản phẩm</th><th>Danh mục</th><th>Giá</th><th>Trạng thái</th><th>Tồn kho</th></tr></thead>
  <tbody>
  <?php foreach ($items as $item): $ton = (int)$item['soLuongTon']; ?>
    <tr>
      <td><a href="<?= h(url('Product', 'edit', ['id' => (int)$item['maSanPham']])) ?>"><?= h($item['tenSanPham']) ?></a></td>
      <td><?= h($item['tenDanhMuc']) ?></td>
      <td><?= h(formatPrice($item['gia'])) ?></td>
      <td><?php if ($ton < 1): ?><span class="stock-badge stock-out">Hết hàng</span><?php elseif ($ton <= reProduct::LOW_STOCK): ?><span class="stock-badge stock-low">Sắp hết</span><?php else: ?><span class="stock-badge stock-ok">Còn hàng</span><?php endif; ?></td>
      <td>
        <form method="post" action="<?= h(url('Product', 'updateStock')) ?>" class="stock-form">
          <?= csrfField() ?><input type="hidden" name="id" value="<?= (int)$item['maSanPham'] ?>">
          <?php foreach ($queryParams as $k => $v): ?><input type="hidden" name="<?= h($k) ?>" value="<?= h($v) ?>"><?php endforeach; ?>
          <?php if ($page > 1): ?><input type="hidden" name="page" value="<?= (int)$page ?>"><?php endif; ?>
          <input type="number" name="soLuongTon" min="0" max="100000" step="1" value="<?= $ton ?>" aria-label="Tồn kho <?= h($item['tenSanPham']) ?>">
          <button class="btn btn-ghost" type="submit">Lưu</button>
        </form>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table></div>
<?php $pagerAction = 'inventory'; require __DIR__ . '/_pagination.php'; ?>
<?php endif; ?>
<?php require __DIR__ . '/../layout/footer.php'; ?>
