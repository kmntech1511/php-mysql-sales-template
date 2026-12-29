<?php

require_once '/var/www/src/config/session.php';
require_once '/var/www/src/config/database.php';

if (!isset($_SESSION['customer_id'])) {
    header('Location: /login.php');
    exit;
}
requireShoppingAccess($conn);
header('Cache-Control: no-store');

$isHistoryView = ($_GET['view'] ?? '') === 'detail';
$pageTitle = $isHistoryView ? 'Chi tiết đơn hàng | CellPT' : 'Đặt hàng thành công';
$customerID = (int) $_SESSION['customer_id'];

$orderID = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1],
]) ?: 0;

if ($orderID <= 0) {
    header('Location: /my-orders.php');
    exit;
}

$sqlOrder = "
    SELECT
        o.OrderID,
        o.OrderDate,
        o.TotalAmount,
        o.Status,
        s.ShipperName,
        s.Phone AS ShipperPhone,
        c.CustomerName,
        c.Phone,
        c.Address
    FROM orders o
    JOIN customers c ON o.CustomerID = c.CustomerID
    LEFT JOIN shippers s ON o.ShipperID = s.ShipperID
    WHERE o.OrderID = ? AND o.CustomerID = ?
";

$stmtOrder = $conn->prepare($sqlOrder);
$stmtOrder->bind_param('ii', $orderID, $customerID);
$stmtOrder->execute();
$orderResult = $stmtOrder->get_result();
$order = $orderResult->fetch_assoc();
$orderResult->free();
$stmtOrder->close();

if (!$order) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=UTF-8');
    echo 'Không tìm thấy đơn hàng.';
    exit;
}

$sqlDetail = "
    SELECT
        od.Quantity,
        od.UnitPrice,
        p.ProductCode,
        p.ProductName,
        (
            SELECT pi.ImageFile
            FROM product_images pi
            WHERE pi.ProductID = p.ProductID
            ORDER BY pi.IsPrimary DESC, pi.SortOrder, pi.ProductImageID
            LIMIT 1
        ) AS ImageFile
    FROM orderdetail od, products p
    WHERE od.ProductID = p.ProductID
      AND od.OrderID = ?
    ORDER BY od.OrderDetailID
";

$stmtDetail = $conn->prepare($sqlDetail);
$stmtDetail->bind_param('i', $orderID);
$stmtDetail->execute();
$detailResult = $stmtDetail->get_result();

$orderItems = [];

while ($row = $detailResult->fetch_assoc()) {
    $row['Subtotal'] =
        (float) $row['UnitPrice']
        * (int) $row['Quantity'];

    $orderItems[] = $row;
}

$detailResult->free();
$stmtDetail->close();

require_once '/var/www/src/includes/frontend/header.php';
require_once '/var/www/src/includes/frontend/navbar.php';
?>

