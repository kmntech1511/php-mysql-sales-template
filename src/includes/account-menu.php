<div class="dropdown" data-account-menu>
    <button type="button" class="btn btn-outline-secondary btn-sm dropdown-toggle"
            data-bs-toggle="dropdown" aria-expanded="false">
        <i class="fa-regular fa-circle-user me-1" aria-hidden="true"></i>
        <?= htmlspecialchars($_SESSION['customer_name'] ?? 'Tài khoản') ?>
    </button>
    <ul class="dropdown-menu dropdown-menu-end" style="--bs-dropdown-spacer: 0">
        <li>
            <a class="dropdown-item" href="/profile.php">
                <i class="fa-regular fa-id-card me-2" aria-hidden="true"></i>Hồ sơ của tôi
            </a>
        </li>
        <?php if (!canAccessBackOffice($conn)): ?>
            <li>
                <a class="dropdown-item" href="/my-orders.php">
                    <i class="fa-solid fa-bag-shopping me-2" aria-hidden="true"></i>Đơn hàng của tôi
                </a>
            </li>
        <?php endif; ?>
        <li><hr class="dropdown-divider"></li>
        <li>
            <a class="dropdown-item" href="/logout.php">
                <i class="fa-solid fa-arrow-right-from-bracket me-2" aria-hidden="true"></i>Đăng xuất
            </a>
        </li>
    </ul>
</div>
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const menu = document.querySelector('[data-account-menu]');
        if (!menu || !window.bootstrap?.Dropdown) {
            return;
        }

        const button = menu.querySelector('[data-bs-toggle="dropdown"]');
        const dropdown = bootstrap.Dropdown.getOrCreateInstance(button);
        menu.addEventListener('pointerenter', event => {
            if (event.pointerType === 'mouse') {
                dropdown.show();
            }
        });
        menu.addEventListener('pointerleave', event => {
            if (event.pointerType === 'mouse' && !menu.querySelector('.dropdown-menu :focus')) {
                dropdown.hide();
            }
        });
    });
</script>
