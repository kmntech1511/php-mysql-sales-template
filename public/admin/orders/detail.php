<?php

$pageTitle = 'Chi tiết đơn hàng';

require_once '/var/www/src/config/session.php';
require_once '/var/www/src/config/database.php';
requireBackOfficeAccess($conn);

$orderID = isset($_GET['id'])
    ? (int) $_GET['id']
    : 0;

if ($orderID <= 0) {
    header('Location: /admin/orders/');
    exit;
}

$sqlOrder = "
    SELECT
        o.OrderID,
        o.OrderDate,
        o.TotalAmount,
        o.Status,
        o.ShipperID,
        s.ShipperName,
        s.Phone AS ShipperPhone,
        c.CustomerName,
        c.ContactName,
        c.Phone,
        c.Address,
        c.City,
        c.PostalCode,
        c.Country
    FROM orders AS o
    JOIN customers AS c ON o.CustomerID = c.CustomerID
    LEFT JOIN shippers AS s ON o.ShipperID = s.ShipperID
    WHERE o.OrderID = ?
";

$stmtOrder = $conn->prepare($sqlOrder);
$stmtOrder->bind_param('i', $orderID);
$stmtOrder->execute();

$orderResult = $stmtOrder->get_result();
$order = $orderResult->fetch_assoc();

$orderResult->free();
$stmtOrder->close();

if (!$order) {
    header('Location: /admin/orders/');
    exit;
}

/*
 * Các trạng thái được phép chuyển tiếp.
 */
$allowedTransitions = [
    'Pending' => [
        'Confirmed',
        'Cancelled'
    ],
    'Confirmed' => [
        'Shipping',
        'Cancelled'
    ],
    'Shipping' => [
        'Completed',
        'Cancelled'
    ],
    'Completed' => [],
    'Cancelled' => []
];

/*
 * Xử lý cập nhật trạng thái.
 */