<?php
$statusLabels = [
    'Pending' => 'Chờ xác nhận',
    'Confirmed' => 'Đã xác nhận',
    'Shipping' => 'Đang giao',
    'Completed' => 'Hoàn tất',
    'Cancelled' => 'Đã hủy',
];
$statusMessages = [
    'Pending' => 'Đơn hàng đã được tiếp nhận và đang chờ cửa hàng xác nhận.',
    'Confirmed' => 'Cửa hàng đã xác nhận và đang chuẩn bị đơn hàng của bạn.',
    'Shipping' => 'Đơn hàng đang được giao đến địa chỉ nhận hàng.',
    'Completed' => 'Đơn hàng đã hoàn tất. Cảm ơn bạn đã mua sắm tại CellPT.',
    'Cancelled' => 'Đơn hàng này đã được hủy.',
];
$isCancelled = $order['Status'] === 'Cancelled';
?>
<main class="container commerce-page">
    <?php if ($isHistoryView): ?>
        <a href="/my-orders.php" class="commerce-text-link d-inline-block mb-4"><i class="fa-solid fa-arrow-left me-2" aria-hidden="true"></i>Đơn hàng của tôi</a>
    <?php else: ?>
    <nav aria-label="Các bước đặt hàng" class="commerce-steps">
        <ol>
            <li class="is-complete"><span>1</span>Giỏ hàng</li>
            <li class="is-complete"><span>2</span>Thông tin nhận hàng</li>
            <li aria-current="step"><span>3</span>Hoàn tất</li>
        </ol>
    </nav>
    <?php endif; ?>
    <section class="commerce-success">
        <span class="commerce-success-icon <?= $isCancelled ? 'is-cancelled' : '' ?>">
            <i class="fa-solid <?= $isCancelled ? 'fa-xmark' : 'fa-check' ?>" aria-hidden="true"></i>
        </span>
        <h1><?= $isHistoryView ? 'Chi tiết đơn hàng' : ($isCancelled ? 'Đơn hàng đã hủy' : 'Đặt hàng thành công!') ?></h1>
        <p class="commerce-muted"><?= htmlspecialchars($statusMessages[$order['Status']] ?? 'Xem thông tin đơn hàng bên dưới.') ?></p>
        <span class="commerce-order-number">Mã đơn hàng <strong>#<?= (int) $order['OrderID'] ?></strong></span>
    </section>
    <div class="commerce-two-column">
        <section class="commerce-panel">
            <h2>Sản phẩm trong đơn</h2>
            <?php foreach ($orderItems as $item): ?>
                <div class="commerce-order-item">
                    <div class="commerce-item-image">
                        <?php if (!empty($item['ImageFile'])): ?>
                            <img src="/uploads/products/<?= htmlspecialchars($item['ImageFile']) ?>" alt="" width="64" height="64" loading="lazy">
                        <?php else: ?><i class="fa-regular fa-image" aria-hidden="true"></i><?php endif; ?>
                    </div>
                    <div class="commerce-item-info">
                        <strong><?= htmlspecialchars($item['ProductName']) ?></strong>
                        <span class="commerce-muted small"><?= htmlspecialchars($item['ProductCode']) ?> · <?= (int) $item['Quantity'] ?> × <?= number_format((float) $item['UnitPrice'], 0, ',', '.') ?> đ</span>
                    </div>
                    <strong><?= number_format((float) $item['Subtotal'], 0, ',', '.') ?> đ</strong>
                </div>
            <?php endforeach; ?>
            <div class="commerce-total"><span>Tổng tiền sản phẩm</span><strong><?= number_format((float) $order['TotalAmount'], 0, ',', '.') ?> đ</strong></div>
        </section>
        <aside class="commerce-panel">
            <h2>Thông tin đơn hàng</h2>
            <dl class="commerce-facts commerce-receipt">
                <div><dt>Người nhận</dt><dd><?= htmlspecialchars($order['CustomerName']) ?></dd></div>
                <div><dt>Số điện thoại</dt><dd><?= htmlspecialchars($order['Phone'] ?? '') ?></dd></div>
                <div><dt>Địa chỉ nhận hàng</dt><dd><?= nl2br(htmlspecialchars($order['Address'] ?? '')) ?></dd></div>
                <div><dt>Ngày đặt</dt><dd><?= (new DateTimeImmutable($order['OrderDate']))->format('d/m/Y H:i') ?></dd></div>
                <div><dt>Trạng thái</dt><dd><span class="commerce-status <?= $isCancelled ? 'commerce-status-warning' : '' ?>"><?= htmlspecialchars($statusLabels[$order['Status']] ?? $order['Status']) ?></span></dd></div>
                <div><dt>Đơn vị giao hàng</dt><dd><?= htmlspecialchars($order['ShipperName'] ?? 'Chưa phân công') ?></dd></div>
                <?php if (!empty($order['ShipperPhone'])): ?>
                    <div><dt>Điện thoại giao hàng</dt><dd><?= htmlspecialchars($order['ShipperPhone']) ?></dd></div>
                <?php endif; ?>
            </dl>
        </aside>
    </div>
    <div class="commerce-success-actions">
        <a href="/products.php" class="btn btn-primary commerce-primary-action">Tiếp tục mua sắm <i class="fa-solid fa-arrow-right ms-2" aria-hidden="true"></i></a>
        <a href="/my-orders.php" class="commerce-text-link">Xem tất cả đơn hàng của tôi</a>
    </div>
</main>

<?php require_once '/var/www/src/includes/frontend/footer.php'; ?>
