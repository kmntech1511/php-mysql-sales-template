<?php
$pageTitle = 'Quản lý sản phẩm';
require_once '/var/www/src/config/session.php';
require_once '/var/www/src/config/database.php';
requireBackOfficeAccess($conn);

$keyword = trim((string) filter_input(INPUT_GET, 'keyword'));
$categoryID = (int) filter_input(INPUT_GET, 'category', FILTER_VALIDATE_INT);
$stockFilter = (string) filter_input(INPUT_GET, 'stock');
$categories = $conn->query('SELECT CategoryID, CategoryName FROM categories ORDER BY CategoryName')->fetch_all(MYSQLI_ASSOC);

$sql = "
    SELECT
        p.ProductID,
        p.ProductCode,
        p.ProductName,
        p.Unit,
        p.Price,
        p.StockQuantity,
        p.IsActive,
        c.CategoryName,
        s.SupplierName,
        pi.ImageFile,
        pi.AltText
    FROM products AS p
    LEFT JOIN categories AS c ON p.CategoryID = c.CategoryID
    LEFT JOIN suppliers AS s ON p.SupplierID = s.SupplierID
    LEFT JOIN product_images AS pi ON p.ProductID = pi.ProductID AND pi.IsPrimary = 1
    WHERE 1 = 1
";
$params = [];
if ($keyword !== '') {
    $sql .= ' AND (LOCATE(?, p.ProductName) > 0 OR LOCATE(?, p.ProductCode) > 0)';
    $params[] = $keyword;
    $params[] = $keyword;
}
if ($categoryID > 0) {
    $sql .= ' AND p.CategoryID = ?';
    $params[] = $categoryID;
}
$sql .= match ($stockFilter) {
    'in' => ' AND p.StockQuantity > 0',
    'out' => ' AND p.StockQuantity = 0',
    default => '',
};
$sql .= ' ORDER BY p.ProductID';
$result = $conn->execute_query($sql, $params);
$hasFilters = $keyword !== '' || $categoryID > 0 || in_array($stockFilter, ['in', 'out'], true);

require_once '/var/www/src/includes/admin/header.php';
require_once '/var/www/src/includes/admin/navbar.php';
?>

<div class="container admin-content" id="admin-main" role="main" tabindex="-1">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 admin-page-heading">
        <h1 class="mb-0">Quản lý sản phẩm</h1>
        <a href="/admin/products/create.php" class="btn btn-primary"><i class="fa-solid fa-plus me-2" aria-hidden="true"></i>Thêm sản phẩm</a>
    </div>

    <form method="get" action="/admin/products/" class="row g-3 align-items-end mb-3 admin-filter">
        <div class="col-sm-6 col-xl-3">
            <label for="product-keyword" class="form-label">Tìm sản phẩm</label>
            <input type="search" name="keyword" id="product-keyword" class="form-control"
                   value="<?= htmlspecialchars($keyword) ?>" placeholder="Tên hoặc mã sản phẩm">
        </div>
        <div class="col-sm-6 col-xl-3">
            <label for="product-category" class="form-label">Danh mục</label>
            <select name="category" id="product-category" class="form-select">
                <option value="">Tất cả danh mục</option>
                <?php foreach ($categories as $category): ?>
                    <?php $optionID = (int) $category['CategoryID']; ?>
                    <option value="<?= $optionID ?>" <?= $categoryID === $optionID ? 'selected' : '' ?>>
                        <?= htmlspecialchars($category['CategoryName']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-sm-6 col-xl-3">
            <label for="product-stock" class="form-label">Tồn kho</label>
            <select name="stock" id="product-stock" class="form-select">
                <option value="">Tất cả</option>
                <option value="in" <?= $stockFilter === 'in' ? 'selected' : '' ?>>Còn hàng</option>
                <option value="out" <?= $stockFilter === 'out' ? 'selected' : '' ?>>Hết hàng</option>
            </select>
        </div>
        <div class="col-sm-auto d-flex flex-wrap gap-2">
            <button type="submit" class="btn btn-primary">Lọc sản phẩm</button>
            <?php if ($hasFilters): ?>
                <a href="/admin/products/" class="btn btn-outline-secondary">Xóa bộ lọc</a>
            <?php endif; ?>
        </div>
    </form>

    <div class="table-responsive" tabindex="0" role="region" aria-label="Bảng dữ liệu">
        <table class="table table-hover align-middle admin-table">
            <thead class="table-dark">
                <tr>
                    <th>Sản phẩm</th>
                    <th>Danh mục</th>
                    <th>Nhà cung cấp</th>
                    <th class="text-end">Giá</th>
                    <th class="text-end">Tồn kho</th>
                    <th>Trạng thái</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody>
            <?php if ($result->num_rows === 0): ?>
                <tr>
                    <td colspan="7" class="text-center text-muted py-4">
                        <?= $hasFilters ? 'Không tìm thấy sản phẩm phù hợp.' : 'Chưa có sản phẩm.' ?>
                    </td>
                </tr>
            <?php endif; ?>
            <?php while ($product = $result->fetch_assoc()): ?>
                <?php
                $imageFile = $product['ImageFile'] ?? '';
                $altText = $product['AltText'] ?? $product['ProductName'];
                ?>
                <tr>
                    <td>
                        <div class="admin-product-cell">
                            <?php if ($imageFile): ?>
                                <img src="/uploads/products/<?= htmlspecialchars($imageFile) ?>" alt="<?= htmlspecialchars($altText) ?>"
                                     class="admin-product-image" width="56" height="56" loading="lazy">
                            <?php else: ?>
                                <span class="admin-product-image d-grid align-items-center text-center text-muted"><i class="fa-regular fa-image" aria-label="Chưa có ảnh"></i></span>
                            <?php endif; ?>
                            <div>
                                <a href="/admin/products/edit.php?id=<?= (int) $product['ProductID'] ?>"><?= htmlspecialchars($product['ProductName']) ?></a>
                                <small><?= htmlspecialchars($product['ProductCode']) ?> · <?= htmlspecialchars($product['Unit'] ?? '') ?></small>
                            </div>
                        </div>
                    </td>
                    <td><?= htmlspecialchars($product['CategoryName'] ?? '') ?></td>
                    <td><?= htmlspecialchars($product['SupplierName'] ?? '') ?></td>
                    <td class="text-end"><?= number_format((float) $product['Price'], 0, ',', '.') ?> đ</td>
                    <td class="text-end"><?= (int) $product['StockQuantity'] ?></td>
                    <td>
                        <?php if ((int) $product['IsActive'] === 1): ?>
                            <span class="badge bg-success">Đang bán</span>
                        <?php else: ?>
                            <span class="badge bg-secondary">Ngừng bán</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <a href="/admin/products/edit.php?id=<?= $product['ProductID'] ?>" class="btn btn-sm btn-warning">
                            <i class="fa-regular fa-pen-to-square" aria-hidden="true"></i>
                            <span class="visually-hidden">Sửa</span>
                        </a>
                        <form action="/admin/products/delete.php" method="post" class="d-inline"
                              data-confirm="Bạn có chắc muốn xóa sản phẩm này?">
                            <input type="hidden" name="id" value="<?= $product['ProductID'] ?>">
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
