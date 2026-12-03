<?php
$pageTitle = 'Bảng Điều Khiển Quản Trị - Fast Food';
$activeMenu = 'dashboard';
require_once __DIR__ . '/header.php';

// 1. Thống kê doanh thu thực tế (chỉ tính các đơn đã giao thành công)
$revenueRes = $db->query("SELECT SUM(total_amount) AS total_revenue FROM orders WHERE status = 'Delivered'");
$totalRevenue = (float)($revenueRes->fetch_assoc()['total_revenue'] ?? 0);

// 2. Thống kê đơn hàng và trạng thái đơn
$orderRes = $db->query("
    SELECT 
        COUNT(*) AS total_orders,
        SUM(CASE WHEN status = 'Pending' THEN 1 ELSE 0 END) AS pending_orders,
        SUM(CASE WHEN status = 'Processing' THEN 1 ELSE 0 END) AS processing_orders,
        SUM(CASE WHEN status = 'Delivered' THEN 1 ELSE 0 END) AS delivered_orders,
        SUM(CASE WHEN status = 'Cancelled' THEN 1 ELSE 0 END) AS cancelled_orders
    FROM orders
");
$orderStats = $orderRes->fetch_assoc();
$totalOrders = (int)($orderStats['total_orders'] ?? 0);
$pendingOrders = (int)($orderStats['pending_orders'] ?? 0);
$processingOrders = (int)($orderStats['processing_orders'] ?? 0);
$deliveredOrders = (int)($orderStats['delivered_orders'] ?? 0);
$cancelledOrders = (int)($orderStats['cancelled_orders'] ?? 0);

// 3. Thống kê sản phẩm
$productRes = $db->query("
    SELECT 
        COUNT(*) AS total_products,
        SUM(CASE WHEN is_available = 1 THEN 1 ELSE 0 END) AS active_products,
        SUM(CASE WHEN is_available = 0 THEN 1 ELSE 0 END) AS hidden_products
    FROM products
");
$productStats = $productRes->fetch_assoc();
$totalProducts = (int)($productStats['total_products'] ?? 0);
$activeProducts = (int)($productStats['active_products'] ?? 0);
$hiddenProducts = (int)($productStats['hidden_products'] ?? 0);

// 4. Thống kê khách hàng (role_id = 2)
$userRes = $db->query("SELECT COUNT(*) AS total_users FROM users WHERE role_id = 2");
$totalUsers = (int)($userRes->fetch_assoc()['total_users'] ?? 0);

// 5. Lấy danh sách 6 đơn hàng mới nhất
$recentOrders = $db->query("
    SELECT o.order_id,
           COALESCE(u.full_name, 'Khách') AS recipient_name,
           o.phone_number AS recipient_phone,
           o.total_amount, o.status, o.order_date
    FROM orders o
    LEFT JOIN users u ON o.user_id = u.user_id
    ORDER BY o.order_date DESC, o.order_id DESC
    LIMIT 6
")->fetch_all(MYSQLI_ASSOC);
// 6. Thống kê sản phẩm theo từng danh mục
$categoryStats = $db->query("
    SELECT c.category_name, COUNT(p.product_id) AS product_count, c.image_url
    FROM categories c
    LEFT JOIN products p ON c.category_id = p.category_id
    GROUP BY c.category_id, c.category_name, c.image_url
    ORDER BY c.category_id
")->fetch_all(MYSQLI_ASSOC);
?>

<div class="page-header">
    <div>
        <h1>Bảng Điều Khiển Tổng Quan</h1>
        <p class="text-muted mb-0">Xin chào <strong><?= $adminName ?></strong>, chúc bạn một ngày làm việc hiệu quả!</p>
    </div>
    <div class="d-flex gap-2">
        <a href="products.php?action=new" class="btn btn-danger btn-sm d-flex align-items-center gap-1 shadow-sm">
            <i class="bi bi-plus-circle"></i> Thêm món ăn mới
        </a>
        <a href="orders.php" class="btn btn-outline-secondary btn-sm d-flex align-items-center gap-1">
            <i class="bi bi-cart"></i> Xem đơn hàng
        </a>
    </div>
</div>

<!-- 4 Thẻ Thống Kê Chính -->
<div class="row g-3 mb-4">
    <!-- Doanh thu -->
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div class="stat-icon" style="background: linear-gradient(135deg, #10b981, #059669);">
                <i class="bi bi-currency-dollar"></i>
            </div>
            <div class="stat-info">
                <h3><?= money($totalRevenue) ?></h3>
                <p>Tổng doanh thu thực tế</p>
            </div>
        </div>
    </div>

    <!-- Đơn hàng -->
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div class="stat-icon" style="background: linear-gradient(135deg, #3b82f6, #2563eb);">
                <i class="bi bi-receipt"></i>
            </div>
            <div class="stat-info">
                <h3><?= $totalOrders ?></h3>
                <p>Tổng số đơn đặt hàng</p>
            </div>
        </div>
    </div>

    <!-- Món ăn -->
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div class="stat-icon" style="background: linear-gradient(135deg, #f59e0b, #d97706);">
                <i class="bi bi-egg-fried"></i>
            </div>
            <div class="stat-info">
                <h3><?= $totalProducts ?></h3>
                <p>Tổng món ăn (<?= $activeProducts ?> đang bán)</p>
            </div>
        </div>
    </div>

    <!-- Khách hàng -->
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div class="stat-icon" style="background: linear-gradient(135deg, #8b5cf6, #7c3aed);">
                <i class="bi bi-people"></i>
            </div>
            <div class="stat-info">
                <h3><?= $totalUsers ?></h3>
                <p>Khách hàng đã đăng ký</p>
            </div>
        </div>
    </div>
</div>

<!-- Cảnh báo đơn chờ xử lý -->
<?php if ($pendingOrders > 0): ?>
<div class="alert alert-warning border-0 shadow-sm d-flex justify-content-between align-items-center mb-4 p-3 rounded-3">
    <div class="d-flex align-items-center gap-2">
        <i class="bi bi-exclamation-triangle-fill fs-4 text-warning"></i>
        <div>
            <strong>Có <?= $pendingOrders ?> đơn hàng mới đang chờ tiếp nhận!</strong>
            <div class="small text-muted">Vui lòng kiểm tra và chuyển trạng thái sang "Processing" để chuẩn bị chế biến món.</div>
        </div>
    </div>
    <a href="orders.php?status=Pending" class="btn btn-sm btn-dark text-nowrap">Xử lý ngay <i class="bi bi-arrow-right"></i></a>
</div>
<?php endif; ?>

<div class="row g-4">
    <!-- Cột trái: Đơn hàng mới nhất -->
    <div class="col-lg-8">
        <div class="admin-card">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="fw-bold mb-0 text-dark d-flex align-items-center gap-2">
                    <i class="bi bi-clock-history text-primary"></i> Đơn hàng vừa đặt gần đây
                </h5>
                <a href="orders.php" class="text-decoration-none small fw-semibold text-danger">Xem tất cả <i class="bi bi-arrow-right"></i></a>
            </div>

            <div class="table-responsive">
                <table class="table admin-table mb-0">
                    <thead>
                        <tr>
                            <th>Mã Đơn</th>
                            <th>Khách Hàng</th>
                            <th>Thời Gian</th>
                            <th>Tổng Tiền</th>
                            <th>Trạng Thái</th>
                            <th class="text-end">Chi Tiết</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($recentOrders)): ?>
                            <?php foreach ($recentOrders as $order): ?>
                                <?php
                                $status = $order['status'];
                                $badgeClass = match ($status) {
                                    'Pending'    => 'bg-warning text-dark',
                                    'Processing' => 'bg-info text-white',
                                    'Delivered'  => 'bg-success text-white',
                                    'Cancelled'  => 'bg-danger text-white',
                                    default      => 'bg-secondary text-white',
                                };
                                $statusVN = match ($status) {
                                    'Pending'    => 'Chờ xác nhận',
                                    'Processing' => 'Đang xử lý',
                                    'Delivered'  => 'Đã giao hàng',
                                    'Cancelled'  => 'Đã hủy',
                                    default      => $status,
                                };
                                ?>
                                <tr>
                                    <td><strong class="text-dark">#<?= (int)$order['order_id'] ?></strong></td>
                                    <td>
                                        <div class="fw-bold text-dark"><?= htmlspecialchars($order['recipient_name']) ?></div>
                                        <small class="text-muted"><?= htmlspecialchars($order['recipient_phone']) ?></small>
                                    </td>
                                    <td><small class="text-muted"><?= date('H:i d/m/Y', strtotime($order['order_date'])) ?></small></td>
                                    <td><strong class="text-danger"><?= money($order['total_amount']) ?></strong></td>
                                    <td><span class="badge <?= $badgeClass ?> rounded-pill px-2 py-1"><?= $statusVN ?></span></td>
                                    <td class="text-end">
                                        <a href="order_detail.php?id=<?= (int)$order['order_id'] ?>" class="btn btn-sm btn-light border" title="Xem chi tiết">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" class="text-center py-4 text-muted">Chưa có đơn hàng nào trong hệ thống.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Cột phải: Thống kê trạng thái đơn & Danh mục -->
    <div class="col-lg-4">
        <!-- Tiến độ trạng thái đơn -->
        <div class="admin-card mb-4">
            <h5 class="fw-bold mb-3 text-dark d-flex align-items-center gap-2">
                <i class="bi bi-pie-chart text-success"></i> Tỷ lệ trạng thái đơn
            </h5>
            
            <div class="mb-3">
                <div class="d-flex justify-content-between small mb-1">
                    <span><i class="bi bi-circle-fill text-warning me-1" style="font-size: 8px;"></i> Chờ xác nhận (Pending)</span>
                    <strong><?= $pendingOrders ?> đơn</strong>
                </div>
                <div class="progress" style="height: 6px;">
                    <div class="progress-bar bg-warning" style="width: <?= $totalOrders > 0 ? round(($pendingOrders / $totalOrders) * 100) : 0 ?>%"></div>
                </div>
            </div>

            <div class="mb-3">
                <div class="d-flex justify-content-between small mb-1">
                    <span><i class="bi bi-circle-fill text-info me-1" style="font-size: 8px;"></i> Đang chế biến / giao</span>
                    <strong><?= $processingOrders ?> đơn</strong>
                </div>
                <div class="progress" style="height: 6px;">
                    <div class="progress-bar bg-info" style="width: <?= $totalOrders > 0 ? round(($processingOrders / $totalOrders) * 100) : 0 ?>%"></div>
                </div>
            </div>

            <div class="mb-3">
                <div class="d-flex justify-content-between small mb-1">
                    <span><i class="bi bi-circle-fill text-success me-1" style="font-size: 8px;"></i> Đã giao hoàn tất</span>
                    <strong><?= $deliveredOrders ?> đơn</strong>
                </div>
                <div class="progress" style="height: 6px;">
                    <div class="progress-bar bg-success" style="width: <?= $totalOrders > 0 ? round(($deliveredOrders / $totalOrders) * 100) : 0 ?>%"></div>
                </div>
            </div>

            <div>
                <div class="d-flex justify-content-between small mb-1">
                    <span><i class="bi bi-circle-fill text-danger me-1" style="font-size: 8px;"></i> Đã hủy</span>
                    <strong><?= $cancelledOrders ?> đơn</strong>
                </div>
                <div class="progress" style="height: 6px;">
                    <div class="progress-bar bg-danger" style="width: <?= $totalOrders > 0 ? round(($cancelledOrders / $totalOrders) * 100) : 0 ?>%"></div>
                </div>
            </div>
        </div>

        <!-- Danh mục sản phẩm -->
        <div class="admin-card">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="fw-bold mb-0 text-dark d-flex align-items-center gap-2">
                    <i class="bi bi-tags text-warning"></i> Món ăn theo danh mục
                </h5>
                <a href="categories.php" class="text-decoration-none small fw-semibold text-danger">Quản lý</a>
            </div>

            <ul class="list-group list-group-flush">
                <?php foreach ($categoryStats as $cat): ?>
                    <li class="list-group-item d-flex justify-content-between align-items-center px-0 py-2 border-bottom">
                        <span class="d-flex align-items-center gap-2">
                            <i class="bi bi-check2-circle text-danger"></i> <?= htmlspecialchars($cat['category_name']) ?>
                        </span>
                        <span class="badge bg-light text-dark border rounded-pill"><?= (int)$cat['product_count'] ?> món</span>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>