<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function isAdmin(): bool
{
    return ($_SESSION['customer_id'] ?? null) === 1;
}

function requireShoppingAccess(): void
{
    if (isAdmin()) {
        http_response_code(403);
        header('Content-Type: text/plain; charset=UTF-8');
        exit('Tài khoản quản trị chỉ có thể xem sản phẩm tại cửa hàng.');
    }
}

function requireAdmin(): void
{
    if (!isset($_SESSION['customer_id'])) {
        header('Location: /login.php');
        exit;
    }

    if (!isAdmin()) {
        http_response_code(403);
        header('Content-Type: text/plain; charset=UTF-8');
        exit('Bạn không có quyền truy cập khu vực quản trị.');
    }
}
