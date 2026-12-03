<?php
$pageTitle = 'Chi Tiết Đơn Hàng - Fast Food Admin';
$activeMenu = 'orders';
require_once __DIR__ . '/header.php';

$orderId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($orderId <= 0) {
    header('Location: orders.php');
    exit;
}

$msg = '';
$msgType = 'success';

// Xử lý cập nhật trạng thái đơn (xử lý xong chuyển hướng để F5 không gửi lại form)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_order_status'])) {
    $newStatus = trim($_POST['status'] ?? '');
    $statusLabels = [
        'Pending'    => 'Chờ xác nhận',
        'Processing' => 'Đang xử lý',
        'Delivered'  => 'Đã giao thành công',
        'Cancelled'  => 'Đã hủy',
    ];

    if (isset($statusLabels[$newStatus])) {
        $stmt = $db->prepare("UPDATE orders SET status = ? WHERE order_id = ?");
        $stmt->bind_param('si', $newStatus, $orderId);
        if ($stmt->execute()) {
            $_SESSION['flash_msg'] = "Đã cập nhật trạng thái đơn hàng sang '{$statusLabels[$newStatus]}' thành công!";
            $_SESSION['flash_type'] = 'success';
        } else {
            $_SESSION['flash_msg'] = 'Lỗi cập nhật: ' . $db->error;
            $_SESSION['flash_type'] = 'danger';
        }
    } else {
        $_SESSION['flash_msg'] = 'Trạng thái không hợp lệ.';
        $_SESSION['flash_type'] = 'danger';
    }
    header('Location: order_detail.php?id=' . $orderId);
    exit;
}

// Lấy flash message nếu có
if (!empty($_SESSION['flash_msg'])) {
    $msg = $_SESSION['flash_msg'];
    $msgType = $_SESSION['flash_type'] ?? 'success';
    unset($_SESSION['flash_msg'], $_SESSION['flash_type']);
}

