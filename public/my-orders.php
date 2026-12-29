<?php

require_once '/var/www/src/config/session.php';
require_once '/var/www/src/config/database.php';

if (!isset($_SESSION['customer_id'])) {
    header('Location: /login.php');
    exit;
}
requireShoppingAccess($conn);
header('Cache-Control: no-store');

$pageTitle = 'Đơn hàng của tôi | CellPT';
$customerID = (int) $_SESSION['customer_id'];
$pageSize = 10;
$page = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1],
]) ?: 1;

$stmt = $conn->prepare('SELECT COUNT(*) AS Total FROM orders WHERE CustomerID = ?');
$stmt->bind_param('i', $customerID);
$stmt->execute();
$totalOrders = (int) $stmt->get_result()->fetch_assoc()['Total'];
$stmt->close();

$totalPages = max(1, (int) ceil($totalOrders / $pageSize));
$page = min($page, $totalPages);
$offset = ($page - 1) * $pageSize;

$stmt = $conn->prepare('
    SELECT o.OrderID, o.OrderDate, o.TotalAmount, o.Status, s.ShipperName,
           (SELECT COALESCE(SUM(od.Quantity), 0) FROM orderdetail od
            WHERE od.OrderID = o.OrderID) AS ItemCount
    FROM orders o
    LEFT JOIN shippers s ON s.ShipperID = o.ShipperID
    WHERE o.CustomerID = ?
    ORDER BY o.OrderDate DESC, o.OrderID DESC
    LIMIT ? OFFSET ?
');
$stmt->bind_param('iii', $customerID, $pageSize, $offset);
$stmt->execute();
$orders = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$statusLabels = [
    'Pending' => 'Chờ xác nhận',
    'Confirmed' => 'Đã xác nhận',
    'Shipping' => 'Đang giao',
    'Completed' => 'Hoàn tất',
    'Cancelled' => 'Đã hủy',
];

require_once '/var/www/src/includes/frontend/header.php';
require_once '/var/www/src/includes/frontend/navbar.php';
?>

<main class="container commerce-page">
    <div class="commerce-page-heading">
        <div>
            <h1>Đơn hàng của tôi</h1>
            <p class="commerce-muted mb-0">Theo dõi trạng thái và xem lại <?= $totalOrders ?> đơn hàng đã đặt.</p>
        </div>
        <a href="/products.php" class="btn btn-outline-primary">Tiếp tục mua sắm</a>
    </div>

    <?php if (!$orders): ?>
        <section class="commerce-panel commerce-empty">
            <i class="fa-solid fa-bag-shopping" aria-hidden="true"></i>
            <h2>Bạn chưa có đơn hàng nào</h2>
            <p class="commerce-muted">Các đơn hàng của bạn sẽ xuất hiện tại đây sau khi đặt hàng.</p>
            <a href="/products.php" class="btn btn-primary">Khám phá sản phẩm</a>
        </section>
    <?php else: ?>
        <div class="d-grid gap-3">
            <?php foreach ($orders as $order): ?>
                <article class="commerce-panel">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                        <h2 class="mb-0">Đơn hàng #<?= (int) $order['OrderID'] ?></h2>
                        <span class="commerce-status <?= $order['Status'] === 'Cancelled' ? 'commerce-status-warning' : '' ?>">
                            <?= htmlspecialchars($statusLabels[$order['Status']] ?? $order['Status']) ?>
                        </span>
                    </div>
                    <dl class="commerce-facts">
                        <div><dt>Ngày đặt</dt><dd><?= (new DateTimeImmutable($order['OrderDate']))->format('d/m/Y H:i') ?></dd></div>
                        <div><dt>Số lượng sản phẩm</dt><dd><?= (int) $order['ItemCount'] ?></dd></div>
                        <div><dt>Đơn vị giao hàng</dt><dd><?= htmlspecialchars($order['ShipperName'] ?? 'Chưa phân công') ?></dd></div>
                        <div><dt>Tổng tiền</dt><dd class="fw-bold text-primary"><?= number_format((float) $order['TotalAmount'], 0, ',', '.') ?> đ</dd></div>
                    </dl>
                    <a href="/order-success.php?id=<?= (int) $order['OrderID'] ?>&amp;view=detail" class="btn btn-outline-primary mt-3">
                        Xem chi tiết<span class="visually-hidden"> đơn hàng #<?= (int) $order['OrderID'] ?></span>
                        <i class="fa-solid fa-arrow-right ms-2" aria-hidden="true"></i>
                    </a>
                </article>
            <?php endforeach; ?>
        </div>

        <?php if ($totalPages > 1): ?>
            <nav aria-label="Phân trang đơn hàng" class="d-flex flex-wrap justify-content-between align-items-center gap-3 mt-4">
                <p class="commerce-muted mb-0">Trang <?= $page ?> / <?= $totalPages ?></p>
                <ul class="pagination mb-0">
                    <?php if ($page > 1): ?>
                        <li class="page-item"><a class="page-link" href="?page=<?= $page - 1 ?>">Trang trước</a></li>
                    <?php endif; ?>
                    <?php if ($page < $totalPages): ?>
                        <li class="page-item"><a class="page-link" href="?page=<?= $page + 1 ?>">Trang sau</a></li>
                    <?php endif; ?>
                </ul>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
</main>

<?php
require_once '/var/www/src/includes/frontend/footer.php';
$conn->close();