if ($_SERVER['REQUEST_METHOD'] === 'POST'
    && isset($_POST['update_status'])) {

    $newStatus = $_POST['status'] ?? '';

    try {

        $conn->begin_transaction();

        /*
         * Đọc và khóa đơn hàng.
         * Trạng thái phải được kiểm tra lại trong transaction.
         */
        $sqlLockOrder = "
            SELECT Status, ShipperID
            FROM orders
            WHERE OrderID = ?
            FOR UPDATE
        ";

        $stmtLockOrder = $conn->prepare($sqlLockOrder);
        $stmtLockOrder->bind_param('i', $orderID);
        $stmtLockOrder->execute();

        $lockResult = $stmtLockOrder->get_result();
        $lockedOrder = $lockResult->fetch_assoc();

        $lockResult->free();
        $stmtLockOrder->close();

        if (!$lockedOrder) {
            throw new Exception(
                'Không tìm thấy đơn hàng.'
            );
        }

        $currentStatus = $lockedOrder['Status'];

        $allowedStatuses =
            $allowedTransitions[$currentStatus] ?? [];

        if (!in_array(
            $newStatus,
            $allowedStatuses,
            true
        )) {
            throw new Exception(
                'Không thể chuyển sang trạng thái đã chọn.'
            );
        }

        $shipperID = $lockedOrder['ShipperID'];

        // Chỉ thay đơn vị giao hàng khi xác nhận hoặc bắt đầu giao đơn.
        if (in_array($newStatus, ['Confirmed', 'Shipping'], true)) {
            $submittedShipper = $_POST['shipper_id'] ?? ($shipperID ?? '');
            $shipperID = $submittedShipper === '' ? null : filter_var(
                $submittedShipper,
                FILTER_VALIDATE_INT,
                ['options' => ['min_range' => 1]]
            );

            if ($shipperID === false) {
                throw new Exception('Đơn vị giao hàng không hợp lệ.');
            }

            if ($newStatus === 'Shipping' && $shipperID === null) {
                throw new Exception('Vui lòng chọn đơn vị giao hàng trước khi chuyển sang Đang giao.');
            }

            if ($shipperID !== null) {
                $stmtShipper = $conn->prepare(
                    'SELECT ShipperID FROM shippers WHERE ShipperID = ? FOR SHARE'
                );
                $stmtShipper->bind_param('i', $shipperID);
                $stmtShipper->execute();
                $shipperExists = $stmtShipper->get_result()->fetch_assoc();
                $stmtShipper->close();

                if (!$shipperExists) {
                    throw new Exception('Đơn vị giao hàng không còn tồn tại. Vui lòng chọn lại.');
                }
            }
        }

        /*
         * Nếu hủy đơn hàng, hoàn lại tồn kho
         * theo số lượng đã lưu trong orderdetail.
         */
        if ($newStatus === 'Cancelled') {

            $sqlItems = "
                SELECT
                    ProductID,
                    Quantity
                FROM orderdetail
                WHERE OrderID = ?
            ";

            $stmtItems = $conn->prepare($sqlItems);
            $stmtItems->bind_param('i', $orderID);
            $stmtItems->execute();

            $itemsResult = $stmtItems->get_result();

            $orderItems = [];

            while ($item = $itemsResult->fetch_assoc()) {
                $orderItems[] = $item;
            }

            $itemsResult->free();
            $stmtItems->close();

            $sqlRestoreStock = "
                UPDATE products
                SET StockQuantity =
                    StockQuantity + ?
                WHERE ProductID = ?
            ";

            $stmtRestoreStock =
                $conn->prepare($sqlRestoreStock);

            foreach ($orderItems as $item) {

                $quantity =
                    (int) $item['Quantity'];

                $productID =
                    (int) $item['ProductID'];

                $stmtRestoreStock->bind_param(
                    'ii',
                    $quantity,
                    $productID
                );

                $stmtRestoreStock->execute();

                if ($stmtRestoreStock->affected_rows !== 1) {
                    throw new Exception(
                        'Không thể hoàn lại tồn kho.'
                    );
                }
            }

            $stmtRestoreStock->close();
        }

        /*
         * Cập nhật trạng thái đơn hàng.
         */
        $sqlUpdate = "
            UPDATE orders
            SET Status = ?, ShipperID = ?
            WHERE OrderID = ?
        ";

        $stmtUpdate = $conn->prepare($sqlUpdate);
        $stmtUpdate->bind_param(
            'sii',
            $newStatus,
            $shipperID,
            $orderID
        );
        $stmtUpdate->execute();

        if ($stmtUpdate->affected_rows !== 1) {
            throw new Exception(
                'Không thể cập nhật trạng thái đơn hàng.'
            );
        }

        $stmtUpdate->close();

        $conn->commit();
        $_SESSION['admin_notice'] = 'Đã cập nhật trạng thái đơn hàng.';

        header(
            'Location: /admin/orders/detail.php?id='
            . $orderID
        );
        exit;

    } catch (Throwable $e) {

        $conn->rollback();

        $errorMessage = $e->getMessage();
    }
}

/*
 * Sau POST, đọc lại thông tin đơn hàng
 * để giao diện luôn phản ánh dữ liệu hiện tại.
 */
$stmtOrder = $conn->prepare($sqlOrder);
$stmtOrder->bind_param('i', $orderID);
$stmtOrder->execute();

$orderResult = $stmtOrder->get_result();
$order = $orderResult->fetch_assoc();

$orderResult->free();
$stmtOrder->close();

/*
 * Đọc chi tiết sản phẩm trong đơn hàng.
 */
$sqlDetail = "
    SELECT
        od.Quantity,
        od.UnitPrice,
        p.ProductCode,
        p.ProductName
    FROM
        orderdetail AS od,
        products AS p
    WHERE
        od.ProductID = p.ProductID
        AND od.OrderID = ?
    ORDER BY
        od.OrderDetailID
";

$stmtDetail = $conn->prepare($sqlDetail);
$stmtDetail->bind_param('i', $orderID);
$stmtDetail->execute();

$detailResult = $stmtDetail->get_result();

