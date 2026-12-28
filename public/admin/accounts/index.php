<?php

require_once '/var/www/src/config/session.php';
requireAdmin();

require_once '/var/www/src/config/database.php';

$pageTitle = 'Quản lý tài khoản';
$keyword = trim((string) filter_input(INPUT_GET, 'keyword'));
$accountsUrl = '/admin/accounts/' . ($keyword !== '' ? '?' . http_build_query(['keyword' => $keyword]) : '');
$_SESSION['employee_role_token'] ??= bin2hex(random_bytes(32));
$roleToken = $_SESSION['employee_role_token'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submittedToken = $_POST['role_token'] ?? '';
    if (!is_string($submittedToken) || !hash_equals($roleToken, $submittedToken)) {
        http_response_code(403);
        exit('Yêu cầu không hợp lệ. Vui lòng tải lại trang.');
    }

    $customerID = filter_input(INPUT_POST, 'customer_id', FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 2],
    ]);
    $action = $_POST['action'] ?? '';
    if (!$customerID || !in_array($action, ['grant', 'revoke'], true)) {
        http_response_code(400);
        exit('Tài khoản hoặc thao tác không hợp lệ.');
    }

    if ($action === 'grant') {
        $sql = "
            INSERT INTO employees (CustomerID, LastName, FirstName, BirthDate, Photo)
            SELECT CustomerID,
                   COALESCE(LastName, IF(INSTR(TRIM(CustomerName), ' ') > 0,
                       LEFT(SUBSTRING_INDEX(TRIM(CustomerName), ' ', 1), 50), '')),
                   COALESCE(FirstName, LEFT(TRIM(SUBSTRING(
                       TRIM(CustomerName), INSTR(TRIM(CustomerName), ' ') + 1
                   )), 50)),
                   BirthDate,
                   Photo
            FROM customers
            WHERE CustomerID = ? AND Email IS NOT NULL AND PasswordHash IS NOT NULL
            ON DUPLICATE KEY UPDATE IsActive = TRUE
        ";
    } else {
        $sql = "
            UPDATE employees
            JOIN customers USING (CustomerID)
            SET employees.IsActive = FALSE
            WHERE CustomerID = ? AND customers.Email IS NOT NULL
              AND customers.PasswordHash IS NOT NULL AND employees.IsActive = TRUE
        ";
    }

    $stmt = $conn->prepare($sql);
    $stmt->bind_param('i', $customerID);
    $stmt->execute();
    $_SESSION['employee_role_notice'] = $stmt->affected_rows > 0 ? $action : 'unchanged';
    $stmt->close();

    header('Location: ' . $accountsUrl, true, 303);
    exit;
}

$notice = $_SESSION['employee_role_notice'] ?? '';
unset($_SESSION['employee_role_notice']);
$messages = [
    'grant' => 'Đã cấp quyền nhân viên.',
    'revoke' => 'Đã thu hồi quyền nhân viên.',
    'unchanged' => 'Quyền của tài khoản chưa thay đổi. Vui lòng kiểm tra lại trạng thái.',
];

$sql = "
    SELECT c.CustomerID, c.CustomerName, c.Email, e.EmployeeID, e.IsActive
    FROM customers AS c
    LEFT JOIN employees AS e ON e.CustomerID = c.CustomerID
    WHERE c.Email IS NOT NULL AND c.PasswordHash IS NOT NULL
";
$params = [];
if ($keyword !== '') {
    $sql .= ' AND (LOCATE(?, c.CustomerName) > 0 OR LOCATE(?, c.Email) > 0)';
    $params = [$keyword, $keyword];
}
$accounts = $conn->execute_query($sql . ' ORDER BY c.CustomerID ASC', $params);

require_once '/var/www/src/includes/admin/header.php';
require_once '/var/www/src/includes/admin/navbar.php';
?>

