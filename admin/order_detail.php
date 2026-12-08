<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id']) || (int) ($_SESSION['role_id'] ?? 0) !== 1) {
    $redirectUrl = '../login.php?redirect=' . urlencode($_SERVER['REQUEST_URI']);
    header('Location: ' . $redirectUrl);
    exit;
}

require_once __DIR__ . '/../models/config.php';
require_once __DIR__ . '/../models/db.php';

new Db();
$db = Db::$connection;

if (!function_exists('money')) {
    function money($n): string
    {
        return number_format((float) $n, 0, ',', '.') . '₫';
    }
}

$orderId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($orderId <= 0) {
    header('Location: orders.php');
    exit;
}

// Xử lý cập nhật trạng thái đơn trước khi xuất HTML
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_order_status'])) {
    $newStatus = trim($_POST['status'] ?? '');
    $statusLabels = [
        'Pending' => 'Chờ xác nhận',
        'Processing' => 'Đang xử lý',
        'Delivered' => 'Đã giao hàng',
        'Cancelled' => 'Đã hủy',
    ];

    if (isset($statusLabels[$newStatus])) {
        $stmt = $db->prepare("UPDATE `orders` SET `status` = ? WHERE `order_id` = ?");
        $stmt->bind_param('si', $newStatus, $orderId);
        if ($stmt->execute()) {
            $_SESSION['flash_msg'] = "Đã cập nhật trạng thái đơn hàng #{$orderId} sang '{$statusLabels[$newStatus]}' thành công!";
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

$pageTitle = 'Chi Tiết Đơn Hàng - Fast Food Admin';
$activeMenu = 'orders';
require_once __DIR__ . '/header.php';

$msg = '';
$msgType = 'success';
if (!empty($_SESSION['flash_msg'])) {
    $msg = $_SESSION['flash_msg'];
    $msgType = $_SESSION['flash_type'] ?? 'success';
    unset($_SESSION['flash_msg'], $_SESSION['flash_type']);
}

// Lấy thông tin đơn hàng và tài khoản người đặt
$stmt = $db->prepare(" SELECT o.*, COALESCE(u.full_name, 'Khách') AS recipient_name, u.email AS user_email, u.full_name AS account_name, s.full_name AS shipper_name, s.phone AS shipper_phone
    FROM `orders` o
    LEFT JOIN `users` u ON o.user_id = u.user_id
    LEFT JOIN `users` s ON o.shipper_id = s.user_id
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
    FROM `orderdetails` od
    LEFT JOIN `products` p ON od.product_id = p.product_id
    LEFT JOIN `categories` c ON p.category_id = c.category_id
    WHERE od.order_id = ?
");
$itemStmt->bind_param('i', $orderId);
$itemStmt->execute();
$items = $itemStmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Lấy đánh giá đơn hàng (nếu bảng order_reviews tồn tại và đã có đánh giá)
$review = null;
$chkRevTable = $db->query("SHOW TABLES LIKE 'order_reviews'");
if ($chkRevTable && $chkRevTable->num_rows > 0) {
    $revStmt = $db->prepare("SELECT `rating`, `comment`, `created_at` FROM `order_reviews` WHERE `order_id` = ? LIMIT 1");
    $revStmt->bind_param('i', $orderId);
    $revStmt->execute();
    $review = $revStmt->get_result()->fetch_assoc() ?: null;
}

$st = $order['status'];
$badgeClass = match ($st) {
    'Pending' => 'bg-warning text-dark',
    'Processing' => 'bg-info text-white',
    'Delivered' => 'bg-success text-white',
    'Cancelled' => 'bg-danger text-white',
    default => 'bg-secondary text-white',
};
$statusVN = match ($st) {
    'Pending' => 'Chờ xác nhận',
    'Processing' => 'Đang chế biến / giao',
    'Delivered' => 'Đã giao hàng',
    'Cancelled' => 'Đã hủy',
    default => $st,
};
?>

<style>
    @media print {

        .admin-sidebar,
        .admin-navbar,
        .no-print,
        .btn,
        .page-header a {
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
            <h1>Đơn Hàng #<?= (int) $order['order_id'] ?></h1>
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
    <div class="alert alert-<?= htmlspecialchars($msgType, ENT_QUOTES, 'UTF-8') ?> alert-dismissible fade show shadow-sm no-print"
        role="alert">
        <i
            class="bi bi-<?= $msgType === 'success' ? 'check-circle-fill' : 'exclamation-triangle-fill' ?> me-2"></i><?= htmlspecialchars($msg, ENT_QUOTES, 'UTF-8') ?>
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
                            $name = htmlspecialchars($it['product_name'] ?? $it['current_pname'] ?? 'Món ăn', ENT_QUOTES, 'UTF-8');
                            $price = (float) $it['unit_price'];
                            $qty = (int) $it['quantity'];
                            $subtotal = $price * $qty;
                            $calcTotal += $subtotal;
                            $imgSrc = !empty($it['image_url']) ? '../' . $it['image_url'] : '../img/favicon.png';
                            if (str_starts_with($it['image_url'] ?? '', 'http')) {
                                $imgSrc = $it['image_url'];
                            }
                            ?>
                            <tr>
                                <td>
                                    <img src="<?= htmlspecialchars($imgSrc, ENT_QUOTES, 'UTF-8') ?>" alt="<?= $name ?>"
                                        class="thumb-img" onerror="this.onerror=null;this.src='../img/favicon.png';">
                                </td>
                                <td>
                                    <div class="fw-bold text-dark"><?= $name ?></div>
                                    <?php if (!empty($it['category_name'])): ?>
                                        <small
                                            class="text-muted"><?= htmlspecialchars($it['category_name'], ENT_QUOTES, 'UTF-8') ?></small>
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
                            <td colspan="4" class="text-end fw-semibold text-secondary">Phí giao hàng / phụ thu (nếu
                                có):</td>
                            <td class="text-end fw-bold text-secondary">
                                <?= money(max(0, (float) $order['total_amount'] - $calcTotal)) ?>
                            </td>
                        </tr>
                        <tr>
                            <td colspan="4" class="text-end fs-5 fw-bold text-dark">Tổng Tiền Thanh Toán:</td>
                            <td class="text-end fs-5 fw-bold text-danger"><?= money($order['total_amount']) ?></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <?php if ($review): ?>
            <div class="admin-card">
                <h5 class="fw-bold mb-2 text-dark d-flex align-items-center gap-2">
                    <i class="bi bi-star-fill text-warning"></i> Đánh Giá Từ Khách Hàng
                </h5>
                <div class="mb-1">
                    <strong>Số sao:</strong> <?= (int) $review['rating'] ?> / 5 sao
                    <small class="text-muted ms-2">(<?= date('H:i d/m/Y', strtotime($review['created_at'])) ?>)</small>
                </div>
                <p class="mb-0 text-secondary"><?= nl2br(htmlspecialchars($review['comment'] ?? '', ENT_QUOTES, 'UTF-8')) ?>
                </p>
            </div>
        <?php endif; ?>
    </div>

    <!-- Cột phải: Thông tin giao hàng & Xử lý đơn -->
    <div class="col-lg-4">
        <div class="admin-card mb-4 no-print">
            <h5 class="fw-bold mb-3 text-dark d-flex align-items-center gap-2">
                <i class="bi bi-gear text-primary"></i> Trạng Thái Đơn Hàng
            </h5>

            <div class="mb-3">
                <span class="text-muted d-block small mb-1">Hiện tại:</span>
                <span
                    class="badge <?= $badgeClass ?> fs-6 px-3 py-2 rounded-pill"><?= htmlspecialchars($statusVN, ENT_QUOTES, 'UTF-8') ?></span>
            </div>

            <form method="POST" action="order_detail.php?id=<?= $orderId ?>" class="border-top pt-3">
                <input type="hidden" name="update_order_status" value="1">
                <label class="form-label fw-semibold small">Chuyển sang trạng thái mới:</label>
                <div class="d-flex gap-2">
                    <select name="status" class="form-select form-select-sm">
                        <option value="Pending" <?= $st === 'Pending' ? 'selected' : '' ?>>Chờ xác nhận</option>
                        <option value="Processing" <?= $st === 'Processing' ? 'selected' : '' ?>>Đang xử lý / làm món
                        </option>
                        <option value="Delivered" <?= $st === 'Delivered' ? 'selected' : '' ?>>Đã giao hàng</option>
                        <option value="Cancelled" <?= $st === 'Cancelled' ? 'selected' : '' ?>>Hủy đơn hàng</option>
                    </select>
                    <button type="submit" class="btn btn-sm btn-dark text-nowrap">Cập nhật</button>
                </div>
            </form>
        </div>

        <div class="admin-card">
            <h5 class="fw-bold mb-3 text-dark d-flex align-items-center gap-2">
                <i class="bi bi-geo-alt text-danger"></i> Thông Tin Người Nhận
            </h5>

            <div class="mb-2">
                <span class="text-muted small d-block">Họ và tên người nhận:</span>
                <strong
                    class="text-dark fs-6"><?= htmlspecialchars($order['recipient_name'], ENT_QUOTES, 'UTF-8') ?></strong>
            </div>

            <div class="mb-2">
                <span class="text-muted small d-block">Số điện thoại liên hệ:</span>
                <strong class="text-dark fs-6"><a
                        href="tel:<?= htmlspecialchars($order['phone_number'], ENT_QUOTES, 'UTF-8') ?>"
                        class="text-decoration-none text-danger"><?= htmlspecialchars($order['phone_number'], ENT_QUOTES, 'UTF-8') ?></a></strong>
            </div>

            <div class="mb-2">
                <span class="text-muted small d-block">Địa chỉ nhận hàng:</span>
                <span class="text-dark"><?= htmlspecialchars($order['shipping_address'], ENT_QUOTES, 'UTF-8') ?></span>
                <?php if (!empty($order['latitude']) && !empty($order['longitude'])): ?>
                    <div class="mt-1">
                        <a target="_blank" rel="noopener" class="small text-primary text-decoration-none"
                            href="https://www.openstreetmap.org/?mlat=<?= urlencode($order['latitude']) ?>&mlon=<?= urlencode($order['longitude']) ?>#map=17/<?= urlencode($order['latitude']) ?>/<?= urlencode($order['longitude']) ?>">
                            <i class="bi bi-map me-1"></i>Xem vị trí trên bản đồ
                        </a>
                    </div>
                <?php endif; ?>
            </div>

            <?php if (!empty($order['note'])): ?>
                <div class="mb-3 p-2 rounded bg-light border border-warning-subtle">
                    <span class="text-warning-emphasis small fw-bold d-block"><i class="bi bi-info-circle me-1"></i>Ghi chú
                        của khách:</span>
                    <span class="text-dark small"><?= htmlspecialchars($order['note'], ENT_QUOTES, 'UTF-8') ?></span>
                </div>
            <?php endif; ?>

            <hr class="my-3">

            <div class="mb-2">
                <span class="text-muted small d-block">Tài khoản đặt hàng:</span>
                <span
                    class="text-dark fw-semibold"><?= htmlspecialchars($order['account_name'] ?? 'Khách vãng lai', ENT_QUOTES, 'UTF-8') ?></span>
                <?php if (!empty($order['user_email'])): ?>
                    <small
                        class="text-muted d-block">(<?= htmlspecialchars($order['user_email'], ENT_QUOTES, 'UTF-8') ?>)</small>
                <?php endif; ?>
            </div>

            <div>
                <span class="text-muted small d-block">Hình thức thanh toán:</span>
                <span class="badge bg-light text-dark border px-2 py-1">Thanh toán khi nhận món (COD)</span>
            </div>
            <div class="mb-2">
                <span class="text-muted small d-block">Shipper phụ trách giao:</span>
                <?php if (!empty($order['shipper_name'])): ?>
                    <strong class="text-dark"><i
                            class="bi bi-truck text-primary me-1"></i><?= htmlspecialchars($order['shipper_name'], ENT_QUOTES, 'UTF-8') ?></strong>
                    <?php if (!empty($order['shipper_phone'])): ?>
                        <small class="text-muted d-block">SĐT Shipper:
                            <?= htmlspecialchars($order['shipper_phone'], ENT_QUOTES, 'UTF-8') ?></small>
                    <?php endif; ?>
                <?php else: ?>
                    <span class="text-muted fst-italic small">Chưa có shipper tiếp nhận</span>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>