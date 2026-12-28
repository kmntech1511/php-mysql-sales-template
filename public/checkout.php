<?php
require_once '/var/www/src/config/session.php';
require_once '/var/www/src/config/database.php';
requireShoppingAccess($conn);

$pageTitle = 'Đặt hàng';

$cart = $_SESSION['cart'] ?? [];

if (empty($cart)) {
    header('Location: /cart.php');
    exit;
}

function getCartItems($conn, $cart)
{
    $items = [];
    $total = 0;

    $sql = "
        SELECT
            p.ProductID,
            p.ProductCode,
            p.ProductName,
            p.Price,
            p.StockQuantity,
            (
                SELECT pi.ImageFile
                FROM product_images pi
                WHERE pi.ProductID = p.ProductID
                      ORDER BY pi.IsPrimary DESC, pi.ProductImageID ASC
                LIMIT 1
            ) AS ImageFile
        FROM products p
        WHERE p.ProductID = ?
          AND p.IsActive = 1
    ";

    $stmt = $conn->prepare($sql);

    foreach ($cart as $productID => $quantity) {
        $productID = (int) $productID;
        $quantity = (int) $quantity;

        if ($productID <= 0 || $quantity <= 0) {
            continue;
        }

        $stmt->bind_param('i', $productID);
        $stmt->execute();
        $result = $stmt->get_result();
        $product = $result->fetch_assoc();
        $result->free();

        if (!$product) {
            continue;
        }

        $product['Quantity'] = $quantity;
        $product['Subtotal'] = (float) $product['Price'] * $quantity;

        $total += $product['Subtotal'];
        $items[] = $product;
    }

    $stmt->close();

    return [
        'items' => $items,
        'total' => $total
    ];
}

$cartData = getCartItems($conn, $cart);
$cartItems = $cartData['items'];
$total = $cartData['total'];

if (empty($cartItems)) {
    header('Location: /cart.php');
    exit;
}

// 8.1. Xác định trạng thái đăng nhập
$isLoggedIn = isset($_SESSION['customer_id']);

$customerID = null;
$customerName = '';
$email = '';
$phone = '';
$address = '';
$errorMessage = '';
$fieldErrors = [];

// 8.2. Đọc thông tin tài khoản từ database
if ($isLoggedIn) {
    $customerID = (int) $_SESSION['customer_id'];

    $sqlCustomerAccount = "
        SELECT
            CustomerID,
            CustomerName,
            Email,
            Phone,
            Address
        FROM customers
        WHERE CustomerID = ?
          AND Email IS NOT NULL
    ";

    $stmtCustomerAccount = $conn->prepare($sqlCustomerAccount);
    $stmtCustomerAccount->bind_param('i', $customerID);
    $stmtCustomerAccount->execute();

    $customerResult = $stmtCustomerAccount->get_result();
    $customer = $customerResult->fetch_assoc();

    $customerResult->free();
    $stmtCustomerAccount->close();

    if (!$customer) {
        unset(
            $_SESSION['customer_id'],
            $_SESSION['customer_name']
        );

        header('Location: /login.php');
        exit;
    }

    $customerName = $customer['CustomerName'];
    $email = $customer['Email'] ?? '';
    $phone = $customer['Phone'] ?? '';
    $address = $customer['Address'] ?? '';
}

