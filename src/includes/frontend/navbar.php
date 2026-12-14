<?php
$isLoggedIn = isset($_SESSION['customer_id']);
if ($isLoggedIn) {
    require_once '/var/www/src/config/database.php';
}
$hasBackOfficeAccess = $isLoggedIn && canAccessBackOffice($conn);

$currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$isHomePage = $currentPath === '/';
$isProductPage = in_array($currentPath, ['/products.php', '/products-api.php', '/product-detail.php'], true);
?>

<nav class="navbar navbar-expand-lg store-navbar">

    <div class="container">

        <a class="navbar-brand" href="/" aria-label="CellPT - Trang chủ">
            <span class="store-brand-mark" aria-hidden="true">C</span>
            <span>CellPT</span>
        </a>

        <button
            class="navbar-toggler"
            type="button"
            data-bs-toggle="collapse"
            data-bs-target="#frontendNavbar"
            aria-controls="frontendNavbar"
            aria-expanded="false"
            aria-label="Mở menu điều hướng"
        >
            <span class="navbar-toggler-icon"></span>
        </button>

        <div
            class="collapse navbar-collapse"
            id="frontendNavbar"
        >

            <ul class="navbar-nav me-auto">

                <li class="nav-item">
                    <a class="nav-link <?= $isHomePage ? 'active' : '' ?>" href="/"
                       <?= $isHomePage ? 'aria-current="page"' : '' ?>>
                        <i class="fa-solid fa-house me-1" aria-hidden="true"></i>
                        Trang chủ
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $isProductPage ? 'active' : '' ?>" href="/products.php"
                       <?= $isProductPage ? 'aria-current="page"' : '' ?>>
                        <i class="fa-solid fa-mobile-screen-button me-1" aria-hidden="true"></i>
                        Sản phẩm
                    </a>
                </li>

            </ul>

            <div class="d-flex flex-wrap gap-2">
                <?php if ($hasBackOfficeAccess): ?>
                    <a class="btn btn-outline-store btn-sm" href="/admin/">
                        <i class="fa-solid fa-gauge-high me-1" aria-hidden="true"></i>
                        Về trang quản trị
                    </a>
                <?php else: ?>
                    <?php $cartCount = (int) array_sum($_SESSION['cart'] ?? []); ?>
                    <a class="btn btn-outline-store btn-sm" href="/cart.php">
                        <i class="fa-solid fa-cart-shopping me-1" aria-hidden="true"></i>
                        Giỏ hàng
                        <?php if ($cartCount > 0): ?>
                            <span class="badge text-bg-primary rounded-pill">
                                <?= $cartCount ?><span class="visually-hidden"> sản phẩm</span>
                            </span>
                        <?php endif; ?>
                    </a>
                <?php endif; ?>

                <?php if ($isLoggedIn): ?>
                    <?php require '/var/www/src/includes/account-menu.php'; ?>
                <?php else: ?>
                    <div class="dropdown">
                        <button
                            class="btn btn-outline-secondary btn-sm dropdown-toggle"
                            type="button"
                            data-bs-toggle="dropdown"
                            aria-expanded="false"
                        >
                            <i class="fa-regular fa-user me-1" aria-hidden="true"></i>
                            Tài khoản
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li>
                                <a class="dropdown-item" href="/login.php">
                                    <i class="fa-solid fa-right-to-bracket me-2 text-primary" aria-hidden="true"></i>
                                    Đăng nhập
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item" href="/register.php">
                                    <i class="fa-solid fa-user-plus me-2 text-primary" aria-hidden="true"></i>
                                    Đăng ký tài khoản
                                </a>
                            </li>
                        </ul>
                    </div>
                <?php endif; ?>
            </div>

        </div>

    </div>

</nav>
