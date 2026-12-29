<?php

require_once '/var/www/src/config/session.php';
require_once '/var/www/src/config/database.php';
requireBackOfficeAccess($conn);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /admin/shippers/');
    exit;
}

$shipperID = isset($_POST['id']) ? (int) $_POST['id'] : 0;

if ($shipperID <= 0) {
    header('Location: /admin/shippers/');
    exit;
}

$sql = "DELETE FROM shippers WHERE ShipperID = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param('i', $shipperID);
try {
    $stmt->execute();
} catch (mysqli_sql_exception $e) {
    if ($e->getCode() !== 1451) {
        throw $e;
    }

    // Giữ lịch sử giao hàng của những đơn đã gán đơn vị này.
    $stmt->close();
    $conn->close();
    header('Location: /admin/shippers/?notice=in_use');
    exit;
}

$stmt->close();
$conn->close();

header('Location: /admin/shippers/');
exit;
