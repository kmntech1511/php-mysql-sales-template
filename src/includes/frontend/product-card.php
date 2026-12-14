<?php $productUrl = '/product-detail.php?id=' . (int) $product['ProductID']; ?>
<article class="store-product-card">
    <a class="store-product-image" href="<?= $productUrl ?>"
       aria-label="Xem <?= htmlspecialchars($product['ProductName']) ?>">
        <?php if (!empty($product['ImageFile'])): ?>
            <img src="/uploads/products/<?= htmlspecialchars($product['ImageFile']) ?>"
                 alt="<?= htmlspecialchars($product['ProductName']) ?>" loading="lazy">
        <?php else: ?>
            <span class="store-product-placeholder">
                <i class="fa-regular fa-image" aria-hidden="true"></i>Chưa có hình ảnh
            </span>
        <?php endif; ?>
    </a>
    <div class="store-product-body">
        <?php if (!empty($showProductCategory)): ?>
            <span class="store-product-category"><?= htmlspecialchars($product['CategoryName']) ?></span>
        <?php endif; ?>
        <span class="store-product-code"><?= htmlspecialchars($product['ProductCode']) ?></span>
        <h3><a href="<?= $productUrl ?>"><?= htmlspecialchars($product['ProductName']) ?></a></h3>
        <div class="mt-auto">
            <div class="store-product-meta">
                <?php if ((int) $product['StockQuantity'] > 0): ?>
                    <span class="store-stock-in"><i class="fa-solid fa-check" aria-hidden="true"></i> Còn hàng</span>
                <?php else: ?>
                    <span class="store-stock-out">Tạm hết hàng</span>
                <?php endif; ?>
            </div>
            <div class="store-product-price"><?= number_format((float) $product['Price'], 0, ',', '.') ?> đ</div>
            <a href="<?= $productUrl ?>" class="btn btn-outline-store w-100">Xem sản phẩm</a>
        </div>
    </div>
</article>
