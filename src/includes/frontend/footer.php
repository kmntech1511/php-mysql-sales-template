<footer class="store-footer">
    <div class="container py-4">
        <div class="row g-4">
            <div class="col-12 col-md-5">
                <a class="navbar-brand d-inline-flex align-items-center gap-2 text-white mb-2" href="/">
                    <span class="store-brand-mark" aria-hidden="true">C</span>
                    <span>CellPT</span>
                </a>
                <p class="mb-0">Cửa hàng điện thoại, laptop và phụ kiện công nghệ.</p>
            </div>
            <div class="col-12 col-sm-4 col-md-3">
                <h2 class="h6 text-white fw-bold mb-3">Mua sắm</h2>
                <ul class="list-unstyled d-grid gap-2 mb-0">
                    <li>
                        <a href="/products.php">
                            <i class="fa-solid fa-mobile-screen-button me-2" aria-hidden="true"></i>Tất cả sản phẩm
                        </a>
                    </li>
                    <?php if (!$hasBackOfficeAccess): ?>
                        <li>
                            <a href="/cart.php">
                                <i class="fa-solid fa-cart-shopping me-2" aria-hidden="true"></i>Giỏ hàng
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
            <div class="col-12 col-sm-8 col-md-4">
                <h2 class="h6 text-white fw-bold mb-3">Liên Hệ Với Chúng Tôi Qua</h2>
                <ul class="list-unstyled d-grid gap-2 mb-0">
                    <li>
                        <a href="tel:+84947045501">
                            <i class="fa-solid fa-phone me-2" aria-hidden="true"></i>0947 045 501
                        </a>
                    </li>
                    <li>
                        <a class="text-break" href="mailto:buufact1511@cellpt.vn">
                            <i class="fa-regular fa-envelope me-2" aria-hidden="true"></i>buufact1511@cellpt.vn
                        </a>
                    </li>
                    <li><i class="fa-regular fa-clock me-2" aria-hidden="true"></i>8:00–22:00 hằng ngày</li>
                </ul>
            </div>
        </div>
    </div>
    <div class="store-footer-bottom">
        <div class="container">&copy; <?= date('Y') ?> CellPT</div>
    </div>
</footer>

</body>
</html>