<main class="container admin-content" id="admin-main" tabindex="-1">
    <h1 class="h2 mb-3">Quản lý tài khoản</h1>

    <?php if (isset($messages[$notice])): ?>
        <div class="alert <?= $notice === 'unchanged' ? 'alert-warning' : 'alert-success' ?>" role="status">
            <?= $messages[$notice] ?>
        </div>
    <?php endif; ?>

    <form method="get" action="/admin/accounts/" class="row g-3 align-items-end mb-3 admin-filter">
        <div class="col-sm-7 col-lg-4">
            <label for="account-keyword" class="form-label">Tìm tài khoản</label>
            <input type="search" name="keyword" id="account-keyword" class="form-control"
                   value="<?= htmlspecialchars($keyword) ?>" placeholder="Họ tên hoặc email">
        </div>
        <div class="col-sm-auto d-flex flex-wrap gap-2">
            <button type="submit" class="btn btn-primary">Tìm kiếm</button>
            <?php if ($keyword !== ''): ?>
                <a href="/admin/accounts/" class="btn btn-outline-secondary">Xóa bộ lọc</a>
            <?php endif; ?>
        </div>
    </form>

    <div class="table-responsive" tabindex="0" role="region" aria-label="Bảng dữ liệu">
        <table class="table table-hover align-middle admin-table">
            <thead class="table-dark">
                <tr>
                    <th scope="col">Mã tài khoản</th>
                    <th scope="col">Họ tên</th>
                    <th scope="col">Email</th>
                    <th scope="col">Vai trò</th>
                    <th scope="col">Mã nhân viên</th>
                    <th scope="col">Thao tác</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($accounts->num_rows === 0): ?>
                    <tr>
                        <td colspan="6" class="text-center text-muted py-4">
                            <?= $keyword !== '' ? 'Không tìm thấy tài khoản phù hợp.' : 'Chưa có tài khoản đăng ký.' ?>
                        </td>
                    </tr>
                <?php endif; ?>
                <?php while ($account = $accounts->fetch_assoc()): ?>
                    <?php
                    $customerID = (int) $account['CustomerID'];
                    $isAdminAccount = $customerID === 1;
                    $isEmployee = (bool) $account['IsActive'];
                    $role = $isAdminAccount ? 'Quản trị viên' : ($isEmployee ? 'Nhân viên' : 'Khách hàng');
                    ?>
                    <tr>
                        <td><?= $customerID ?></td>
                        <td><?= htmlspecialchars($account['CustomerName']) ?></td>
                        <td><?= htmlspecialchars($account['Email']) ?></td>
                        <td><span class="badge <?= $isAdminAccount ? 'bg-primary' : ($isEmployee ? 'bg-success' : 'bg-secondary') ?>"><?= $role ?></span></td>
                        <td><?= $account['EmployeeID'] === null ? '—' : (int) $account['EmployeeID'] ?></td>
                        <td class="text-nowrap">
                                <?php if ($isEmployee && !$isAdminAccount): ?>
                                    <a class="btn btn-sm btn-outline-secondary"
                                       href="/profile.php?customer=<?= $customerID ?>">Hồ sơ</a>
                                <?php endif; ?>
                            <?php if (!$isAdminAccount): ?>
                                <form method="post" action="<?= htmlspecialchars($accountsUrl) ?>" class="d-inline">
                                    <input type="hidden" name="role_token" value="<?= $roleToken ?>">
                                    <input type="hidden" name="customer_id" value="<?= $customerID ?>">
                                    <button type="submit" name="action" value="<?= $isEmployee ? 'revoke' : 'grant' ?>"
                                            class="btn btn-sm <?= $isEmployee ? 'btn-outline-danger' : 'btn-outline-primary' ?>">
                                        <?= $isEmployee ? 'Thu hồi quyền nhân viên' : 'Đặt làm nhân viên' ?>
                                    </button>
                                </form>
                            <?php else: ?>
                                <span class="text-muted">—</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</main>

<?php
require_once '/var/www/src/includes/admin/footer.php';