// Lấy thông tin đơn hàng và tài khoản người đặt
$stmt = $db->prepare("
    SELECT o.*, COALESCE(u.full_name, 'Khách') AS recipient_name, u.email AS user_email, u.full_name AS account_name
    FROM orders o
    LEFT JOIN users u ON o.user_id = u.user_id
    WHERE o.order_id = ?
    LIMIT 1
");
$stmt->bind_param('i', $orderId);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();

if (!$order) {
    echo '<div class="alert alert-danger">Đơn hàng không tồn tại! <a href="orders.php">Quay lại danh sách</a></div>';
    require_once __DIR__ . '/footer.php';
    exit;
}

// Lấy danh sách các món ăn trong đơn hàng
$itemStmt = $db->prepare("
    SELECT od.*, p.product_name AS current_pname, p.image_url, c.category_name
    FROM orderdetails od
    LEFT JOIN products p ON od.product_id = p.product_id
    LEFT JOIN categories c ON p.category_id = c.category_id
    WHERE od.order_id = ?
");
$itemStmt->bind_param('i', $orderId);
$itemStmt->execute();
$items = $itemStmt->get_result()->fetch_all(MYSQLI_ASSOC);

$st = $order['status'];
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

<style>
    @media print {
        .admin-sidebar, .admin-navbar, .no-print, .btn, .page-header a {
            display: none !important;
        }
        .admin-main {
            padding: 0 !important;
        }
        .admin-card {
            border: none !important;
            box-shadow: none !important;
            padding: 0 !important;
        }
    }
</style>

<div class="page-header no-print">
    <div class="d-flex align-items-center gap-3">
        <a href="orders.php" class="btn btn-outline-secondary btn-sm" title="Quay lại danh sách">
            <i class="bi bi-arrow-left"></i>
        </a>
        <div>
            <h1>Đơn Hàng #<?= (int)$order['order_id'] ?></h1>
            <p class="text-muted mb-0">Đặt lúc: <?= date('H:i d/m/Y', strtotime($order['order_date'])) ?></p>
        </div>
    </div>
    <div class="d-flex gap-2">
        <button onclick="window.print()" class="btn btn-outline-dark btn-sm d-flex align-items-center gap-1">
            <i class="bi bi-printer"></i> In phiếu đơn hàng
        </button>
    </div>
</div>

<?php if ($msg): ?>
<div class="alert alert-<?= $msgType ?> alert-dismissible fade show shadow-sm no-print" role="alert">
    <i class="bi bi-<?= $msgType === 'success' ? 'check-circle-fill' : 'exclamation-triangle-fill' ?> me-2"></i><?= htmlspecialchars($msg) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<div class="row g-4">
    <!-- Cột trái: Danh sách các món ăn đã gọi -->
    <div class="col-lg-8">
        <div class="admin-card">
            <h5 class="fw-bold mb-3 text-dark d-flex align-items-center gap-2">
                <i class="bi bi-bag-check text-danger"></i> Danh Sách Món Ăn Trong Đơn
            </h5>

            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="bg-light">
                        <tr>
                            <th style="width: 60px;">Ảnh</th>
                            <th>Món Ăn</th>
                            <th class="text-center">Đơn Giá</th>
                            <th class="text-center">Số Lượng</th>
                            <th class="text-end">Thành Tiền</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $calcTotal = 0;
                        foreach ($items as $it): 
                            $name = htmlspecialchars($it['product_name'] ?? $it['current_pname'] ?? 'Món ăn');
                            $price = (float)$it['unit_price'];
                            $qty = (int)$it['quantity'];
                            $subtotal = $price * $qty;
                            $calcTotal += $subtotal;
                            $imgSrc = !empty($it['image_url']) ? '../' . $it['image_url'] : '../img/favicon.png';
                            if (str_starts_with($it['image_url'] ?? '', 'http')) $imgSrc = $it['image_url'];
                        ?>
                        <tr>
                            <td>
                                <img src="<?= htmlspecialchars($imgSrc) ?>" alt="<?= $name ?>" class="thumb-img" onerror="this.onerror=null;this.src='../img/favicon.png';">
                            </td>
                            <td>
                                <div class="fw-bold text-dark"><?= $name ?></div>
                                <?php if (!empty($it['category_name'])): ?>
                                    <small class="text-muted"><?= htmlspecialchars($it['category_name']) ?></small>
                                <?php endif; ?>
                            </td>
                            <td class="text-center text-muted"><?= money($price) ?></td>
                            <td class="text-center fw-bold">x<?= $qty ?></td>
                            <td class="text-end fw-bold text-dark"><?= money($subtotal) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot class="border-top">
                        <tr>
                            <td colspan="4" class="text-end fw-semibold text-secondary pt-3">Tạm tính tiền món:</td>
                            <td class="text-end fw-bold text-dark pt-3"><?= money($calcTotal) ?></td>
                        </tr>
                        <tr>
                            <td colspan="4" class="text-end fw-semibold text-secondary">Phí giao hàng tận nơi:</td>
                            <td class="text-end fw-bold text-success">Miễn phí (0₫)</td>
                        </tr>
                        <tr>
                            <td colspan="4" class="text-end fs-5 fw-bold text-dark">Tổng Tiền Thanh Toán:</td>
                            <td class="text-end fs-5 fw-bold text-danger"><?= money($order['total_amount']) ?></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>

    <!-- Cột phải: Thông tin giao hàng & Xử lý đơn -->
    <div class="col-lg-4">
        <!-- Trạng thái và Thao tác -->
        <div class="admin-card mb-4 no-print">
            <h5 class="fw-bold mb-3 text-dark d-flex align-items-center gap-2">
                <i class="bi bi-gear text-primary"></i> Trạng Thái Đơn Hàng
            </h5>

            <div class="mb-3">
                <span class="text-muted d-block small mb-1">Hiện tại:</span>
                <span class="badge <?= $badgeClass ?> fs-6 px-3 py-2 rounded-pill"><?= $statusVN ?></span>
            </div>

            <form method="POST" action="order_detail.php?id=<?= $orderId ?>" class="border-top pt-3">
                <input type="hidden" name="update_order_status" value="1">
                <label class="form-label fw-semibold small">Chuyển sang trạng thái mới:</label>
                <div class="d-flex gap-2">
                    <select name="status" class="form-select form-select-sm">
                        <option value="Pending" <?= $st === 'Pending' ? 'selected' : '' ?>>Chờ xác nhận</option>
                        <option value="Processing" <?= $st === 'Processing' ? 'selected' : '' ?>>Đang xử lý / làm món</option>
                        <option value="Delivered" <?= $st === 'Delivered' ? 'selected' : '' ?>>Đã giao thành công</option>
                        <option value="Cancelled" <?= $st === 'Cancelled' ? 'selected' : '' ?>>Hủy đơn hàng</option>
                    </select>
                    <button type="submit" class="btn btn-sm btn-dark text-nowrap">Cập nhật</button>
                </div>
            </form>
        </div>

        <!-- Thông tin người nhận -->
        <div class="admin-card">
            <h5 class="fw-bold mb-3 text-dark d-flex align-items-center gap-2">
                <i class="bi bi-geo-alt text-danger"></i> Thông Tin Người Nhận
            </h5>

            <div class="mb-2">
                <span class="text-muted small d-block">Họ và tên người nhận:</span>
                <strong class="text-dark fs-6"><?= htmlspecialchars($order['recipient_name']) ?></strong>
            </div>

            <div class="mb-2">
                <span class="text-muted small d-block">Số điện thoại liên hệ:</span>
                <strong class="text-dark fs-6"><a href="tel:<?= htmlspecialchars($order['phone_number']) ?>" class="text-decoration-none text-danger"><?= htmlspecialchars($order['phone_number']) ?></a></strong>
            </div>

            <div class="mb-2">
                <span class="text-muted small d-block">Địa chỉ nhận hàng:</span>
                <span class="text-dark"><?= htmlspecialchars($order['shipping_address']) ?></span>
            </div>

            <?php if (!empty($order['note'])): ?>
            <div class="mb-3 p-2 rounded bg-light border border-warning-subtle">
                <span class="text-warning-emphasis small fw-bold d-block"><i class="bi bi-info-circle me-1"></i>Ghi chú của khách:</span>
                <span class="text-dark small"><?= htmlspecialchars($order['note']) ?></span>
            </div>
            <?php endif; ?>

            <hr class="my-3">

            <div class="mb-2">
                <span class="text-muted small d-block">Tài khoản đặt hàng:</span>
                <span class="text-dark fw-semibold"><?= htmlspecialchars($order['account_name'] ?? 'Khách vãng lai') ?></span>
                <?php if (!empty($order['user_email'])): ?>
                    <small class="text-muted d-block">(<?= htmlspecialchars($order['user_email']) ?>)</small>
                <?php endif; ?>
            </div>

            <div>
                <span class="text-muted small d-block">Hình thức thanh toán:</span>
                <span class="badge bg-light text-dark border px-2 py-1">Thanh toán khi nhận món (COD)</span>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>