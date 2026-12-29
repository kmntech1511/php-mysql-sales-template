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

<div class="container admin-content" id="admin-main" role="main" tabindex="-1">
    <div class="d-flex justify-content-between align-items-center mb-3 admin-page-heading">
        <h1>Quản lý người giao hàng</h1>
        <a href="/admin/shippers/create.php" class="btn btn-primary">
            <i class="fa-solid fa-plus me-2" aria-hidden="true"></i>Thêm người giao hàng
        </a>
    </div>

    <?php if (($_GET['notice'] ?? '') === 'in_use'): ?>
        <div class="alert alert-warning" role="alert">Không thể xóa đơn vị giao hàng đang được gán cho đơn hàng. Bạn có thể sửa thông tin đơn vị này.</div>
    <?php endif; ?>

    <div class="admin-local-search">
        <label for="admin-table-search" class="form-label">Tìm đơn vị giao hàng</label>
        <div class="admin-search-input">
            <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
            <input type="search" id="admin-table-search" class="form-control" data-table-search
                   aria-controls="admin-list-table" placeholder="Nhập từ khóa để tìm">
        </div>
        <p class="admin-search-result" data-search-result role="status"></p>
    </div>

    <div class="table-responsive" tabindex="0" role="region" aria-label="Bảng dữ liệu">
        <table id="admin-list-table" class="table admin-table table-bordered table-striped">
            <thead class="table-dark">
                <tr>
                    <th>ID</th>
                    <th>Tên công ty giao hàng</th>
                    <th>Số điện thoại</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($result->num_rows === 0): ?>
                    <tr data-initial-empty><td colspan="4" class="text-center text-muted py-4">Chưa có đơn vị giao hàng. Bạn có thể thêm mới bằng nút phía trên.</td></tr>
                <?php endif; ?>
                <?php while ($shipper = $result->fetch_assoc()): ?>
                    <tr data-search-row>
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
                                data-confirm="Bạn có chắc muốn xóa người giao hàng này?"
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
                <tr data-search-empty hidden><td colspan="4" class="text-center text-muted">Không có đơn vị giao hàng phù hợp.</td></tr>
            </tbody>
        </table>
    </div>
</div>

<?php
require_once '/var/www/src/includes/admin/footer.php';
$conn->close();
?>
