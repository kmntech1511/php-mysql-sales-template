<?php

require_once '/var/www/src/config/session.php';
require_once '/var/www/src/config/database.php';
requireShoppingAccess($conn);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (isset($_POST['update_cart']) || isset($_POST['checkout_cart'])) {

        $quantities = $_POST['quantities'] ?? [];

        foreach ($quantities as $productID => $quantity) {

            $productID = (int) $productID;
            $quantity = (int) $quantity;

            if ($productID <= 0) {
                continue;
            }

            if ($quantity <= 0) {
                unset($_SESSION['cart'][$productID]);
                continue;
            }

            $sqlStock = "
                SELECT StockQuantity
                FROM products
                WHERE ProductID = ?
                  AND IsActive = 1
            ";

            $stmtStock = $conn->prepare($sqlStock);
            $stmtStock->bind_param('i', $productID);
            $stmtStock->execute();

            $stockResult = $stmtStock->get_result();
            $stockRow = $stockResult->fetch_assoc();

            $stockResult->free();
            $stmtStock->close();

            if (!$stockRow) {
                unset($_SESSION['cart'][$productID]);
                continue;
            }

            $stockQuantity =
                (int) $stockRow['StockQuantity'];

            if ($stockQuantity <= 0) {
                unset($_SESSION['cart'][$productID]);
                continue;
            }

            $_SESSION['cart'][$productID] =
                min($quantity, $stockQuantity);
        }

        header('Location: ' . (isset($_POST['checkout_cart']) ? '/checkout.php' : '/cart.php'));
        exit;
    }

    if (isset($_POST['remove_product'])) {

        $productID =
            (int) $_POST['remove_product'];

        if ($productID > 0) {
            unset($_SESSION['cart'][$productID]);
        }

        header('Location: /cart.php');
        exit;
    }
}

$cart = $_SESSION['cart'] ?? [];

$cartItems = [];
$totalAmount = 0;

if (!empty($cart)) {

    foreach ($cart as $productID => $quantity) {

        $sql = "
            SELECT
                p.ProductID,
                p.ProductCode,
                p.ProductName,
                p.Price,
                p.StockQuantity,

                (
                    SELECT pi.ImageFile
                    FROM product_images pi
                    WHERE pi.ProductID = p.ProductID
                      ORDER BY pi.IsPrimary DESC, pi.ProductImageID ASC
                    LIMIT 1
                ) AS ImageFile

            FROM products p

            WHERE
                p.ProductID = ?
                AND p.IsActive = 1
        ";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param('i', $productID);
        $stmt->execute();

        $result = $stmt->get_result();
        $product = $result->fetch_assoc();

        $result->free();
        $stmt->close();

        if ($product) {

            $quantity = (int) $quantity;

            $subtotal =
                (float) $product['Price'] * $quantity;

            $product['Quantity'] = $quantity;
            $product['Subtotal'] = $subtotal;

            $cartItems[] = $product;
            $totalAmount += $subtotal;
        }
    }
}

$pageTitle = 'Giỏ hàng';

require_once '/var/www/src/includes/frontend/header.php';
require_once '/var/www/src/includes/frontend/navbar.php';

?>

