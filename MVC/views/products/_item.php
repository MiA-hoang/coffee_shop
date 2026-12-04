<?php /* Expects $item (row from reProduct::getAll / getFeatured). */ ?>
<li class="menu-item">
  <div class="menu-line">
    <?php $img = productImage($item['hinhAnh'] ?? null); ?>
    <?php if ($img): ?><a class="menu-thumb" href="<?= h(url('Product', 'detail', ['id' => (int)$item['maSanPham']])) ?>"><img src="<?= h($img) ?>" alt="<?= h($item['tenSanPham']) ?>"></a><?php endif; ?>
    <a class="menu-name" href="<?= h(url('Product', 'detail', ['id' => (int)$item['maSanPham']])) ?>"><?= h($item['tenSanPham']) ?></a>
    <span class="leader" aria-hidden="true"></span>
    <span class="menu-price"><?= h(formatPrice($item['gia'])) ?></span>
  </div>
  <p class="menu-desc"><?= h($item['moTa'] ?? '') ?> <span class="tag"><?= h($item['tenDanhMuc']) ?></span>
    <?php if (isset($item['soLuongTon'])): $ton = (int)$item['soLuongTon']; ?>
      <?php if ($ton < 1): ?><span class="stock-badge stock-out">Hết hàng</span>
      <?php elseif ($ton <= reProduct::LOW_STOCK): ?><span class="stock-badge stock-low">Sắp hết · còn <?= $ton ?></span><?php endif; ?>
      <?php if ((currentUser()['vaiTro'] ?? '') === 'admin'): ?><span class="stock-badge stock-admin">Tồn: <?= $ton ?></span><?php endif; ?>
    <?php endif; ?></p>
  <?php if ((currentUser()['vaiTro'] ?? '') === 'admin'): ?>
    <div class="admin-product-actions"><a class="btn btn-ghost" href="<?= h(url('Product', 'edit', ['id'=>(int)$item['maSanPham']])) ?>">Sửa</a>
      <form method="post" action="<?= h(url('Product', 'delete')) ?>" onsubmit="return confirm('Bạn chắc chắn muốn xóa sản phẩm này?')">
        <?= csrfField() ?><input type="hidden" name="id" value="<?= (int)$item['maSanPham'] ?>"><button class="btn btn-ghost btn-danger" type="submit">Xóa</button>
      </form>
    </div>
  <?php endif; ?>
</li>
