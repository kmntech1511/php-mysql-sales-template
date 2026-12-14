<?php
$currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);

$navigationItems = [
    ['/admin/', '/admin/', 'fa-gauge-high', 'Tổng quan'],
    ['/admin/categories/', '/admin/categories', 'fa-tags', 'Danh mục'],
    ['/admin/products/', '/admin/products', 'fa-box-open', 'Sản phẩm'],
    ['/admin/suppliers/', '/admin/suppliers', 'fa-truck-ramp-box', 'Nhà cung cấp'],
    ['/admin/orders/', '/admin/orders', 'fa-clipboard-list', 'Đơn hàng'],
    ['/admin/shippers/', '/admin/shippers', 'fa-truck-fast', 'Người giao hàng'],
];

if (isAdmin()) {
    $navigationItems[] = ['/admin/accounts/', '/admin/accounts/', 'fa-users', 'Tài khoản'];
}
?>

<nav class="navbar navbar-expand-xxl navbar-light admin-navbar">
    <div class="container">
        <button
            class="navbar-toggler"
            type="button"
            data-bs-toggle="collapse"
            data-bs-target="#mainNavbar"
            aria-controls="mainNavbar"
            aria-expanded="false"
            aria-label="Mở menu điều hướng"
        >
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="mainNavbar">
            <ul class="navbar-nav me-auto">
                <?php foreach ($navigationItems as [$navUrl, $navPrefix, $navIcon, $navLabel]): ?>
                    <?php
                    $isActiveNavItem = $navUrl === '/admin/'
                        ? $currentPath === $navUrl
                        : str_starts_with($currentPath, $navPrefix);
                    ?>
                    <li class="nav-item">
                        <a class="nav-link <?= $isActiveNavItem ? 'active' : '' ?>" href="<?= $navUrl ?>"
                           <?= $isActiveNavItem ? 'aria-current="page"' : '' ?>>
                            <i class="fa-solid <?= $navIcon ?> me-1" aria-hidden="true"></i><?= $navLabel ?>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <a class="btn btn-outline-primary btn-sm" href="/">
                    <i class="fa-solid fa-arrow-up-right-from-square me-1" aria-hidden="true"></i>Xem cửa hàng
                </a>
                <?php require '/var/www/src/includes/account-menu.php'; ?>
            </div>
        </div>
    </div>
</nav>
