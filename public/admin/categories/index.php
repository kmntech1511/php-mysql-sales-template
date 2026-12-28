<?php

$pageTitle = 'Quản lý danh mục';

require_once '/var/www/src/config/session.php';
require_once '/var/www/src/config/database.php';
requireBackOfficeAccess($conn);

$sql = "
    SELECT
        CategoryID,
        CategoryName,
        Description
    FROM categories
    ORDER BY CategoryID
";

$result = $conn->query($sql);

require_once '/var/www/src/includes/admin/header.php';
require_once '/var/www/src/includes/admin/navbar.php';

?>

<div class="container admin-content" id="admin-main" role="main" tabindex="-1">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 admin-page-heading">
        <h1 class="mb-0">Quản lý danh mục</h1>
        <a href="/admin/categories/create.php" class="btn btn-primary"><i class="fa-solid fa-plus me-2" aria-hidden="true"></i>Thêm danh mục</a>
    </div>

    <div class="admin-local-search">
        <label for="admin-table-search" class="form-label">Tìm danh mục</label>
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
                    <th>Tên danh mục</th>
                    <th>Mô tả</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($result->num_rows === 0): ?>
                    <tr data-initial-empty><td colspan="4" class="text-center text-muted py-4">Chưa có danh mục. Bạn có thể thêm mới bằng nút phía trên.</td></tr>
                <?php endif; ?>
                <?php while ($category = $result->fetch_assoc()): ?>
                    <tr data-search-row>
                        <td><?= $category['CategoryID'] ?></td>
                        <td><?= htmlspecialchars($category['CategoryName']) ?></td>
                        <td class="text-wrap text-break"><?= htmlspecialchars($category['Description'] ?? '') ?></td>
                        <td>
                            <a href="/admin/categories/edit.php?id=<?= $category['CategoryID'] ?>" class="btn btn-sm btn-warning">
                                <i class="fa-regular fa-pen-to-square" aria-hidden="true"></i>
                                <span class="visually-hidden">Sửa</span>
                            </a>
                            <form
                                action="/admin/categories/delete.php"
                                method="post"
                                class="d-inline"
                                data-confirm="Bạn có chắc muốn xóa danh mục này?"
                            >
                                <input type="hidden" name="id" value="<?= $category['CategoryID'] ?>">
                                <button type="submit" class="btn btn-sm btn-danger">
                                    <i class="fa-regular fa-trash-can" aria-hidden="true"></i>
                                    <span class="visually-hidden">Xóa</span>
                                </button>
                            </form>
                        </td>
                    </tr>
                <?php endwhile; ?>
                <tr data-search-empty hidden><td colspan="4" class="text-center text-muted">Không có danh mục phù hợp.</td></tr>
            </tbody>
        </table>
    </div>
</div>

<?php

require_once '/var/www/src/includes/admin/footer.php';

$conn->close();
