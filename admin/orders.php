<?php
$pageTitle = 'Quản Lý Đơn Hàng - Fast Food Admin';
$activeMenu = 'orders';
require_once __DIR__ . '/header.php';

$msg = '';
$msgType = 'success';

// Xử lý Cập nhật trạng thái đơn hàng
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $orderId   = (int)($_POST['order_id'] ?? 0);
    $newStatus = trim($_POST['status'] ?? '');

    $allowedStatuses = ['Pending', 'Processing', 'Delivered', 'Cancelled'];
    if ($orderId > 0 && in_array($newStatus, $allowedStatuses)) {
        $stmt = $db->prepare("UPDATE orders SET status = ? WHERE order_id = ?");
        $stmt->bind_param('si', $newStatus, $orderId);
        if ($stmt->execute()) {
            $_SESSION['flash_msg'] = "Đã cập nhật trạng thái đơn hàng #{$orderId} sang '{$newStatus}' thành công!";
            $_SESSION['flash_type'] = 'success';
        } else {
            $_SESSION['flash_msg'] = 'Lỗi cập nhật trạng thái đơn: ' . $db->error;
            $_SESSION['flash_type'] = 'danger';
        }
    }
    header('Location: orders.php' . (!empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : ''));
    exit;
}

// Lấy flash message nếu có
if (!empty($_SESSION['flash_msg'])) {
    $msg = $_SESSION['flash_msg'];
    $msgType = $_SESSION['flash_type'] ?? 'success';
    unset($_SESSION['flash_msg'], $_SESSION['flash_type']);
}

// Bộ lọc và tìm kiếm
$filterStatus = $_GET['status'] ?? 'all';
$search = trim($_GET['search'] ?? '');

$sql = "SELECT o.*, COALESCE(u.full_name, 'Khách') AS recipient_name
        FROM orders o
        LEFT JOIN users u ON o.user_id = u.user_id
        WHERE 1=1";
$params = [];
$types = '';

if ($filterStatus !== 'all') {
    $sql .= " AND o.status = ?";
    $params[] = $filterStatus;
    $types .= 's';
}

if ($search !== '') {
    $sql .= " AND (o.order_id = ? OR u.full_name LIKE ? OR o.phone_number LIKE ?)";
    $searchId = is_numeric($search) ? (int)$search : 0;
    $searchLike = '%' . $search . '%';
    $params[] = $searchId;
    $params[] = $searchLike;
    $params[] = $searchLike;
    $types .= 'iss';
}

