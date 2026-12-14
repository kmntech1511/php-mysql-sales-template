<?php

require_once '/var/www/src/config/session.php';

if (!isset($_SESSION['customer_id'])) {
    header('Location: /login.php');
    exit;
}

$signedInID = (int) $_SESSION['customer_id'];
$customerID = isset($_GET['customer'])
    ? filter_input(INPUT_GET, 'customer', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])
    : $signedInID;

if (!$customerID || ($customerID !== $signedInID && !isAdmin())) {
    http_response_code(403);
    exit('Bạn không có quyền xem hồ sơ này.');
}

require_once '/var/www/src/config/database.php';

function loadProfile(mysqli $conn, int $customerID, bool $lock = false): ?array
{
    $sql = "
        SELECT c.CustomerName, c.Email, c.Phone, e.EmployeeID,
               COALESCE(c.FirstName, e.FirstName) AS FirstName,
               COALESCE(c.LastName, e.LastName) AS LastName,
               CASE WHEN c.FirstName IS NULL THEN e.BirthDate ELSE c.BirthDate END AS BirthDate,
               CASE WHEN c.FirstName IS NULL THEN e.Photo ELSE c.Photo END AS Photo,
               e.Notes, e.IsActive
        FROM customers AS c
        LEFT JOIN employees AS e ON e.CustomerID = c.CustomerID
        WHERE c.CustomerID = ? AND c.Email IS NOT NULL AND c.PasswordHash IS NOT NULL
    ";
    return $conn->execute_query($sql . ($lock ? ' FOR UPDATE' : ''), [$customerID])->fetch_assoc();
}

function avatarPath(string $directory, ?string $photo): ?string
{
    if ($photo === null || !preg_match('/\A[a-f0-9]{32}\.(?:jpg|png|webp)\z/', $photo)) {
        return null;
    }
    $path = $directory . '/' . $photo;
    return is_file($path) ? $path : null;
}

$profile = loadProfile($conn, $customerID);
if (!$profile || ($customerID !== $signedInID && !$profile['IsActive'])) {
    http_response_code(404);
    exit('Không tìm thấy hồ sơ.');
}

$avatarDirectory = dirname(__DIR__) . '/src/uploads/avatars';
$photoPath = avatarPath($avatarDirectory, $profile['Photo']);
$isEmployeeProfile = $customerID === 1 || (bool) $profile['IsActive'];
$profileUrl = '/profile.php' . ($customerID === $signedInID ? '' : '?customer=' . $customerID);
$avatarUrl = $profileUrl . ($customerID === $signedInID ? '?' : '&') . 'avatar=1';
$role = $customerID === 1 ? 'Quản trị viên' : ($profile['IsActive'] ? 'Nhân viên' : 'Khách hàng');

if (isset($_GET['avatar'])) {
    if ($photoPath === null) {
        http_response_code(404);
        exit;
    }
    $mimeType = match (pathinfo($photoPath, PATHINFO_EXTENSION)) {
        'jpg' => 'image/jpeg',
        'png' => 'image/png',
        'webp' => 'image/webp',
    };
    header('Content-Type: ' . $mimeType);
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: private, no-store');
    readfile($photoPath);
    exit;
}

$pageTitle = 'Hồ sơ tài khoản';
$_SESSION['profile_token'] ??= bin2hex(random_bytes(32));
$profileToken = $_SESSION['profile_token'];
$nameParts = preg_split('/\s+/u', trim($profile['CustomerName']), 2);
$lastName = $profile['LastName'] ?? (isset($nameParts[1]) ? $nameParts[0] : '');
$firstName = $profile['FirstName'] ?? ($nameParts[1] ?? $nameParts[0]);
$birthDate = $profile['BirthDate'] === null
    ? ''
    : (new DateTimeImmutable($profile['BirthDate']))->format('d/m/Y');
