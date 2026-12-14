<footer class="store-footer">
    <div class="container py-5">
        <div class="row g-4">
            <div class="col-lg-4">
                <a class="navbar-brand text-white mb-3" href="/">
                    <span class="store-brand-mark" aria-hidden="true">C</span>
                    <span>CellPT</span>
                </a>
                <p class="mb-0" style="max-width: 420px; color: #b9c8bc; line-height: 1.75;">
                    Đồng hành cùng bạn trong công việc và cuộc sống với những thiết bị điện tử thiết thực, thông tin rõ ràng và trải nghiệm mua sắm dễ dàng.
                </p>
            </div>
            <div class="col-6 col-lg-2">
                <h2 class="h6 text-white fw-bold mb-3">Mua sắm</h2>
                <ul class="list-unstyled d-grid gap-2 mb-0">
                    <li><a href="/products.php"><i class="fa-solid fa-mobile-screen-button me-2" aria-hidden="true"></i>Tất cả sản phẩm</a></li>
                    <?php if (!$hasBackOfficeAccess): ?>
                        <li><a href="/cart.php"><i class="fa-solid fa-cart-shopping me-2" aria-hidden="true"></i>Giỏ hàng</a></li>
                        <li><a href="/checkout.php"><i class="fa-regular fa-credit-card me-2" aria-hidden="true"></i>Thanh toán</a></li>
                    <?php endif; ?>
                </ul>
            </div>
            <div class="col-6 col-lg-3">
                <h2 class="h6 text-white fw-bold mb-3"><i class="fa-solid fa-headset me-2" aria-hidden="true"></i>Hỗ trợ</h2>
                <p class="mb-2">Tư vấn sản phẩm và hỗ trợ đơn hàng</p>
                <p class="mb-0">Thông tin sản phẩm được cập nhật minh bạch để bạn dễ dàng lựa chọn.</p>
            </div>
            <div class="col-12 col-lg-3">
                <h2 class="h6 text-white fw-bold mb-3"><i class="fa-solid fa-location-dot me-2" aria-hidden="true"></i>Liên hệ</h2>
                <ul class="list-unstyled d-grid gap-2 mb-0">
                    <li><i class="fa-solid fa-phone me-2" aria-hidden="true"></i>0947 045 501</li>
                    <li><i class="fa-regular fa-envelope me-2" aria-hidden="true"></i>buufact1511@cellpt.vn</li>
                    <li><i class="fa-solid fa-clock me-2" aria-hidden="true"></i>8:00 - 22:00 hằng ngày</li>
                </ul>
            </div>
        </div>
    </div>
    <div class="store-footer-bottom">
        <div class="container d-flex flex-column flex-sm-row justify-content-between gap-2">
            <span>&copy; <?= date('Y') ?> CellPT</span>
            <span>Mua sắm công nghệ, chọn lựa an tâm.</span>
        </div>
    </div>
</footer>

</body>
</html>