$shipperResult = $conn->query('SELECT ShipperID, ShipperName, Phone FROM shippers ORDER BY ShipperName');
$shippers = $shipperResult->fetch_all(MYSQLI_ASSOC);
$shipperResult->free();
$selectedShipper = $order['ShipperID'] ?? '';
if (isset($errorMessage) && isset($_POST['shipper_id']) && is_scalar($_POST['shipper_id'])) {
    $selectedShipper = (string) $_POST['shipper_id'];
}

require_once '/var/www/src/includes/admin/header.php';
require_once '/var/www/src/includes/admin/navbar.php';

?>

<?php
$statusOptions = [
    'Pending' => ['Chờ xác nhận', 'bg-warning'],
    'Confirmed' => ['Đã xác nhận', 'bg-primary'],
    'Shipping' => ['Đang giao', 'bg-info'],
    'Completed' => ['Hoàn tất', 'bg-success'],
    'Cancelled' => ['Đã hủy', 'bg-danger'],
];
[$statusLabel, $statusClass] = $statusOptions[$order['Status']] ?? [$order['Status'], 'bg-secondary'];
$nextStatuses = $allowedTransitions[$order['Status']] ?? [];
?>
<main class="container admin-content" id="admin-main" tabindex="-1">
    <a href="/admin/orders/" class="admin-back-link"><i class="fa-solid fa-arrow-left me-2" aria-hidden="true"></i>Quay lại đơn hàng</a>
    <div class="d-flex justify-content-between align-items-center admin-page-heading">
        <h1>Đơn hàng #<?= (int) $order['OrderID'] ?></h1>
        <span class="badge <?= $statusClass ?>"><?= htmlspecialchars($statusLabel) ?></span>
    </div>
    <?php if (!empty($errorMessage)): ?>
        <div class="alert alert-danger" role="alert"><?= htmlspecialchars($errorMessage) ?></div>
    <?php endif; ?>

    <div class="row g-4 mb-4">
        <div class="col-lg-6">
            <section class="card h-100">
                <h2 class="card-header">Thông tin đơn hàng</h2>
                <div class="card-body">
                    <dl class="admin-order-facts">
                        <div><dt>Mã đơn</dt><dd>#<?= (int) $order['OrderID'] ?></dd></div>
                        <div><dt>Ngày đặt</dt><dd><?= (new DateTimeImmutable($order['OrderDate']))->format('d/m/Y H:i') ?></dd></div>
                        <div><dt>Tổng tiền</dt><dd class="fw-bold text-primary"><?= number_format((float) $order['TotalAmount'], 0, ',', '.') ?> đ</dd></div>
                        <div><dt>Đơn vị giao hàng</dt><dd><?= htmlspecialchars($order['ShipperName'] ?? 'Chưa phân công') ?></dd></div>
                        <?php if (!empty($order['ShipperPhone'])): ?>
                            <div><dt>Điện thoại giao hàng</dt><dd><?= htmlspecialchars($order['ShipperPhone']) ?></dd></div>
                        <?php endif; ?>
                    </dl>
                    <?php if ($nextStatuses): ?>
                        <form method="post" class="mt-4">
                            <label for="status" class="form-label">Chuyển trạng thái</label>
                            <select name="status" id="status" class="form-select mb-3" required>
                                <option value="">Chọn trạng thái tiếp theo</option>
                                <?php foreach ($nextStatuses as $status): ?>
                                    <option value="<?= htmlspecialchars($status) ?>" <?= ($_POST['status'] ?? '') === $status ? 'selected' : '' ?>><?= htmlspecialchars($statusOptions[$status][0] ?? $status) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <?php if (in_array($order['Status'], ['Pending', 'Confirmed'], true)): ?>
                                <div class="mb-3">
                                    <label for="shipper_id" class="form-label">Đơn vị giao hàng</label>
                                    <select name="shipper_id" id="shipper_id" class="form-select" aria-describedby="shipper-help">
                                        <option value="">Chọn đơn vị giao hàng</option>
                                        <?php foreach ($shippers as $shipper): ?>
                                            <option value="<?= (int) $shipper['ShipperID'] ?>" <?= (string) $selectedShipper === (string) $shipper['ShipperID'] ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($shipper['ShipperName'] . (!empty($shipper['Phone']) ? ' — ' . $shipper['Phone'] : '')) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <p id="shipper-help" class="form-text mb-0">Có thể chọn khi xác nhận đơn. Bắt buộc chọn khi chuyển sang Đang giao.</p>
                                    <?php if (!$shippers): ?>
                                        <p class="text-warning mt-2 mb-0">Chưa có đơn vị giao hàng. <a href="/admin/shippers/create.php">Thêm đơn vị giao hàng</a> trước khi giao đơn.</p>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                            <button type="submit" name="update_status" class="btn btn-primary">
                                <i class="fa-solid fa-check me-2" aria-hidden="true"></i>Cập nhật trạng thái
                            </button>
                        </form>
                    <?php else: ?>
                        <p class="alert alert-secondary mt-4 mb-0" role="status">Đơn hàng đã ở trạng thái kết thúc.</p>
                    <?php endif; ?>
                </div>
            </section>
        </div>
        <div class="col-lg-6">
            <section class="card h-100">
                <h2 class="card-header">Thông tin khách hàng</h2>
                <div class="card-body">
                    <dl class="admin-order-facts">
                        <div><dt>Khách hàng</dt><dd class="fw-semibold"><?= htmlspecialchars($order['CustomerName']) ?></dd></div>
                        <div><dt>Điện thoại</dt><dd><?= htmlspecialchars($order['Phone'] ?? '—') ?></dd></div>
                        <div><dt>Địa chỉ</dt><dd><?= htmlspecialchars($order['Address'] ?? '—') ?></dd></div>
                        <?php foreach (['ContactName' => 'Người liên hệ', 'City' => 'Thành phố', 'PostalCode' => 'Mã bưu chính', 'Country' => 'Quốc gia'] as $field => $label): ?>
                            <?php if (!empty($order[$field])): ?>
                                <div><dt><?= $label ?></dt><dd><?= htmlspecialchars($order[$field]) ?></dd></div>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </dl>
                </div>
            </section>
        </div>
    </div>

    <section class="card">
        <h2 class="card-header">Sản phẩm trong đơn hàng</h2>
        <div class="card-body">
            <div class="table-responsive" tabindex="0" role="region" aria-label="Sản phẩm trong đơn">
                <table class="table align-middle admin-table">
                    <thead>
                        <tr>
                            <th scope="col">Sản phẩm</th>
                            <th scope="col" class="text-end">Đơn giá</th>
                            <th scope="col" class="text-end">Số lượng</th>
                            <th scope="col" class="text-end">Thành tiền</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($item = $detailResult->fetch_assoc()): ?>
                            <tr>
                                <td>
                                    <strong><?= htmlspecialchars($item['ProductName']) ?></strong>
                                    <div class="small text-muted mt-1"><?= htmlspecialchars($item['ProductCode']) ?></div>
                                </td>
                                <td class="text-end"><?= number_format((float) $item['UnitPrice'], 0, ',', '.') ?> đ</td>
                                <td class="text-end"><?= (int) $item['Quantity'] ?></td>
                                <td class="text-end fw-semibold"><?= number_format((float) $item['UnitPrice'] * (int) $item['Quantity'], 0, ',', '.') ?> đ</td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                    <tfoot>
                        <tr>
                            <th colspan="3" class="text-end">Tổng cộng</th>
                            <th class="text-end"><?= number_format((float) $order['TotalAmount'], 0, ',', '.') ?> đ</th>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </section>
</main>

<script>
(() => {
    const status = document.getElementById('status');
    const shipper = document.getElementById('shipper_id');
    if (!status || !shipper) return;

    function updateShipperField() {
        shipper.required = status.value === 'Shipping';
        if (!shipper.required) {
            shipper.classList.remove('is-invalid');
            shipper.removeAttribute('aria-invalid');
            const feedback = document.getElementById(shipper.dataset.feedback);
            if (feedback) feedback.hidden = true;
        }
    }

    status.addEventListener('change', updateShipperField);
    updateShipperField();
})();
</script>

<?php
$detailResult->free();
$stmtDetail->close();
require_once '/var/www/src/includes/admin/footer.php';
$conn->close();
