<?php
require_once '/var/www/src/config/session.php';
require_once '/var/www/src/config/database.php';

$pageTitle = 'CellPT | Mua sắm thiết bị điện tử';

$categoryResult = $conn->query("
    SELECT CategoryID, CategoryName
    FROM categories
    ORDER BY CASE LOWER(TRIM(CategoryName))
        WHEN 'laptop' THEN 1
        WHEN 'điện thoại' THEN 2
        WHEN 'đồng hồ' THEN 3
        WHEN 'tai nghe' THEN 4
        WHEN 'tay nghe' THEN 4
        WHEN 'chuột' THEN 5
        WHEN 'bàn phím' THEN 6
        ELSE 7
    END, CategoryName, CategoryID
");

$categories = [];
$categoryProducts = [];

while ($category = $categoryResult->fetch_assoc()) {
    $categoryID = (int) $category['CategoryID'];
    $category['CategoryID'] = $categoryID;
    $categoryName = mb_strtolower($category['CategoryName'], 'UTF-8');
    $category['Icon'] = match (true) {
        str_contains($categoryName, 'điện thoại') => 'fa-mobile-screen-button',
        str_contains($categoryName, 'laptop'), str_contains($categoryName, 'máy tính') => 'fa-laptop',
        str_contains($categoryName, 'đồng hồ') => 'fa-clock',
        str_contains($categoryName, 'tai nghe') => 'fa-headphones',
        str_contains($categoryName, 'chuột') => 'fa-computer-mouse',
        str_contains($categoryName, 'bàn phím') => 'fa-keyboard',
        default => 'fa-box'
    };
    $categories[] = $category;
    $categoryProducts[$categoryID] = [];
}
$categoryResult->free();

$productResult = $conn->query("
    SELECT
        p.ProductID,
        p.ProductCode,
        p.ProductName,
        p.Price,
        p.StockQuantity,
        p.CategoryID,
        c.CategoryName,
        (
            SELECT pi.ImageFile
            FROM product_images pi
            WHERE pi.ProductID = p.ProductID
              ORDER BY pi.IsPrimary DESC, pi.SortOrder, pi.ProductImageID
            LIMIT 1
        ) AS ImageFile
    FROM products p
    INNER JOIN categories c ON c.CategoryID = p.CategoryID
    WHERE p.IsActive = 1
    ORDER BY p.ProductID DESC
");

$hasProducts = $productResult->num_rows > 0;
while ($product = $productResult->fetch_assoc()) {
    $categoryID = (int) $product['CategoryID'];
    $product['ProductID'] = (int) $product['ProductID'];
    $product['StockQuantity'] = (int) $product['StockQuantity'];
    $categoryProducts[$categoryID][] = $product;
}
$productResult->free();

require_once '/var/www/src/includes/frontend/header.php';
require_once '/var/www/src/includes/frontend/navbar.php';
?>

<main class="store-home">
    <section class="store-home-hero">
        <div class="container">
            <div class="store-home-hero-panel">
                <!-- Photo by Lucien Watterlot: https://unsplash.com/photos/0z4yjMbiVeA -->
                <img
                    class="store-home-hero-image"
                    src="/assets/images/cellpt-home-banner.webp"
                    alt=""
                    width="1440"
                    height="647"
                    fetchpriority="high"
                >
                <div class="row align-items-center g-0">
                    <div class="col-lg-7">
                        <div class="store-home-hero-copy">
                            <div class="store-eyebrow mb-3">
                                <i class="fa-solid fa-bolt me-2" aria-hidden="true"></i>Góc công nghệ của bạn
                            </div>
                            <h1>Thiết bị phù hợp<br class="d-none d-md-block"> cho mỗi ngày.</h1>
                            <p>Khám phá điện thoại, laptop và phụ kiện phù hợp với nhu cầu của bạn.</p>

                            <form action="/products.php" method="get" class="store-home-search">
                                <label class="visually-hidden" for="home-keyword">Tìm sản phẩm</label>
                                <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                                <input
                                    type="search"
                                    name="keyword"
                                    id="home-keyword"
                                    placeholder="Bạn đang tìm sản phẩm nào?"
                                >
                                <button type="submit" class="btn btn-primary">
                                    Tìm kiếm
                                </button>
                            </form>

                            <a href="/products.php" class="store-home-all-link">
                                Xem tất cả sản phẩm
                                <i class="fa-solid fa-arrow-right ms-1" aria-hidden="true"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <?php if (!empty($categories)): ?>
        <nav class="container store-home-category-nav" aria-label="Danh mục sản phẩm">
            <div class="store-home-category-nav-title">
                <i class="fa-solid fa-layer-group" aria-hidden="true"></i>
                <span>Danh mục</span>
            </div>
            <div class="store-home-category-links">
                <?php foreach ($categories as $category): ?>
                    <?php
                    $categoryID = $category['CategoryID'];
                    $productCount = count($categoryProducts[$categoryID]);
                    $categoryUrl = $productCount > 0 ? '#category-' . $categoryID : '/products.php?category=' . $categoryID;
                    ?>
                    <a href="<?= htmlspecialchars($categoryUrl) ?>">
                        <i class="fa-solid <?= $category['Icon'] ?>" aria-hidden="true"></i>
                        <span><?= htmlspecialchars($category['CategoryName']) ?></span>
                        <?php if ($productCount > 0): ?>
                            <small><?= $productCount ?></small>
                        <?php endif; ?>
                    </a>
                <?php endforeach; ?>
            </div>
        </nav>
    <?php endif; ?>

    <?php if ($hasProducts): ?>
        <?php foreach ($categories as $category): ?>
            <?php
            $categoryID = $category['CategoryID'];
            $products = array_slice($categoryProducts[$categoryID], 0, 4);
            if (!$products) {
                continue;
            }
            ?>
            <section class="container store-home-product-section" id="category-<?= $categoryID ?>">
                <div class="store-home-section-heading">
                    <div>
                        <span class="store-home-section-icon">
                            <i class="fa-solid <?= $category['Icon'] ?>" aria-hidden="true"></i>
                        </span>
                        <div>
                            <h2><?= htmlspecialchars($category['CategoryName']) ?></h2>
                        </div>
                    </div>
                    <a
                        href="/products.php?category=<?= $categoryID ?>"
                        class="store-home-section-link"
                    >
                        Xem tất cả
                        <i class="fa-solid fa-arrow-right ms-1" aria-hidden="true"></i>
                    </a>
                </div>

                <div class="row g-3 g-lg-4">
                    <?php foreach ($products as $product): ?>
                        <div class="col-6 col-lg-3">
                            <?php require '/var/www/src/includes/frontend/product-card.php'; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endforeach; ?>
    <?php else: ?>
        <section class="container store-home-empty">
            Cửa hàng đang cập nhật sản phẩm.
            <a href="/products.php">Xem danh sách sản phẩm</a>
        </section>
    <?php endif; ?>

    <section class="container store-home-about">
        <div>
            <span class="store-eyebrow">CellPT</span>
            <h2>Mua sắm thiết bị công nghệ dễ dàng hơn.</h2>
            <p>
                Tìm kiếm theo danh mục, tham khảo giá và tình trạng hàng,
                sau đó đặt sản phẩm trực tiếp từ cửa hàng trực tuyến.
            </p>
        </div>
        <a href="/products.php" class="btn btn-primary">
            <i class="fa-solid fa-bag-shopping me-2" aria-hidden="true"></i>
            Khám phá sản phẩm
        </a>
    </section>
</main>

<?php
require_once '/var/www/src/includes/frontend/footer.php';
?>
