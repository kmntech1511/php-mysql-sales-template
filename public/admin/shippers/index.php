<?php
$pageTitle = 'Quản lý người giao hàng';
require_once '/var/www/src/config/session.php';
require_once '/var/www/src/config/database.php';
requireBackOfficeAccess($conn);

$sql = "
    SELECT
        ShipperID,
        ShipperName,
        Phone
    FROM shippers
    ORDER BY ShipperID
";

$result = $conn->query($sql);

require_once '/var/www/src/includes/admin/header.php';
require_once '/var/www/src/includes/admin/navbar.php';
?>

<div class="container mt-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2>Quản lý người giao hàng</h2>
        <a href="/admin/shippers/create.php" class="btn btn-primary">
            <i class="fa-solid fa-plus me-2" aria-hidden="true"></i>Thêm người giao hàng
        </a>
    </div>

    <div class="table-responsive">
        <table class="table table-bordered table-striped">
            <thead class="table-dark">
                <tr>
                    <th>ID</th>
                    <th>Tên công ty giao hàng</th>
                    <th>Số điện thoại</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($shipper = $result->fetch_assoc()): ?>
                    <tr>
                        <td><?= $shipper['ShipperID'] ?></td>
                        <td><?= htmlspecialchars($shipper['ShipperName']) ?></td>
                        <td><?= htmlspecialchars($shipper['Phone'] ?? '') ?></td>
                        <td>
                            <a href="/admin/shippers/edit.php?id=<?= $shipper['ShipperID'] ?>" class="btn btn-sm btn-warning">
                                <i class="fa-regular fa-pen-to-square" aria-hidden="true"></i>
                                <span class="visually-hidden">Sửa</span>
                            </a>
                            <form
                                action="/admin/shippers/delete.php"
                                method="post"
                                class="d-inline"
                                onsubmit="return confirm('Bạn có chắc muốn xóa người giao hàng này?');"
                            >
                                <input type="hidden" name="id" value="<?= $shipper['ShipperID'] ?>">
                                <button type="submit" class="btn btn-sm btn-danger">
                                    <i class="fa-regular fa-trash-can" aria-hidden="true"></i>
                                    <span class="visually-hidden">Xóa</span>
                                </button>
                            </form>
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
?>
