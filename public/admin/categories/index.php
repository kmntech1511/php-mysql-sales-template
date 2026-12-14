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

<div class="container mt-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h2 class="mb-0">Quản lý danh mục</h2>
        <a href="/admin/categories/create.php" class="btn btn-primary"><i class="fa-solid fa-plus me-2" aria-hidden="true"></i>Thêm danh mục</a>
    </div>

    <div class="table-responsive">
        <table class="table table-bordered table-striped">
            <thead class="table-dark">
                <tr>
                    <th>ID</th>
                    <th>Tên danh mục</th>
                    <th>Mô tả</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($category = $result->fetch_assoc()): ?>
                    <tr>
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
                                onsubmit="return confirm('Bạn có chắc muốn xóa danh mục này?');"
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
            </tbody>
        </table>
    </div>
</div>

<?php

require_once '/var/www/src/includes/admin/footer.php';

$conn->close();
