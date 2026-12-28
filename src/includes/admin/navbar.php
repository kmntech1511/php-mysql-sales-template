<?php
$currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$activeSection = 'Tổng quan';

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

foreach ($navigationItems as [$navUrl, $navPrefix, $navIcon, $navLabel]) {
    if (($navUrl === '/admin/' && in_array($currentPath, ['/admin/', '/admin/index.php'], true))
        || ($navUrl !== '/admin/' && str_starts_with($currentPath, $navPrefix))) {
        $activeSection = $navLabel;
    }
}
?>

<aside class="offcanvas-lg offcanvas-start admin-sidebar" tabindex="-1" id="admin-sidebar" aria-labelledby="admin-sidebar-title">
    <div class="offcanvas-header">
        <a href="/admin/" class="admin-sidebar-brand" id="admin-sidebar-title">
            <span class="admin-brand-mark" aria-hidden="true">C</span>CellPT
        </a>
        <button type="button" class="btn-close btn-close-white d-lg-none" data-bs-dismiss="offcanvas"
                data-bs-target="#admin-sidebar" aria-label="Đóng menu"></button>
    </div>
    <div class="offcanvas-body">
        <nav aria-label="Điều hướng quản trị">
            <ul class="admin-sidebar-nav">
                <?php foreach ($navigationItems as [$navUrl, $navPrefix, $navIcon, $navLabel]): ?>
                    <?php
                    $isActiveNavItem = $navUrl === '/admin/'
                        ? in_array($currentPath, ['/admin/', '/admin/index.php'], true)
                        : str_starts_with($currentPath, $navPrefix);
                    ?>
                    <li>
                        <a class="admin-sidebar-link <?= $isActiveNavItem ? 'active' : '' ?>" href="<?= $navUrl ?>"
                           <?= $isActiveNavItem ? 'aria-current="page"' : '' ?>>
                            <i class="fa-solid <?= $navIcon ?>" aria-hidden="true"></i><?= $navLabel ?>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </nav>
    </div>
    <div class="admin-sidebar-foot">
        <strong><?= isAdmin() ? 'Quản trị viên' : 'Nhân viên' ?></strong>
        Vận hành cửa hàng CellPT
    </div>
</aside>

<div class="admin-workspace">
    <header class="admin-topbar">
        <div class="admin-topbar-context">
            <button class="btn btn-outline-secondary admin-menu-toggle d-lg-none" type="button"
                    data-bs-toggle="offcanvas" data-bs-target="#admin-sidebar" aria-controls="admin-sidebar" aria-label="Mở menu quản trị">
                <i class="fa-solid fa-bars" aria-hidden="true"></i>
            </button>
            <div><small>Quản trị cửa hàng</small><strong><?= htmlspecialchars($activeSection) ?></strong></div>
        </div>
        <div class="admin-topbar-actions">
            <a class="btn btn-outline-primary btn-sm" href="/" aria-label="Xem cửa hàng">
                <i class="fa-solid fa-arrow-up-right-from-square" aria-hidden="true"></i><span class="ms-2">Xem cửa hàng</span>
            </a>
            <?php require '/var/www/src/includes/account-menu.php'; ?>
        </div>
    </header>
    <?php if (isset($_SESSION['admin_notice'])): ?>
        <div class="admin-flash alert alert-success" role="status"><?= htmlspecialchars($_SESSION['admin_notice']) ?></div>
        <?php unset($_SESSION['admin_notice']); ?>
    <?php endif; ?>
