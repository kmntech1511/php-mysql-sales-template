<?php

$pageTitle = 'Quản lý đơn hàng';

require_once '/var/www/src/config/session.php';
require_once '/var/www/src/config/database.php';
requireBackOfficeAccess($conn);

$statuses = [
    'Pending' => ['Chờ xác nhận', 'bg-warning text-dark'],
    'Confirmed' => ['Đã xác nhận', 'bg-primary'],
    'Shipping' => ['Đang giao', 'bg-info text-dark'],
    'Completed' => ['Hoàn tất', 'bg-success'],
    'Cancelled' => ['Đã hủy', 'bg-danger'],
];
$statusFilter = (string) filter_input(INPUT_GET, 'status');
if ($statusFilter !== 'processing' && !isset($statuses[$statusFilter])) {
    $statusFilter = '';
}
$orderNumber = trim((string) filter_input(INPUT_GET, 'order_id'));
$orderNumberInvalid = $orderNumber !== '' && !preg_match('/^#?([1-9][0-9]*)$/D', $orderNumber, $orderMatch);

$sql = "
    SELECT
        o.OrderID,
        o.OrderDate,
        o.TotalAmount,
        o.Status,
        c.CustomerName,
        c.Phone
    FROM orders AS o
    JOIN customers AS c ON o.CustomerID = c.CustomerID
    WHERE 1 = 1
";
$params = [];
if ($statusFilter === 'processing') {
    $sql .= " AND o.Status NOT IN ('Completed', 'Cancelled')";
} elseif ($statusFilter !== '') {
    $sql .= ' AND o.Status = ?';
    $params[] = $statusFilter;
}
if ($orderNumberInvalid) {
    $sql .= ' AND 1 = 0';
} elseif ($orderNumber !== '') {
    $sql .= ' AND o.OrderID = ?';
    $params[] = (int) $orderMatch[1];
}
$sql .= ' ORDER BY o.OrderID DESC';
$result = $conn->execute_query($sql, $params);

require_once '/var/www/src/includes/admin/header.php';
require_once '/var/www/src/includes/admin/navbar.php';

?>

<div class="container admin-content" id="admin-main" role="main" tabindex="-1">

    <div class="d-flex justify-content-between align-items-center mb-3 admin-page-heading">

        <h1 class="mb-0">Quản lý đơn hàng</h1>

    </div>

    <form method="get" action="/admin/orders/" class="row g-3 align-items-end mb-3 admin-filter">
        <div class="col-sm-6 col-lg-3">
            <label for="order-id" class="form-label">Mã đơn</label>
            <input type="search" name="order_id" id="order-id" class="form-control"
                   value="<?= htmlspecialchars($orderNumber) ?>" placeholder="Ví dụ: 123">
        </div>
        <div class="col-sm-6 col-lg-4">
            <label for="order-status" class="form-label">Trạng thái</label>
            <select name="status" id="order-status" class="form-select">
                <option value="">Tất cả trạng thái</option>
                <option value="processing" <?= $statusFilter === 'processing' ? 'selected' : '' ?>>Cần xử lý</option>
                <?php foreach ($statuses as $value => [$label]): ?>
                    <option value="<?= $value ?>" <?= $statusFilter === $value ? 'selected' : '' ?>><?= $label ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-sm-auto d-flex flex-wrap gap-2">
            <button type="submit" class="btn btn-primary">Lọc đơn hàng</button>
            <?php if ($statusFilter !== '' || $orderNumber !== ''): ?>
                <a href="/admin/orders/" class="btn btn-outline-secondary">Xóa bộ lọc</a>
            <?php endif; ?>
        </div>
    </form>
    <?php if ($orderNumberInvalid): ?>
        <p class="alert alert-warning" role="status">Vui lòng nhập mã đơn hợp lệ, ví dụ 123.</p>
    <?php endif; ?>

    <div class="table-responsive" tabindex="0" role="region" aria-label="Bảng dữ liệu">

        <table class="table table-hover align-middle admin-table">

            <thead class="table-dark">
                <tr>
                    <th>Mã đơn</th>
                    <th>Ngày đặt</th>
                    <th>Khách hàng</th>
                    <th>Điện thoại</th>
                    <th class="text-end">Tổng tiền</th>
                    <th>Trạng thái</th>
                    <th>Thao tác</th>
                </tr>
            </thead>

            <tbody>

            <?php if ($result->num_rows === 0): ?>
                <tr>
                    <td colspan="7" class="text-center text-muted py-4">
                        <?= $statusFilter !== '' || $orderNumber !== '' ? 'Không tìm thấy đơn hàng phù hợp.' : 'Chưa có đơn hàng.' ?>
                    </td>
                </tr>
            <?php endif; ?>
            <?php while ($order = $result->fetch_assoc()): ?>

                <tr>

                    <td>
                        <a href="/admin/orders/detail.php?id=<?= (int) $order['OrderID'] ?>">#<?= (int) $order['OrderID'] ?></a>
                    </td>

                    <td>
                        <?= htmlspecialchars(date('d/m/Y H:i', strtotime($order['OrderDate']))) ?>
                    </td>

                    <td>
                        <?= htmlspecialchars($order['CustomerName']) ?>
                    </td>

                    <td>
                        <?= htmlspecialchars($order['Phone'] ?? '') ?>
                    </td>

                    <td class="text-end">
                        <?= number_format(
                            (float) $order['TotalAmount'],
                            0,
                            ',',
                            '.'
                        ) ?> đ
                    </td>

                    <td>

                        <?php

                        $status = $order['Status'];

                        [$statusLabel, $badgeClass] = $statuses[$status] ?? [$status, 'bg-secondary'];

                        ?>

                        <span class="badge <?= $badgeClass ?>">
                            <?= htmlspecialchars($statusLabel) ?>
                        </span>

                    </td>

                    <td>
                        <a
                            href="/admin/orders/detail.php?id=<?= (int) $order['OrderID'] ?>"
                            class="btn btn-sm btn-primary"
                        >
                            <i class="fa-regular fa-eye me-1" aria-hidden="true"></i>Xem
                        </a>
                    </td>

                </tr>

            <?php endwhile; ?>

            </tbody>

        </table>

    </div>

</div>

<?php

require_once '/var/www/src/includes/admin/footer.php';

$conn->close();