$sql .= " ORDER BY o.order_date DESC, o.order_id DESC";
$stmt = $db->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$orders = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Đếm số lượng đơn theo từng trạng thái để làm badge tab
$countRes = $db->query("
    SELECT 
        COUNT(*) AS total_all,
        SUM(CASE WHEN status = 'Pending' THEN 1 ELSE 0 END) AS total_pending,
        SUM(CASE WHEN status = 'Processing' THEN 1 ELSE 0 END) AS total_processing,
        SUM(CASE WHEN status = 'Delivered' THEN 1 ELSE 0 END) AS total_delivered,
        SUM(CASE WHEN status = 'Cancelled' THEN 1 ELSE 0 END) AS total_cancelled
    FROM orders
")->fetch_assoc();
?>

<div class="page-header">
    <div>
        <h1>Quản Lý Đơn Đặt Hàng</h1>
        <p class="text-muted mb-0">Theo dõi thông tin nhận hàng, chi tiết các món khách chọn và xử lý quy trình giao đơn.</p>
    </div>
</div>

<!-- Flash Message -->
<?php if ($msg): ?>
<div class="alert alert-<?= $msgType ?> alert-dismissible fade show shadow-sm" role="alert">
    <i class="bi bi-<?= $msgType === 'success' ? 'check-circle-fill' : 'exclamation-triangle-fill' ?> me-2"></i>
    <?= htmlspecialchars($msg) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Đóng"></button>
</div>
<?php endif; ?>

<!-- Tabs lọc trạng thái nhanh -->
<div class="d-flex flex-wrap gap-2 mb-3">
    <a href="orders.php?status=all" class="btn btn-sm <?= $filterStatus === 'all' ? 'btn-danger' : 'btn-outline-secondary' ?>">
        Tất cả <span class="badge bg-light text-dark ms-1"><?= (int)($countRes['total_all'] ?? 0) ?></span>
    </a>
    <a href="orders.php?status=Pending" class="btn btn-sm <?= $filterStatus === 'Pending' ? 'btn-warning text-dark fw-bold' : 'btn-outline-secondary' ?>">
        Chờ xác nhận <span class="badge bg-light text-dark ms-1"><?= (int)($countRes['total_pending'] ?? 0) ?></span>
    </a>
    <a href="orders.php?status=Processing" class="btn btn-sm <?= $filterStatus === 'Processing' ? 'btn-info text-white fw-bold' : 'btn-outline-secondary' ?>">
        Đang xử lý / giao <span class="badge bg-light text-dark ms-1"><?= (int)($countRes['total_processing'] ?? 0) ?></span>
    </a>
    <a href="orders.php?status=Delivered" class="btn btn-sm <?= $filterStatus === 'Delivered' ? 'btn-success text-white fw-bold' : 'btn-outline-secondary' ?>">
        Đã hoàn tất <span class="badge bg-light text-dark ms-1"><?= (int)($countRes['total_delivered'] ?? 0) ?></span>
    </a>
    <a href="orders.php?status=Cancelled" class="btn btn-sm <?= $filterStatus === 'Cancelled' ? 'btn-dark text-white fw-bold' : 'btn-outline-secondary' ?>">
        Đã hủy <span class="badge bg-light text-dark ms-1"><?= (int)($countRes['total_cancelled'] ?? 0) ?></span>
    </a>
</div>

<!-- Thanh tìm kiếm -->
<div class="admin-card p-3 mb-4">
    <form method="GET" action="orders.php" class="row g-2 align-items-center">
        <?php if ($filterStatus !== 'all'): ?>
            <input type="hidden" name="status" value="<?= htmlspecialchars($filterStatus) ?>">
        <?php endif; ?>
        <div class="col-md-9">
            <div class="input-group input-group-sm">
                <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-muted"></i></span>
                <input type="text" name="search" class="form-control border-start-0" placeholder="Tìm theo Mã đơn (#ID), Tên người nhận hoặc Số điện thoại..." value="<?= htmlspecialchars($search) ?>">
            </div>
        </div>
        <div class="col-md-3 d-flex gap-1">
            <button type="submit" class="btn btn-sm btn-dark w-100">Tìm kiếm</button>
            <?php if ($search !== '' || $filterStatus !== 'all'): ?>
                <a href="orders.php" class="btn btn-sm btn-outline-secondary" title="Đặt lại"><i class="bi bi-arrow-counterclockwise"></i></a>
            <?php endif; ?>
        </div>
    </form>
</div>

<!-- Danh sách đơn hàng -->
<div class="admin-card p-0 overflow-hidden">
    <div class="table-responsive">
        <table class="table admin-table mb-0">
            <thead>
                <tr>
                    <th>Mã Đơn</th>
                    <th>Khách Hàng / Nhận Hàng</th>
                    <th>Địa Chỉ Giao Hàng</th>
                    <th>Tổng Tiền</th>
                    <th>Ngày Đặt</th>
                    <th>Trạng Thái</th>
                    <th class="text-end">Hành Động</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($orders)): ?>
                    <?php foreach ($orders as $ord): ?>
                        <?php
                        $st = $ord['status'];
                        $badgeClass = match ($st) {
                            'Pending'    => 'bg-warning text-dark',
                            'Processing' => 'bg-info text-white',
                            'Delivered'  => 'bg-success text-white',
                            'Cancelled'  => 'bg-danger text-white',
                            default      => 'bg-secondary text-white',
                        };
                        $statusVN = match ($st) {
                            'Pending'    => 'Chờ xác nhận',
                            'Processing' => 'Đang chế biến / giao',
                            'Delivered'  => 'Giao thành công',
                            'Cancelled'  => 'Đã hủy',
                            default      => $st,
                        };
                        ?>
                        <tr>
                            <td>
                                <strong class="text-dark fs-6">#<?= (int)$ord['order_id'] ?></strong>
                            </td>
                            <td>
                                <div class="fw-bold text-dark"><?= htmlspecialchars($ord['recipient_name']) ?></div>
                                <div class="small text-muted"><i class="bi bi-telephone me-1"></i><?= htmlspecialchars($ord['phone_number']) ?></div>
                                <?php if (!empty($ord['note'])): ?>
                                    <div class="small text-danger fst-italic"><i class="bi bi-chat-dots me-1"></i><?= htmlspecialchars($ord['note']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <small class="text-secondary d-inline-block" style="max-width: 280px; line-height: 1.3;">
                                    <?= htmlspecialchars($ord['shipping_address']) ?>
                                </small>
                            </td>
                            <td>
                                <strong class="text-danger fs-6"><?= money($ord['total_amount']) ?></strong>
                            </td>
                            <td>
                                <small class="text-muted"><?= date('H:i d/m/Y', strtotime($ord['order_date'])) ?></small>
                            </td>
                            <td>
                                <!-- Form cập nhật trạng thái nhanh -->
                                <form method="POST" action="orders.php<?= !empty($_SERVER['QUERY_STRING']) ? '?' . htmlspecialchars($_SERVER['QUERY_STRING']) : '' ?>" class="d-inline">
                                    <input type="hidden" name="update_status" value="1">
                                    <input type="hidden" name="order_id" value="<?= (int)$ord['order_id'] ?>">
                                    <select name="status" class="form-select form-select-sm fw-semibold <?= $badgeClass ?>" 
                                            style="width: 145px; font-size: 0.8rem;" 
                                            onchange="if(confirm('Bạn có muốn đổi trạng thái đơn #<?= (int)$ord['order_id'] ?> sang \'' + this.options[this.selectedIndex].text + '\'?')) this.form.submit(); else this.value='<?= $st ?>';">
                                        <option value="Pending" <?= $st === 'Pending' ? 'selected' : '' ?>>Chờ xác nhận</option>
                                        <option value="Processing" <?= $st === 'Processing' ? 'selected' : '' ?>>Đang xử lý</option>
                                        <option value="Delivered" <?= $st === 'Delivered' ? 'selected' : '' ?>>Đã giao hàng</option>
                                        <option value="Cancelled" <?= $st === 'Cancelled' ? 'selected' : '' ?>>Hủy đơn</option>
                                    </select>
                                </form>
                            </td>
                            <td class="text-end">
                                <a href="order_detail.php?id=<?= (int)$ord['order_id'] ?>" class="btn btn-sm btn-outline-primary d-inline-flex align-items-center gap-1 shadow-sm">
                                    <i class="bi bi-eye"></i> Xem món
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" class="text-center py-5 text-muted">
                            <i class="bi bi-receipt-cutoff fs-2 d-block mb-2 text-secondary"></i>
                            Không có đơn hàng nào trong mục này.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>