<main class="container commerce-page">
    <nav aria-label="Các bước đặt hàng" class="commerce-steps">
        <ol>
            <li aria-current="step"><span>1</span>Giỏ hàng</li>
            <li><span>2</span>Thông tin nhận hàng</li>
            <li><span>3</span>Hoàn tất</li>
        </ol>
    </nav>
    <div class="commerce-page-heading">
        <div><h1>Giỏ hàng của bạn</h1><p class="commerce-muted mb-0"><?= count($cartItems) ?> sản phẩm đã chọn</p></div>
        <a href="/products.php" class="commerce-text-link">← Tiếp tục mua sắm</a>
    </div>
    <?php if (!$cartItems): ?>
        <section class="commerce-panel commerce-empty">
            <i class="fa-solid fa-bag-shopping" aria-hidden="true"></i>
            <h2>Giỏ hàng đang trống</h2>
            <p class="commerce-muted">Khám phá các thiết bị và chọn sản phẩm phù hợp với bạn.</p>
            <a href="/products.php" class="btn btn-primary commerce-primary-action">Khám phá sản phẩm</a>
        </section>
    <?php else: ?>
        <form method="post" action="/cart.php" class="commerce-two-column" id="commerce-cart">
            <section class="commerce-panel">
                <h2 class="commerce-panel-heading">Sản phẩm đã chọn</h2>
                <?php foreach ($cartItems as $item): ?>
                    <article class="commerce-cart-item" data-cart-item data-price="<?= htmlspecialchars((string) $item['Price']) ?>">
                        <a href="/product-detail.php?id=<?= (int) $item['ProductID'] ?>" class="commerce-item-image">
                            <?php if (!empty($item['ImageFile'])): ?>
                                <img src="/uploads/products/<?= htmlspecialchars($item['ImageFile']) ?>"
                                     alt="<?= htmlspecialchars($item['ProductName']) ?>" width="96" height="96" loading="lazy">
                            <?php else: ?><i class="fa-regular fa-image" aria-label="Chưa có ảnh"></i><?php endif; ?>
                        </a>
                        <div class="commerce-item-info">
                            <a class="commerce-item-name" href="/product-detail.php?id=<?= (int) $item['ProductID'] ?>"><?= htmlspecialchars($item['ProductName']) ?></a>
                            <p class="commerce-muted small mb-2"><?= htmlspecialchars($item['ProductCode']) ?></p>
                            <p class="mb-0"><?= number_format((float) $item['Price'], 0, ',', '.') ?> đ</p>
                        </div>
                        <div class="commerce-item-actions">
                            <div class="commerce-quantity" data-quantity>
                                <button type="button" data-step="-1" aria-label="Giảm số lượng <?= htmlspecialchars($item['ProductName']) ?>">−</button>
                                <input type="number" name="quantities[<?= (int) $item['ProductID'] ?>]"
                                       value="<?= (int) $item['Quantity'] ?>" min="1" max="<?= (int) $item['StockQuantity'] ?>"
                                       aria-label="Số lượng <?= htmlspecialchars($item['ProductName']) ?>" required>
                                <button type="button" data-step="1" aria-label="Tăng số lượng <?= htmlspecialchars($item['ProductName']) ?>">+</button>
                            </div>
                            <strong data-subtotal><?= number_format((float) $item['Subtotal'], 0, ',', '.') ?> đ</strong>
                            <button type="submit" name="remove_product" value="<?= (int) $item['ProductID'] ?>"
                                    class="commerce-remove" formnovalidate aria-label="Xóa <?= htmlspecialchars($item['ProductName']) ?>">
                                <i class="fa-regular fa-trash-can me-1" aria-hidden="true"></i>Xóa
                            </button>
                        </div>
                    </article>
                <?php endforeach; ?>
                <div class="commerce-cart-footer">
                    <p class="commerce-muted small mb-0" id="cart-change-note" role="status">Kiểm tra số lượng trước khi đặt hàng.</p>
                    <button type="submit" name="update_cart" class="btn btn-outline-primary">Lưu giỏ hàng</button>
                </div>
            </section>
            <aside class="commerce-panel commerce-summary">
                <h2>Tóm tắt giỏ hàng</h2>
                <div class="commerce-total">
                    <span>Tổng tiền sản phẩm</span>
                    <strong data-cart-total aria-live="polite"><?= number_format($totalAmount, 0, ',', '.') ?> đ</strong>
                </div>
                <button type="submit" name="checkout_cart" class="btn btn-primary commerce-primary-action w-100">
                    Tiến hành đặt hàng <i class="fa-solid fa-arrow-right ms-2" aria-hidden="true"></i>
                </button>
                <p class="commerce-muted small mt-3 mb-0">Bạn sẽ điền thông tin nhận hàng ở bước tiếp theo.</p>
            </aside>
        </form>
    <?php endif; ?>
</main>

<?php require_once '/var/www/src/includes/frontend/footer.php'; ?>
