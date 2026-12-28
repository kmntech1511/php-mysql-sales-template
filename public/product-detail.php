<?php
require_once '/var/www/src/config/session.php';
require_once '/var/www/src/config/database.php';

$productID = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($productID <= 0) {
    header('Location: /products.php');
    exit;
}
$sql = "
    SELECT
        p.ProductID,
        p.ProductCode,
        p.ProductName,
        p.Description,
        p.Unit,
        p.Price,
        p.StockQuantity,
        c.CategoryName,
        s.SupplierName

    FROM
        products p,
        categories c,
        suppliers s

    WHERE
        p.CategoryID = c.CategoryID
        AND p.SupplierID = s.SupplierID
        AND p.ProductID = ?
        AND p.IsActive = 1
";

$stmt = $conn->prepare($sql);
$stmt->bind_param('i', $productID);
$stmt->execute();
$result = $stmt->get_result();
$product = $result->fetch_assoc();
$result->free();
$stmt->close();

if (!$product) {
    header('Location: /products.php');
    exit;
}

$cartMessage = '';
$cartMessageType = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_to_cart'])) {
    requireShoppingAccess($conn);

    $quantity = isset($_POST['quantity']) ? (int) $_POST['quantity'] : 1;
    if ($quantity < 1) {
        $quantity = 1;
    }

    $stockQuantity = (int) $product['StockQuantity'];

    if ($stockQuantity <= 0) {
        $cartMessage = 'Sản phẩm hiện đã hết hàng.';
        $cartMessageType = 'warning';
    } else {
        $currentQuantity = $_SESSION['cart'][$productID] ?? 0;
        $newQuantity = $currentQuantity + $quantity;

        if ($newQuantity > $stockQuantity) {
            $newQuantity = $stockQuantity;
        }

        $_SESSION['cart'][$productID] = $newQuantity;
        $cartMessage = 'Đã thêm sản phẩm vào giỏ hàng.';
    }
}

$sqlImages = "
    SELECT
        ProductImageID,
        ImageFile,
        IsPrimary
    FROM
        product_images
    WHERE
        ProductID = ?
    ORDER BY
        IsPrimary DESC,
        SortOrder ASC,
        ProductImageID ASC
";
$stmtImages = $conn->prepare($sqlImages);
$stmtImages->bind_param('i', $productID);
$stmtImages->execute();
$imageResult = $stmtImages->get_result();

$images = [];
while ($image = $imageResult->fetch_assoc()) {
    $images[] = $image;
}

$imageResult->free();
$stmtImages->close();

$pageTitle = $product['ProductName'];

require_once '/var/www/src/includes/frontend/header.php';
require_once '/var/www/src/includes/frontend/navbar.php';
?>

<main class="container commerce-page">
    <nav class="commerce-breadcrumb" aria-label="Đường dẫn">
        <a href="/">Trang chủ</a><span aria-hidden="true">/</span>
        <a href="/products.php">Sản phẩm</a><span aria-hidden="true">/</span>
        <span aria-current="page"><?= htmlspecialchars($product['CategoryName']) ?></span>
    </nav>
    <div class="commerce-detail-grid">
        <section class="commerce-gallery" aria-label="Hình ảnh sản phẩm">
            <div class="commerce-main-image">
                <?php if ($images): ?>
                    <img id="product-main-image" src="/uploads/products/<?= htmlspecialchars($images[0]['ImageFile']) ?>"
                         alt="<?= htmlspecialchars($product['ProductName']) ?>" width="640" height="560" fetchpriority="high">
                <?php else: ?>
                    <span class="commerce-placeholder"><i class="fa-regular fa-image" aria-hidden="true"></i>Chưa có hình ảnh</span>
                <?php endif; ?>
            </div>
            <?php if (count($images) > 1): ?>
                <div class="commerce-thumbnails" aria-label="Chọn ảnh sản phẩm">
                    <?php foreach ($images as $index => $image): ?>
                        <button type="button" class="commerce-thumbnail" data-product-image
                                aria-label="Xem ảnh <?= $index + 1 ?>" aria-pressed="<?= $index === 0 ? 'true' : 'false' ?>">
                            <img src="/uploads/products/<?= htmlspecialchars($image['ImageFile']) ?>" alt="" width="80" height="80" loading="lazy">
                        </button>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

        <section class="commerce-detail-info">
            <p class="commerce-eyebrow"><?= htmlspecialchars($product['CategoryName']) ?></p>
            <h1><?= htmlspecialchars($product['ProductName']) ?></h1>
            <p class="commerce-muted">Mã sản phẩm <?= htmlspecialchars($product['ProductCode']) ?></p>
            <div class="commerce-buy-panel">
                <p class="commerce-price"><?= number_format((float) $product['Price'], 0, ',', '.') ?> đ</p>
                <span class="commerce-status <?= (int) $product['StockQuantity'] > 0 ? '' : 'commerce-status-warning' ?>">
                    <i class="fa-solid <?= (int) $product['StockQuantity'] > 0 ? 'fa-check' : 'fa-clock' ?>" aria-hidden="true"></i>
                    <?= (int) $product['StockQuantity'] > 0 ? 'Còn hàng' : 'Tạm hết hàng' ?>
                </span>
                <?php if ($cartMessage !== ''): ?>
                    <div class="commerce-notice commerce-notice-<?= $cartMessageType ?>" role="status">
                        <span><?= htmlspecialchars($cartMessage) ?></span>
                        <?php if ($cartMessageType === 'success'): ?><a href="/cart.php">Xem giỏ hàng →</a><?php endif; ?>
                    </div>
                <?php endif; ?>
                <?php if (!$hasBackOfficeAccess && (int) $product['StockQuantity'] > 0): ?>
                    <form method="post" class="commerce-buy-form">
                        <div>
                            <label for="quantity" class="form-label">Số lượng</label>
                            <div class="commerce-quantity" data-quantity>
                                <button type="button" data-step="-1" aria-label="Giảm số lượng">−</button>
                                <input type="number" name="quantity" id="quantity" value="1" min="1"
                                       max="<?= (int) $product['StockQuantity'] ?>" required aria-label="Số lượng sản phẩm">
                                <button type="button" data-step="1" aria-label="Tăng số lượng">+</button>
                            </div>
                        </div>
                        <button type="submit" name="add_to_cart" class="btn btn-primary commerce-primary-action">
                            <i class="fa-solid fa-cart-plus me-2" aria-hidden="true"></i>Thêm vào giỏ hàng
                        </button>
                    </form>
                <?php endif; ?>
            </div>
            <dl class="commerce-facts">
                <div><dt>Nhà cung cấp</dt><dd><?= htmlspecialchars($product['SupplierName']) ?></dd></div>
                <div><dt>Đơn vị tính</dt><dd><?= htmlspecialchars($product['Unit'] ?? '') ?></dd></div>
                <div><dt>Số lượng có sẵn</dt><dd><?= (int) $product['StockQuantity'] ?></dd></div>
            </dl>
        </section>
    </div>
    <?php if (!empty($product['Description'])): ?>
        <section class="commerce-panel commerce-description">
            <h2>Mô tả sản phẩm</h2>
            <div><?= nl2br(htmlspecialchars($product['Description'])) ?></div>
        </section>
    <?php endif; ?>
</main>

<?php require_once '/var/www/src/includes/frontend/footer.php'; ?>
