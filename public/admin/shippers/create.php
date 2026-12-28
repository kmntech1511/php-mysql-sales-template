<?php

$pageTitle = 'Thêm người giao hàng';

require_once '/var/www/src/config/session.php';
require_once '/var/www/src/config/database.php';
requireBackOfficeAccess($conn);

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $shipperName = trim($_POST['shipper_name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');

    if ($shipperName === '') {
        $error = 'Tên công ty giao hàng không được để trống.';
    } else {
        $sql = "
            INSERT INTO shippers (ShipperName, Phone)
            VALUES (?, ?)
        ";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param('ss', $shipperName, $phone);

        if ($stmt->execute()) {
            $_SESSION['admin_notice'] = 'Đã thêm đơn vị giao hàng thành công.';
            header('Location: /admin/shippers/');
            exit;
        } else {
            $error = 'Không thể thêm người giao hàng.';
        }

        $stmt->close();
    }
}

require_once '/var/www/src/includes/admin/header.php';
require_once '/var/www/src/includes/admin/navbar.php';

?>

<div class="container admin-content admin-editor" id="admin-main" role="main" tabindex="-1">
    <a href="/admin/shippers/" class="admin-back-link"><i class="fa-solid fa-arrow-left me-2" aria-hidden="true"></i>Quay lại danh sách</a>
    <h1 class="mb-4">Thêm người giao hàng</h1>

    <?php if ($error !== ''): ?>
        <div class="alert alert-danger">
            <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <form method="post" class="admin-form-panel">
        <div class="mb-3">
            <label for="shipper_name" class="form-label">Tên công ty giao hàng</label>
            <input
                type="text"
                class="form-control"
                id="shipper_name"
                name="shipper_name"
                value="<?= htmlspecialchars($_POST['shipper_name'] ?? '') ?>"
                required
            >
        </div>

        <div class="mb-3">
            <label for="phone" class="form-label">Số điện thoại</label>
            <input
                type="text"
                class="form-control"
                id="phone"
                name="phone"
                value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>"
            >
        </div>

        <div class="admin-form-actions">
            <button type="submit" class="btn btn-primary">Lưu</button>
            <a href="/admin/shippers/" class="btn btn-outline-secondary">Hủy</a>
        </div>
    </form>
</div>

<?php

require_once '/var/www/src/includes/admin/footer.php';

$conn->close();
?>
