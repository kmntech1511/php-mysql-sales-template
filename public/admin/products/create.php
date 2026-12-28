<?php

$pageTitle = 'Thêm sản phẩm';

require_once '/var/www/src/config/session.php';
require_once '/var/www/src/config/database.php';
requireBackOfficeAccess($conn);
require_once '/var/www/src/includes/admin/product-images.php';

function getNextProductCode(mysqli $conn): string
{
    $result = $conn->query("
        SELECT COALESCE(MAX(CAST(SUBSTRING(ProductCode, 3) AS UNSIGNED)), 0) AS LastNumber
        FROM products
        WHERE ProductCode REGEXP '^SP[0-9]+$'
    ");
    $lastNumber = (int) $result->fetch_assoc()['LastNumber'];
    $result->free();

    return 'SP' . str_pad($lastNumber + 1, 3, '0', STR_PAD_LEFT);
}

$error = '';
$imageDirectory = productImageDirectory();
$libraryImages = listProductLibraryImages($imageDirectory);
$unitOptions = ['Chiếc', 'Cái', 'Bộ'];
$nextProductCode = getNextProductCode($conn);
$categories = $conn->query('SELECT CategoryID, CategoryName FROM categories ORDER BY CategoryName');
$suppliers = $conn->query('SELECT SupplierID, SupplierName FROM suppliers ORDER BY SupplierName');
$priceInput = '0';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $productName = trim($_POST['product_name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $unit = trim($_POST['unit'] ?? '');
    $priceInput = is_string($_POST['price'] ?? null) ? $_POST['price'] : '';
    $price = parseProductPrice($priceInput);
    $stockQuantity = (int) ($_POST['stock_quantity'] ?? 0);
    $categoryID = (int) ($_POST['category_id'] ?? 0);
    $supplierID = (int) ($_POST['supplier_id'] ?? 0);
    $isActive = isset($_POST['is_active']) ? 1 : 0;
    $movedFiles = [];
    $transactionStarted = false;

    try {
        $preparedImages = [];
        $existingImages = validateExistingProductImages($_POST['existing_images'] ?? [], $imageDirectory);
        foreach ($existingImages as $imageName) {
            $preparedImages[] = [
                'file_name' => $imageName,
                'is_new' => false,
            ];
        }

        if ($productName === '') {
            throw new Exception('Tên sản phẩm không được để trống.');
        }
        if ($price === null) {
            throw new Exception('Giá sản phẩm không hợp lệ.');
        }
        if ($stockQuantity < 0) {
            throw new Exception('Số lượng tồn kho không hợp lệ.');
        }
        if ($categoryID <= 0) {
            throw new Exception('Vui lòng chọn danh mục.');
        }
        if ($supplierID <= 0) {
            throw new Exception('Vui lòng chọn nhà cung cấp.');
        }

        $files = $_FILES['product_images'] ?? null;
        if (isset($files['name']) && is_array($files['name'])) {
            $fileInfo = new finfo(FILEINFO_MIME_TYPE);
            $extensions = [
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
                'image/webp' => 'webp',
            ];

            foreach (array_keys($files['name']) as $index) {
                if ($files['error'][$index] === UPLOAD_ERR_NO_FILE) {
                    continue;
                }
                if ($files['error'][$index] !== UPLOAD_ERR_OK) {
                    throw new Exception('Có file ảnh upload không thành công.');
                }
                if ($files['size'][$index] > 2 * 1024 * 1024) {
                    throw new Exception('Mỗi file ảnh không được vượt quá 2 MB.');
                }

                $temporaryFile = $files['tmp_name'][$index];
                $mimeType = $fileInfo->file($temporaryFile);
                if (!isset($extensions[$mimeType])) {
                    throw new Exception('Chỉ cho phép file JPG, PNG hoặc WebP.');
                }

                $existingFile = findProductImageByHash($temporaryFile, $imageDirectory);
                $fileName = $existingFile ?? ('product-' . bin2hex(random_bytes(8)) . '.' . $extensions[$mimeType]);

                $preparedImages[] = [
                    'tmp_name' => $temporaryFile,
                    'file_name' => $fileName,
                    'is_new' => $existingFile === null,
                ];
            }
        }

        if (!$preparedImages) {
            throw new Exception('Vui lòng chọn ít nhất một ảnh từ thư viện hoặc upload ảnh mới.');
        }
        if (count($preparedImages) > 4) {
            throw new Exception('Chỉ được chọn tối đa 4 ảnh.');
        }

        $conn->begin_transaction();
        $transactionStarted = true;
        $productCode = getNextProductCode($conn);

        $stmt = $conn->prepare("
            INSERT INTO products (
                ProductCode, ProductName, Description, Unit, Price,
                StockQuantity, IsActive, SupplierID, CategoryID
            )
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->bind_param(
            'sssssiiii',
            $productCode,
            $productName,
            $description,
            $unit,
            $price,
            $stockQuantity,
            $isActive,
            $supplierID,
            $categoryID
        );
        $stmt->execute();
        $productID = $conn->insert_id;
        $stmt->close();

        $stmtImage = $conn->prepare("
            INSERT INTO product_images (ProductID, ImageFile, AltText, IsPrimary, SortOrder)
            VALUES (?, ?, ?, ?, ?)
        ");
        foreach ($preparedImages as $index => $image) {
            $imageFile = $image['file_name'];
            if ($image['is_new']) {
                $destination = $imageDirectory . '/' . $imageFile;
                if (!move_uploaded_file($image['tmp_name'], $destination)) {
                    throw new Exception('Không thể lưu một trong các file ảnh.');
                }
                $movedFiles[] = $destination;
            }

            $sortOrder = $index + 1;
            $isPrimary = $index === 0 ? 1 : 0;
            $altText = $productName . ($isPrimary === 1 ? ' - ảnh chính' : ' - ảnh ' . $sortOrder);

            $stmtImage->bind_param('issii', $productID, $imageFile, $altText, $isPrimary, $sortOrder);
            $stmtImage->execute();
        }
        $stmtImage->close();

        $conn->commit();
        $_SESSION['admin_notice'] = 'Đã thêm sản phẩm thành công.';
                header('Location: /admin/products/');
        exit;
    } catch (Throwable $errorDuringSave) {
        if ($transactionStarted) {
            try {
                $conn->rollback();
            } catch (Throwable $rollbackError) {
                error_log($rollbackError->getMessage());
            }
        }

        foreach ($movedFiles as $filePath) {
            if (is_file($filePath)) {
                unlink($filePath);
            }
        }
        $error = $errorDuringSave->getMessage();
    }
}

require_once '/var/www/src/includes/admin/header.php';
require_once '/var/www/src/includes/admin/navbar.php';
?>

<div class="container admin-content admin-editor" id="admin-main" role="main" tabindex="-1">
    <a href="/admin/products/" class="admin-back-link"><i class="fa-solid fa-arrow-left me-2" aria-hidden="true"></i>Quay lại danh sách</a>
    <h1 class="mb-4">Thêm sản phẩm</h1>

    <?php if ($error !== ''): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="post" enctype="multipart/form-data" class="admin-form-panel">
        <fieldset>
            <legend>Thông tin sản phẩm</legend>

            <div class="row">
                <div class="col-md-4 mb-3">
                    <label for="productCode" class="form-label">Mã sản phẩm</label>
                    <input type="text" class="form-control" id="productCode" name="product_code"
                           value="<?= htmlspecialchars($nextProductCode) ?>" readonly>
                    <div class="form-text">Mã được tự động tạo khi lưu sản phẩm.</div>
                </div>
                <div class="col-md-8 mb-3">
                    <label for="productName" class="form-label">Tên sản phẩm</label>
                    <input type="text" class="form-control" id="productName" name="product_name"
                           value="<?= htmlspecialchars($_POST['product_name'] ?? '') ?>" required>
                </div>
            </div>

            <div class="mb-3">
                <label for="description" class="form-label">Mô tả</label>
                <textarea class="form-control" id="description" name="description"
                          rows="3"><?= htmlspecialchars($_POST['description'] ?? '') ?></textarea>
            </div>

            <div class="row">
                <div class="col-md-4 mb-3">
                    <label for="unit" class="form-label">Đơn vị tính</label>
                    <select class="form-select" id="unit" name="unit">
                        <option value="">-- Chọn đơn vị --</option>
                        <?php foreach ($unitOptions as $option): ?>
                            <option value="<?= htmlspecialchars($option) ?>"
                                    <?= ($_POST['unit'] ?? '') === $option ? 'selected' : '' ?>>
                                <?= htmlspecialchars($option) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4 mb-3">
                    <label for="price" class="form-label">Giá</label>
                    <input type="text" inputmode="decimal" class="form-control" id="price" name="price"
                           value="<?= htmlspecialchars($priceInput) ?>" data-product-price required>
                </div>
                <div class="col-md-4 mb-3">
                    <label for="stockQuantity" class="form-label">Tồn kho</label>
                    <input type="number" class="form-control" id="stockQuantity" name="stock_quantity" min="0"
                           value="<?= htmlspecialchars($_POST['stock_quantity'] ?? '0') ?>" required>
                </div>
            </div>

            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="categoryID" class="form-label">Danh mục</label>
                    <select class="form-select" id="categoryID" name="category_id" required>
                        <option value="">-- Chọn danh mục --</option>
                        <?php while ($category = $categories->fetch_assoc()): ?>
                            <option value="<?= $category['CategoryID'] ?>"
                                    <?= ($_POST['category_id'] ?? '') == $category['CategoryID'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($category['CategoryName']) ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="col-md-6 mb-3">
                    <label for="supplierID" class="form-label">Nhà cung cấp</label>
                    <select class="form-select" id="supplierID" name="supplier_id" required>
                        <option value="">-- Chọn nhà cung cấp --</option>
                        <?php while ($supplier = $suppliers->fetch_assoc()): ?>
                            <option value="<?= $supplier['SupplierID'] ?>"
                                    <?= ($_POST['supplier_id'] ?? '') == $supplier['SupplierID'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($supplier['SupplierName']) ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
            </div>

        </fieldset>
        <fieldset>
            <legend>Hình ảnh và hiển thị</legend>
            <div class="mb-3">
                <label for="productImages" class="form-label">Hình ảnh sản phẩm</label>
                <input type="file" class="form-control" id="productImages" name="product_images[]"
                       accept="image/jpeg,image/png,image/webp" multiple>
                <div class="form-text">
                    Có thể chọn ảnh mới hoặc ảnh đã lưu, tối đa 4 ảnh. Ảnh đầu tiên là ảnh chính.
                </div>
            </div>

            <div class="mb-4">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <label class="form-label mb-0">Hoặc chọn từ ảnh đã lưu</label>
                    <input type="search" class="form-control form-control-sm w-auto"
                           id="librarySearch" placeholder="Tìm ảnh...">
                </div>

                <div class="row g-2" id="imageLibrary">
                    <?php foreach ($libraryImages as $image): ?>
                        <div class="col-6 col-md-3 library-image-item"
                             data-image-name="<?= htmlspecialchars(strtolower($image)) ?>">
                            <label class="library-image-card d-block position-relative">
                                <input type="checkbox" class="form-check-input position-absolute top-0 end-0 m-2"
                                       name="existing_images[]" value="<?= htmlspecialchars($image) ?>">
                                <img class="img-fluid rounded w-100"
                                     style="height: 130px; object-fit: contain; background: #f8fafc;"
                                     src="/uploads/products/<?= rawurlencode($image) ?>"
                                     alt="<?= htmlspecialchars($image) ?>">
                                <small class="d-block text-truncate mt-1"><?= htmlspecialchars($image) ?></small>
                            </label>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="form-check mb-3">
                <?php $isActiveChecked = isset($_POST['is_active']) || $_SERVER['REQUEST_METHOD'] !== 'POST'; ?>
                <input type="checkbox" class="form-check-input" id="isActive" name="is_active"
                       value="1" <?= $isActiveChecked ? 'checked' : '' ?>>
                <label class="form-check-label" for="isActive">Đang kinh doanh</label>
            </div>

        </fieldset>
        <div class="admin-form-actions">
            <button type="submit" class="btn btn-primary">Lưu</button>
            <a href="/admin/products/" class="btn btn-outline-secondary">Hủy</a>
        </div>
    </form>
</div>

<script>
    document.getElementById('librarySearch')?.addEventListener('input', function () {
        const query = this.value.toLowerCase();

        document.querySelectorAll('.library-image-item').forEach(item => {
            item.classList.toggle('d-none', !item.dataset.imageName.includes(query));
        });
    });

    document.querySelectorAll('.library-image-card input').forEach(input => {
        input.addEventListener('change', () => {
            input.closest('.library-image-card').classList.toggle('border-primary', input.checked);
        });
    });
</script>

<?php
require_once '/var/www/src/includes/admin/footer.php';
$conn->close();