// 8.3. Nhận dữ liệu POST theo hai trường hợp
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['place_order'])) {

    if ($isLoggedIn) {
        $phone = trim($_POST['phone'] ?? '');
        $address = trim($_POST['address'] ?? '');
    } else {
        $customerName = trim($_POST['customer_name'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $address = trim($_POST['address'] ?? '');
    }

    if (!$isLoggedIn && ($customerName === '' || mb_strlen($customerName) > 100)) {
        $fieldErrors['customer_name'] = 'Vui lòng nhập họ tên, tối đa 100 ký tự.';
    }
    if ($phone === '' || mb_strlen($phone) > 20) {
        $fieldErrors['phone'] = 'Vui lòng nhập số điện thoại, tối đa 20 ký tự.';
    }
    if ($address === '' || mb_strlen($address) > 200) {
        $fieldErrors['address'] = 'Vui lòng nhập địa chỉ nhận hàng, tối đa 200 ký tự.';
    }

    if (!$fieldErrors) {
        try {
            $conn->begin_transaction();

            $orderItems = [];
            $orderTotal = 0;

            $sqlProduct = "
                SELECT
                    ProductID,
                    ProductName,
                    Price,
                    StockQuantity
                FROM products
                WHERE ProductID = ?
                  AND IsActive = 1
                FOR UPDATE
            ";

            $stmtProduct = $conn->prepare($sqlProduct);

            foreach ($cart as $productID => $quantity) {
                $productID = (int) $productID;
                $quantity = (int) $quantity;

                if ($productID <= 0 || $quantity <= 0) {
                    throw new Exception('Dữ liệu giỏ hàng không hợp lệ.');
                }

                $stmtProduct->bind_param('i', $productID);
                $stmtProduct->execute();
                $productResult = $stmtProduct->get_result();
                $product = $productResult->fetch_assoc();
                $productResult->free();

                if (!$product) {
                    throw new Exception('Có sản phẩm không còn khả dụng.');
                }

                if ($quantity > (int) $product['StockQuantity']) {
                    throw new Exception('Sản phẩm "' . $product['ProductName'] . '" không đủ số lượng tồn kho.');
                }

                $unitPrice = (float) $product['Price'];
                $subtotal = $unitPrice * $quantity;

                $orderTotal += $subtotal;

                $orderItems[] = [
                    'ProductID' => $productID,
                    'Quantity' => $quantity,
                    'UnitPrice' => $unitPrice
                ];
            }
            $stmtProduct->close();
            // 8.4. Thay bước luôn tạo customer mới
            if ($isLoggedIn) {
                $sqlAccount = "
                    SELECT CustomerID
                    FROM customers
                    WHERE CustomerID = ?
                      AND Email IS NOT NULL
                    FOR UPDATE
                ";

                $stmtAccount = $conn->prepare($sqlAccount);
                $stmtAccount->bind_param('i', $customerID);
                $stmtAccount->execute();

                $accountResult = $stmtAccount->get_result();
                $account = $accountResult->fetch_assoc();

                $accountResult->free();
                $stmtAccount->close();

                if (!$account) {
                    throw new Exception('Tài khoản khách hàng không còn hợp lệ.');
                }

                $sqlUpdateCustomer = "
                    UPDATE customers
                    SET
                        Phone = ?,
                        Address = ?
                    WHERE CustomerID = ?
                ";

                $stmtUpdateCustomer = $conn->prepare($sqlUpdateCustomer);
                $stmtUpdateCustomer->bind_param('ssi', $phone, $address, $customerID);
                $stmtUpdateCustomer->execute();
                $stmtUpdateCustomer->close();

            } else {
                $sqlCustomer = "
                    INSERT INTO customers (
                        CustomerName,
                        Address,
                        Phone
                    )
                    VALUES (?, ?, ?)
                ";

                $stmtCustomer = $conn->prepare($sqlCustomer);
                $stmtCustomer->bind_param('sss', $customerName, $address, $phone);
                $stmtCustomer->execute();

                $customerID = $conn->insert_id;
                $stmtCustomer->close();
            }

            $status = 'Pending';

            $sqlOrder = "
                INSERT INTO orders
                    (OrderDate, TotalAmount, Status, CustomerID)
                VALUES (CURRENT_TIMESTAMP, ?, ?, ?)
            ";

            $stmtOrder = $conn->prepare($sqlOrder);
            $stmtOrder->bind_param('dsi', $orderTotal, $status, $customerID);
            $stmtOrder->execute();

            $orderID = $conn->insert_id;
            $stmtOrder->close();

            $sqlDetail = "
                INSERT INTO orderdetail
                    (Quantity, UnitPrice, OrderID, ProductID)
                VALUES (?, ?, ?, ?)
            ";

            $stmtDetail = $conn->prepare($sqlDetail);

            $sqlStock = "
                UPDATE products
                SET StockQuantity = StockQuantity - ?
                WHERE ProductID = ?
            ";

            $stmtStock = $conn->prepare($sqlStock);

            foreach ($orderItems as $item) {
                $quantity = $item['Quantity'];
                $unitPrice = $item['UnitPrice'];
                $productID = $item['ProductID'];

                $stmtDetail->bind_param('idii', $quantity, $unitPrice, $orderID, $productID);
                $stmtDetail->execute();

                $stmtStock->bind_param('ii', $quantity, $productID);
                $stmtStock->execute();
            }

            $stmtDetail->close();
            $stmtStock->close();

            $conn->commit();

            $_SESSION['cart'] = [];

            header('Location: /order-success.php?id=' . $orderID);
            exit;

        } catch (Throwable $e) {
            $conn->rollback();
            $errorMessage = $e->getMessage();
        }
    }
}

require_once '/var/www/src/includes/frontend/header.php';
require_once '/var/www/src/includes/frontend/navbar.php';
?>

<main class="container commerce-page">
    <nav aria-label="Các bước đặt hàng" class="commerce-steps">
        <ol>
            <li class="is-complete"><a href="/cart.php"><span>1</span>Giỏ hàng</a></li>
            <li aria-current="step"><span>2</span>Thông tin nhận hàng</li>
            <li><span>3</span>Hoàn tất</li>
        </ol>
    </nav>
    <div class="commerce-page-heading">
        <div><h1>Thông tin nhận hàng</h1><p class="commerce-muted mb-0">Kiểm tra thông tin và sản phẩm trước khi xác nhận.</p></div>
    </div>
    <?php if ($errorMessage !== ''): ?>
        <div class="commerce-notice commerce-notice-warning" role="alert">
            <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
            <span><?= htmlspecialchars($errorMessage) ?></span>
        </div>
    <?php endif; ?>
    <form method="post" class="commerce-two-column" id="commerce-checkout" novalidate>
        <section class="commerce-panel">
            <h2>Người nhận hàng</h2>
            <div class="commerce-fields">
                <?php if ($isLoggedIn): ?>
                    <div class="commerce-account-summary">
                        <i class="fa-regular fa-user" aria-hidden="true"></i>
                        <div><strong><?= htmlspecialchars($customerName) ?></strong><span><?= htmlspecialchars($email) ?></span></div>
                    </div>
                <?php else: ?>
                    <div>
                        <label for="customer_name" class="form-label">Họ và tên <span class="text-danger" aria-hidden="true">*</span></label>
                        <input type="text" class="form-control" id="customer_name" name="customer_name"
                               value="<?= htmlspecialchars($customerName) ?>" autocomplete="name" maxlength="100" required
                               aria-describedby="customer_name-error" aria-invalid="<?= isset($fieldErrors['customer_name']) ? 'true' : 'false' ?>">
                        <p class="commerce-field-error" id="customer_name-error" aria-live="polite" <?= isset($fieldErrors['customer_name']) ? '' : 'hidden' ?>><?= htmlspecialchars($fieldErrors['customer_name'] ?? '') ?></p>
                    </div>
                <?php endif; ?>
                <div>
                    <label for="phone" class="form-label">Số điện thoại <span class="text-danger" aria-hidden="true">*</span></label>
                    <input type="tel" class="form-control" id="phone" name="phone" value="<?= htmlspecialchars($phone) ?>"
                           autocomplete="tel" maxlength="20" required aria-describedby="phone-error"
                           aria-invalid="<?= isset($fieldErrors['phone']) ? 'true' : 'false' ?>">
                    <p class="commerce-field-error" id="phone-error" aria-live="polite" <?= isset($fieldErrors['phone']) ? '' : 'hidden' ?>><?= htmlspecialchars($fieldErrors['phone'] ?? '') ?></p>
                </div>
                <div>
                    <label for="address" class="form-label">Địa chỉ nhận hàng <span class="text-danger" aria-hidden="true">*</span></label>
                    <textarea class="form-control" id="address" name="address" rows="3" autocomplete="street-address"
                              maxlength="200" required aria-describedby="address-help address-error"
                              aria-invalid="<?= isset($fieldErrors['address']) ? 'true' : 'false' ?>"><?= htmlspecialchars($address) ?></textarea>
                    <p class="commerce-muted small mt-2 mb-0" id="address-help">Ghi đầy đủ số nhà, đường, phường/xã và tỉnh/thành phố.</p>
                    <p class="commerce-field-error" id="address-error" aria-live="polite" <?= isset($fieldErrors['address']) ? '' : 'hidden' ?>><?= htmlspecialchars($fieldErrors['address'] ?? '') ?></p>
                </div>
            </div>
        </section>
        <aside class="commerce-panel commerce-summary">
            <div class="commerce-summary-heading"><h2>Đơn hàng của bạn</h2><a href="/cart.php">Chỉnh sửa</a></div>
            <?php foreach ($cartItems as $item): ?>
                <div class="commerce-order-item">
                    <div class="commerce-item-image">
                        <?php if (!empty($item['ImageFile'])): ?>
                            <img src="/uploads/products/<?= htmlspecialchars($item['ImageFile']) ?>" alt="" width="64" height="64" loading="lazy">
                        <?php else: ?><i class="fa-regular fa-image" aria-hidden="true"></i><?php endif; ?>
                    </div>
                    <div class="commerce-item-info"><strong><?= htmlspecialchars($item['ProductName']) ?></strong>
                        <span class="commerce-muted small"><?= (int) $item['Quantity'] ?> × <?= number_format((float) $item['Price'], 0, ',', '.') ?> đ</span>
                    </div>
                    <strong><?= number_format((float) $item['Subtotal'], 0, ',', '.') ?> đ</strong>
                </div>
            <?php endforeach; ?>
            <div class="commerce-total"><span>Tổng tiền sản phẩm</span><strong><?= number_format((float) $total, 0, ',', '.') ?> đ</strong></div>
            <button type="submit" name="place_order" class="btn btn-primary commerce-primary-action w-100">
                Xác nhận đặt hàng <i class="fa-solid fa-arrow-right ms-2" aria-hidden="true"></i>
            </button>
        </aside>
    </form>
</main>

<?php require_once '/var/www/src/includes/frontend/footer.php'; ?>
