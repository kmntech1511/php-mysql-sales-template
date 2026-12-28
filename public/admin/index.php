<?php
$pageTitle = 'CellPT | Tổng quan kinh doanh';

require_once '/var/www/src/config/session.php';
require_once '/var/www/src/config/database.php';
requireBackOfficeAccess($conn);

$todayResult = $conn->query('SELECT CURRENT_DATE() AS Today');
$todayRow = $todayResult->fetch_assoc();
$todayResult->free();
$currentMonth = new DateTimeImmutable($todayRow['Today']);
$firstMonth = $currentMonth->modify('first day of this month')->modify('-11 months');
$chartStart = $firstMonth->format('Y-m-d');

$summaryResult = $conn->query("
    SELECT
        COUNT(*) AS OrderCount,
        COALESCE(SUM(TotalAmount), 0) AS Revenue,
        COALESCE(AVG(TotalAmount), 0) AS AverageOrder
    FROM orders
    WHERE Status <> 'Cancelled'
");
$summary = $summaryResult->fetch_assoc();
$summaryResult->free();

$processingResult = $conn->query("
    SELECT COUNT(*) AS ProcessingCount
    FROM orders
    WHERE Status NOT IN ('Completed', 'Cancelled')
");
$processingCount = (int) $processingResult->fetch_assoc()['ProcessingCount'];
$processingResult->free();

$statusResult = $conn->query("
    SELECT Status, COUNT(*) AS StatusCount
    FROM orders
    GROUP BY Status
");
$statusCounts = [];
while ($row = $statusResult->fetch_assoc()) {
    $statusCounts[$row['Status']] = (int) $row['StatusCount'];
}
$statusResult->free();

$monthlyResult = $conn->prepare("
    SELECT
        DATE_FORMAT(OrderDate, '%Y-%m') AS MonthKey,
        COALESCE(SUM(TotalAmount), 0) AS Revenue
    FROM orders
    WHERE OrderDate >= ?
      AND OrderDate < DATE_ADD(CURRENT_DATE(), INTERVAL 1 DAY)
      AND Status <> 'Cancelled'
    GROUP BY DATE_FORMAT(OrderDate, '%Y-%m')
    ORDER BY MonthKey
");
$monthlyResult->bind_param('s', $chartStart);
$monthlyResult->execute();
$monthlyRows = $monthlyResult->get_result();
$monthlyRevenue = [];
while ($row = $monthlyRows->fetch_assoc()) {
    $monthlyRevenue[$row['MonthKey']] = (float) $row['Revenue'];
}
$monthlyResult->close();

$chartLabels = [];
$chartValues = [];
$month = $firstMonth;
for ($index = 0; $index < 12; $index++) {
    $monthKey = $month->format('Y-m');
    $chartLabels[] = $month->format('m/Y');
    $chartValues[] = $monthlyRevenue[$monthKey] ?? 0;
    $month = $month->modify('+1 month');
}

$recentResult = $conn->query("
    SELECT
        o.OrderID,
        o.OrderDate,
        o.TotalAmount,
        o.Status,
        c.CustomerName
    FROM orders o
    INNER JOIN customers c ON c.CustomerID = o.CustomerID
    ORDER BY o.OrderDate DESC, o.OrderID DESC
    LIMIT 5
");

require_once '/var/www/src/includes/admin/header.php';
require_once '/var/www/src/includes/admin/navbar.php';
?>

<main class="container admin-content" id="admin-main" tabindex="-1">
    <div class="dashboard-welcome">
        <div>
            <h1>Tổng quan kinh doanh</h1>
            <p>Các chỉ số chính giúp bạn nắm nhanh tình hình cửa hàng.</p>
        </div>
        <span class="dashboard-period">
            <i class="fa-regular fa-calendar me-1" aria-hidden="true"></i>
            Cập nhật <?= $currentMonth->format('d/m/Y') ?>
        </span>
    </div>

    <div class="row g-3 mb-4 dashboard-stats">
        <div class="col-12 col-sm-6 col-xl-3">
            <section class="dashboard-stat">
                <div class="dashboard-stat-top">
                    <span>Tổng giá trị đơn hàng</span>
                    <span class="dashboard-stat-icon"><i class="fa-solid fa-sack-dollar" aria-hidden="true"></i></span>
                </div>
                <div class="dashboard-stat-value">
                    <?= number_format((float) $summary['Revenue'], 0, ',', '.') ?> đ
                </div>
                <div class="dashboard-stat-note">Từ đơn hàng chưa bị hủy</div>
            </section>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <section class="dashboard-stat">
                <div class="dashboard-stat-top">
                    <span>Đơn hàng hợp lệ</span>
                    <span class="dashboard-stat-icon"><i class="fa-solid fa-receipt" aria-hidden="true"></i></span>
                </div>
                <div class="dashboard-stat-value"><?= number_format((int) $summary['OrderCount']) ?></div>
                <div class="dashboard-stat-note">Không tính đơn đã hủy</div>
            </section>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <section class="dashboard-stat">
                <div class="dashboard-stat-top">
                    <span>Giá trị đơn trung bình</span>
                    <span class="dashboard-stat-icon"><i class="fa-solid fa-chart-simple" aria-hidden="true"></i></span>
                </div>
                <div class="dashboard-stat-value">
                    <?= number_format((float) $summary['AverageOrder'], 0, ',', '.') ?> đ
                </div>
                <div class="dashboard-stat-note">Trên mỗi đơn hàng hợp lệ</div>
            </section>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <a class="dashboard-stat dashboard-stat-link" href="/admin/orders/?status=processing">
                <div class="dashboard-stat-top">
                    <span>Đơn cần xử lý</span>
                    <span class="dashboard-stat-icon"><i class="fa-solid fa-clock" aria-hidden="true"></i></span>
                </div>
                <div class="dashboard-stat-value"><?= number_format($processingCount) ?></div>
                <div class="dashboard-stat-note">Xem đơn đang xử lý <i class="fa-solid fa-arrow-right ms-1" aria-hidden="true"></i></div>
            </a>
        </div>
    </div>

    <section class="dashboard-panel mb-4">
        <div class="dashboard-panel-heading">
            <div>
                <h2>Đơn hàng gần đây</h2>
                <p>5 đơn mới nhất, giúp bạn theo dõi hoạt động gần đây.</p>
            </div>
            <a href="/admin/orders/" class="btn btn-outline-primary btn-sm">
                Xem tất cả <i class="fa-solid fa-arrow-right ms-1" aria-hidden="true"></i>
            </a>
        </div>
        <div class="table-responsive" tabindex="0" role="region" aria-label="Bảng dữ liệu">
            <table class="table table-hover align-middle dashboard-recent-table">
                <thead class="table-light">
                    <tr>
                        <th>Mã đơn</th>
                        <th>Ngày đặt</th>
                        <th>Khách hàng</th>
                        <th class="text-end">Tổng tiền</th>
                        <th>Trạng thái</th>
                        <th><span class="visually-hidden">Thao tác</span></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($recentResult->num_rows === 0): ?>
                        <tr>
                            <td colspan="6" class="text-center text-muted py-4">Chưa có đơn hàng.</td>
                        </tr>
                    <?php else: ?>
                        <?php while ($order = $recentResult->fetch_assoc()): ?>
                            <?php
                            $statusInfo = match ($order['Status']) {
                                'Pending' => ['Chờ xác nhận', 'bg-warning text-dark'],
                                'Confirmed' => ['Đã xác nhận', 'bg-primary'],
                                'Shipping' => ['Đang giao', 'bg-info text-dark'],
                                'Completed' => ['Hoàn tất', 'bg-success'],
                                'Cancelled' => ['Đã hủy', 'bg-danger'],
                                default => [$order['Status'], 'bg-secondary']
                            };
                            ?>
                            <tr>
                                <td><a href="/admin/orders/detail.php?id=<?= (int) $order['OrderID'] ?>">#<?= (int) $order['OrderID'] ?></a></td>
                                <td><?= htmlspecialchars(date('d/m/Y H:i', strtotime($order['OrderDate']))) ?></td>
                                <td><?= htmlspecialchars($order['CustomerName']) ?></td>
                                <td class="text-end"><?= number_format((float) $order['TotalAmount'], 0, ',', '.') ?> đ</td>
                                <td><span class="badge <?= $statusInfo[1] ?>"><?= htmlspecialchars($statusInfo[0]) ?></span></td>
                                <td>
                                    <a
                                        href="/admin/orders/detail.php?id=<?= (int) $order['OrderID'] ?>"
                                        class="btn btn-sm btn-outline-primary"
                                        aria-label="Xem đơn hàng #<?= (int) $order['OrderID'] ?>"
                                    >
                                        <i class="fa-regular fa-eye" aria-hidden="true"></i>
                                    </a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

    <div class="row g-3 mb-4">
        <div class="col-12 col-xl-8">
            <section class="dashboard-panel">
                <div class="dashboard-panel-heading">
                    <div>
                        <h2>Giá trị đơn hàng theo tháng</h2>
                        <p>12 tháng gần nhất · Không tính đơn đã hủy</p>
                    </div>
                    <span class="dashboard-stat-icon"><i class="fa-solid fa-chart-line" aria-hidden="true"></i></span>
                </div>
                <div class="dashboard-chart-wrap">
                    <canvas id="revenueChart" role="img" aria-label="Biểu đồ giá trị đơn hàng theo tháng trong 12 tháng gần nhất"></canvas>
                </div>
                <p class="dashboard-stat-note mt-3 mb-0">
                    Tổng giá trị gồm các đơn chưa bị hủy, bao gồm đơn đang chờ xử lý.
                </p>
            </section>
        </div>
        <div class="col-12 col-xl-4">
            <section class="dashboard-panel">
                <div class="dashboard-panel-heading">
                    <div>
                        <h2>Tình trạng đơn hàng</h2>
                        <p>Số đơn hiện có theo trạng thái</p>
                    </div>
                    <span class="dashboard-stat-icon"><i class="fa-solid fa-list-check" aria-hidden="true"></i></span>
                </div>
                <?php
                $statusGroups = [
                    ['Pending', 'Chờ xác nhận', 'pending'],
                    ['Confirmed', 'Đã xác nhận', ''],
                    ['Shipping', 'Đang giao', 'shipping'],
                    ['Completed', 'Hoàn tất', 'completed'],
                    ['Cancelled', 'Đã hủy', 'cancelled']
                ];
                ?>
                <?php foreach ($statusGroups as [$status, $label, $dotClass]): ?>
                    <a class="dashboard-status-link" href="/admin/orders/?status=<?= rawurlencode($status) ?>">
                        <span>
                            <i class="dashboard-status-dot <?= $dotClass ?>" aria-hidden="true"></i>
                            <?= htmlspecialchars($label) ?>
                        </span>
                        <strong><?= number_format($statusCounts[$status] ?? 0) ?></strong>
                    </a>
                <?php endforeach; ?>
            </section>
        </div>
    </div>

    <p class="text-muted small mt-3 mb-0">
        Các chỉ số được tính trên toàn bộ đơn hàng, ngoại trừ đơn đã hủy.
    </p>
</main>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.8/dist/chart.umd.min.js"></script>
<script>
    const revenueCanvas = document.getElementById('revenueChart');
    const revenueData = {
        labels: <?= json_encode($chartLabels, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
        values: <?= json_encode($chartValues, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>
    };

    if (revenueCanvas && window.Chart) {
        Chart.defaults.font.family = getComputedStyle(revenueCanvas).fontFamily;
        new Chart(revenueCanvas, {
            type: 'bar',
            data: {
                labels: revenueData.labels,
                datasets: [{
                    label: 'Giá trị đơn hàng',
                    data: revenueData.values,
                    backgroundColor: 'rgba(37, 99, 235, 0.8)',
                    borderColor: '#2563eb',
                    borderWidth: 1,
                    borderRadius: 5,
                    maxBarThickness: 34
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { intersect: false, mode: 'index' },
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: context => ' ' + new Intl.NumberFormat('vi-VN').format(context.parsed.y) + ' đ'
                        }
                    }
                },
                scales: {
                    x: {
                        grid: { display: false },
                        ticks: { color: '#687b89', maxRotation: 0 }
                    },
                    y: {
                        beginAtZero: true,
                        grid: { color: '#edf2f6' },
                        ticks: {
                            color: '#687b89',
                            callback: value => new Intl.NumberFormat('vi-VN', {
                                notation: value >= 1000000 ? 'compact' : 'standard',
                                maximumFractionDigits: 1
                            }).format(value)
                        }
                    }
                }
            }
        });
    } else if (revenueCanvas) {
        revenueCanvas.insertAdjacentHTML(
            'afterend',
            '<p class="text-muted text-center mt-3">Không tải được thư viện biểu đồ. Vui lòng tải lại trang để thử lại.</p>'
        );
    }
</script>

<?php
require_once '/var/www/src/includes/admin/footer.php';
$recentResult->free();
$conn->close();
?>
