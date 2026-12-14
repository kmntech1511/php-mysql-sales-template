<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function isAdmin(): bool
{
    return ($_SESSION['customer_id'] ?? null) === 1;
}

function canAccessBackOffice(mysqli $conn): bool
{
    if (isAdmin()) {
        return true;
    }

    if (!isset($_SESSION['customer_id'])) {
        return false;
    }

    $result = $conn->execute_query(
        'SELECT 1 FROM employees WHERE CustomerID = ? AND IsActive = TRUE',
        [(int) $_SESSION['customer_id']]
    );
    $hasAccess = $result->num_rows > 0;
    $result->free();

    return $hasAccess;
}

function requireBackOfficeAccess(mysqli $conn): void
{
    if (!isset($_SESSION['customer_id'])) {
        header('Location: /login.php');
        exit;
    }

    if (!canAccessBackOffice($conn)) {
        http_response_code(403);
        header('Content-Type: text/plain; charset=UTF-8');
        exit('Bạn không có quyền truy cập khu vực quản trị.');
    }
}

function requireShoppingAccess(mysqli $conn): void
{
    if (canAccessBackOffice($conn)) {
        http_response_code(403);
        header('Content-Type: text/plain; charset=UTF-8');
        exit('Tài khoản quản trị hoặc nhân viên chỉ có thể xem sản phẩm tại cửa hàng.');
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