$notes = $profile['Notes'] ?? '';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['profile_token'] ?? '';
    if (!is_string($token) || !hash_equals($profileToken, $token)) {
        http_response_code(403);
        exit('Bạn không có quyền cập nhật hồ sơ này hoặc phiên đã hết hạn.');
    }

    $lastName = trim((string) filter_input(INPUT_POST, 'last_name'));
    $firstName = trim((string) filter_input(INPUT_POST, 'first_name'));
    $customerName = trim($lastName . ' ' . $firstName);
    $birthDate = trim((string) filter_input(INPUT_POST, 'birth_date'));
    if (isAdmin()) {
        $notes = trim((string) filter_input(INPUT_POST, 'notes'));
    }

    if (!preg_match('/\A.{0,50}\z/u', $lastName) || !preg_match('/\A.{1,50}\z/u', $firstName)) {
        $errors[] = 'Vui lòng nhập tên và giữ mỗi phần họ, tên trong tối đa 50 ký tự.';
    } elseif (mb_strlen($customerName, 'UTF-8') > 100) {
        $errors[] = 'Họ tên tài khoản chỉ được dài tối đa 100 ký tự.';
    }
    $birthDateForStorage = null;
    if ($birthDate !== '') {
        if (!preg_match('/\A([0-9]{2})\/([0-9]{2})\/([1-9][0-9]{3})\z/', $birthDate, $dateParts)) {
            $errors[] = 'Vui lòng nhập ngày sinh theo định dạng dd/mm/yyyy.';
        } else {
            [, $day, $month, $year] = $dateParts;
            $birthDateForStorage = "$year-$month-$day";
            if (!checkdate((int) $month, (int) $day, (int) $year) || $birthDateForStorage > date('Y-m-d')) {
                $errors[] = 'Ngày sinh không hợp lệ.';
            }
        }
    }
    if (isAdmin() && !preg_match('/\A.{0,2000}\z/us', $notes)) {
        $errors[] = 'Ghi chú chỉ được dài tối đa 2.000 ký tự.';
    }

    $upload = $_FILES['avatar'] ?? null;
    $extension = null;
    if ($upload && $upload['error'] !== UPLOAD_ERR_NO_FILE) {
        if ($upload['error'] !== UPLOAD_ERR_OK || $upload['size'] > 2 * 1024 * 1024) {
            $errors[] = 'Ảnh đại diện phải có dung lượng tối đa 2 MB.';
        } else {
            $image = @getimagesize($upload['tmp_name']);
            $extension = match ($image[2] ?? null) {
                IMAGETYPE_JPEG => 'jpg',
                IMAGETYPE_PNG => 'png',
                IMAGETYPE_WEBP => 'webp',
                default => null,
            };
            if ($extension === null) {
                $errors[] = 'Chỉ hỗ trợ ảnh JPG, PNG hoặc WebP.';
            }
        }
    }

    if (!$errors) {
        $newPhoto = null;
        try {
            $conn->begin_transaction();
            $current = loadProfile($conn, $customerID, true);
            if (!$current || ($customerID !== $signedInID && !$current['IsActive'])) {
                throw new DomainException('Quyền cập nhật hồ sơ đã thay đổi. Vui lòng tải lại trang.');
            }

            if ($extension !== null) {
                if (!is_dir($avatarDirectory) && !@mkdir($avatarDirectory, 0755, true) && !is_dir($avatarDirectory)) {
                    throw new RuntimeException('Cannot create avatar directory');
                }
                $newPhoto = bin2hex(random_bytes(16)) . '.' . $extension;
                if (!move_uploaded_file($upload['tmp_name'], $avatarDirectory . '/' . $newPhoto)) {
                    throw new RuntimeException('Cannot save avatar');
                }
            }

            $photo = $newPhoto ?? $current['Photo'];
            $conn->execute_query("
                UPDATE customers
                SET CustomerName = ?, LastName = ?, FirstName = ?, BirthDate = ?, Photo = ?
                WHERE CustomerID = ?
            ", [$customerName, $lastName, $firstName, $birthDateForStorage, $photo, $customerID]);

            $savedNotes = isAdmin() ? ($notes === '' ? null : $notes) : $current['Notes'];
            if ($customerID === 1 && $current['EmployeeID'] === null) {
                $conn->execute_query("
                    INSERT INTO employees (CustomerID, LastName, FirstName, BirthDate, Photo, Notes)
                    VALUES (?, ?, ?, ?, ?, ?)
                ", [$customerID, $lastName, $firstName, $birthDateForStorage, $photo, $savedNotes]);
            } elseif ($current['EmployeeID'] !== null) {
                $conn->execute_query("
                    UPDATE employees SET LastName = ?, FirstName = ?, BirthDate = ?, Photo = ?, Notes = ?
                    WHERE CustomerID = ?
                ", [$lastName, $firstName, $birthDateForStorage, $photo, $savedNotes, $customerID]);
            }
            $conn->commit();

            if ($customerID === $signedInID) {
                $_SESSION['customer_name'] = $customerName;
            }

            if ($newPhoto !== null && ($oldPhotoPath = avatarPath($avatarDirectory, $current['Photo'])) !== null) {
                @unlink($oldPhotoPath);
            }
            $_SESSION['profile_saved'] = true;
            header('Location: ' . $profileUrl, true, 303);
            exit;
        } catch (Throwable $error) {
            $conn->rollback();
            if ($newPhoto !== null && ($newPhotoPath = avatarPath($avatarDirectory, $newPhoto)) !== null) {
                @unlink($newPhotoPath);
            }
            if (!$error instanceof DomainException) {
                error_log($error->getMessage());
            }
            $errors[] = $error instanceof DomainException
                ? $error->getMessage()
                : 'Không thể lưu hồ sơ. Vui lòng thử lại.';
        }
    }
}

$saved = !empty($_SESSION['profile_saved']);
unset($_SESSION['profile_saved']);
require_once '/var/www/src/includes/frontend/header.php';
require_once '/var/www/src/includes/frontend/navbar.php';
?>

<main class="container py-4 py-lg-5">
    <section class="card border-0 shadow-sm mx-auto" style="max-width: 720px">
        <div class="card-body p-4 p-lg-5">
            <?php if ($customerID !== $signedInID): ?>
                <a class="d-inline-block mb-3" href="/admin/accounts/">Về danh sách tài khoản</a>
            <?php endif; ?>
            <div class="d-flex align-items-center gap-3 mb-4">
                <?php if ($photoPath !== null): ?>
                    <img class="rounded-circle object-fit-cover" src="<?= htmlspecialchars($avatarUrl) ?>"
                         width="72" height="72" alt="Ảnh đại diện">
                <?php else: ?>
                    <i class="fa-regular fa-circle-user display-4 text-secondary" aria-hidden="true"></i>
                <?php endif; ?>
                <div>
                    <h1 class="h3 mb-1"><?= $customerID === $signedInID ? 'Hồ sơ của tôi' : 'Hồ sơ nhân viên' ?></h1>
                    <span class="text-secondary"><?= $role ?></span>
                </div>
            </div>

            <dl class="row mb-4">
                <dt class="col-sm-4">Họ tên tài khoản</dt>
                <dd class="col-sm-8"><?= htmlspecialchars($profile['CustomerName']) ?></dd>
                <dt class="col-sm-4">Email</dt>
                <dd class="col-sm-8 text-break"><?= htmlspecialchars($profile['Email']) ?></dd>
                <dt class="col-sm-4">Số điện thoại</dt>
                <dd class="col-sm-8"><?= htmlspecialchars($profile['Phone'] ?: 'Chưa cập nhật') ?></dd>
                <?php if ($isEmployeeProfile && $profile['EmployeeID'] !== null): ?>
                    <dt class="col-sm-4">Mã nhân viên</dt>
                    <dd class="col-sm-8"><?= (int) $profile['EmployeeID'] ?></dd>
                <?php endif; ?>
            </dl>

            <?php if ($saved): ?>
                <p class="alert alert-success" role="status">Đã lưu hồ sơ.</p>
            <?php endif; ?>
            <?php foreach ($errors as $message): ?>
                <p class="alert alert-danger" role="alert"><?= htmlspecialchars($message) ?></p>
            <?php endforeach; ?>

            <form method="post" enctype="multipart/form-data" action="<?= htmlspecialchars($profileUrl) ?>">
                <input type="hidden" name="profile_token" value="<?= $profileToken ?>">
                <div class="row g-3">
                    <div class="col-sm-5">
                        <label class="form-label" for="last-name">Họ</label>
                        <input class="form-control" id="last-name" name="last_name" maxlength="50"
                               value="<?= htmlspecialchars($lastName) ?>">
                    </div>
                    <div class="col-sm-7">
                        <label class="form-label" for="first-name">Tên</label>
                        <input class="form-control" id="first-name" name="first_name" maxlength="50" required
                               value="<?= htmlspecialchars($firstName) ?>">
                    </div>
                    <div class="col-sm-5">
                        <label class="form-label" for="birth-date">Ngày sinh</label>
                        <input class="form-control" type="text" id="birth-date" name="birth_date"
                               placeholder="dd/mm/yyyy" maxlength="10"
                               aria-describedby="birth-date-format" value="<?= htmlspecialchars($birthDate) ?>">
                        <div id="birth-date-format" class="form-text">Định dạng dd/mm/yyyy</div>
                    </div>
                    <div class="col-sm-7">
                        <label class="form-label" for="avatar">Ảnh đại diện</label>
                        <input class="form-control" type="file" id="avatar" name="avatar"
                               accept="image/jpeg,image/png,image/webp" aria-describedby="avatar-help">
                        <div id="avatar-help" class="form-text">JPG, PNG hoặc WebP, tối đa 2 MB.</div>
                    </div>
                    <?php if (isAdmin()): ?>
                        <div class="col-12">
                            <label class="form-label" for="notes">Ghi chú nội bộ</label>
                            <textarea class="form-control" id="notes" name="notes" rows="3"
                                      maxlength="2000"><?= htmlspecialchars($notes) ?></textarea>
                        </div>
                    <?php endif; ?>
                </div>
                <button type="submit" class="btn btn-store mt-4">Lưu hồ sơ</button>
            </form>
        </div>
    </section>
</main>

<?php require_once '/var/www/src/includes/frontend/footer.php'; ?>
