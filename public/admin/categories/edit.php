<?php

$pageTitle = 'Sửa danh mục';

require_once '/var/www/src/config/session.php';
require_once '/var/www/src/config/database.php';
requireBackOfficeAccess($conn);

$error = '';

$categoryID = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($categoryID <= 0) {
    die('Mã danh mục không hợp lệ.');
}

// Đọc dữ liệu hiện tại
$sql = "SELECT CategoryID, CategoryName, Description FROM categories WHERE CategoryID = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param('i', $categoryID);
$stmt->execute();
$result = $stmt->get_result();
$category = $result->fetch_assoc();
$stmt->close();

if (!$category) {
    die('Không tìm thấy danh mục.');
}

// Xử lý Cập nhật khi gửi Form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $categoryName = trim($_POST['category_name'] ?? '');
    $description = trim($_POST['description'] ?? '');

    if ($categoryName === '') {
        $error = 'Tên danh mục không được để trống.';
    } else {
        $sql = "
            UPDATE categories
            SET CategoryName = ?, Description = ?
            WHERE CategoryID = ?
        ";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param('ssi', $categoryName, $description, $categoryID);

        if ($stmt->execute()) {
            $_SESSION['admin_notice'] = 'Đã cập nhật danh mục thành công.';
            header('Location: /admin/categories/');
            exit;
        } else {
            $error = 'Không thể cập nhật danh mục.';
        }

        $stmt->close();
    }
}

require_once '/var/www/src/includes/admin/header.php';
require_once '/var/www/src/includes/admin/navbar.php';

?>

<div class="container admin-content admin-editor" id="admin-main" role="main" tabindex="-1">
    <a href="/admin/categories/" class="admin-back-link"><i class="fa-solid fa-arrow-left me-2" aria-hidden="true"></i>Quay lại danh sách</a>
    <h1 class="mb-4">Sửa danh mục</h1>

    <?php if ($error !== ''): ?>
        <div class="alert alert-danger">
            <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <form method="post" class="admin-form-panel">
        <div class="mb-3">
            <label class="form-label">Mã danh mục</label>
            <input type="text" class="form-control" value="<?= $category['CategoryID'] ?>" disabled>
        </div>

        <div class="mb-3">
            <label for="categoryName" class="form-label">Tên danh mục</label>
            <input
                type="text"
                class="form-control"
                id="categoryName"
                name="category_name"
                value="<?= htmlspecialchars($_POST['category_name'] ?? $category['CategoryName']) ?>"
                required
            >
        </div>

        <div class="mb-3">
            <label for="description" class="form-label">Mô tả</label>
            <textarea
                class="form-control"
                id="description"
                name="description"
                rows="3"
            ><?= htmlspecialchars($_POST['description'] ?? $category['Description'] ?? '') ?></textarea>
        </div>

        <div class="admin-form-actions">
            <button type="submit" class="btn btn-primary">Cập nhật</button>
            <a href="/admin/categories/" class="btn btn-outline-secondary">Hủy</a>
        </div>
    </form>
</div>

<?php
require_once '/var/www/src/includes/admin/footer.php';
$conn->close();