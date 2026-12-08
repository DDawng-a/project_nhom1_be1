<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php?redirect=shipper.php');
    exit;
}

if ((int) ($_SESSION['role_id'] ?? 0) !== 3) {
    header('Location: index.php');
    exit;
}

require_once __DIR__ . '/models/config.php';
require_once __DIR__ . '/models/db.php';

if (!function_exists('format_vnd')) {
    function format_vnd($amount): string
    {
        return number_format((float) $amount, 0, ',', '.') . '₫';
    }
}

new Db();
$db = Db::$connection;

$shipperId = (int) $_SESSION['user_id'];
$msg = '';
$msgType = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $orderId = (int) ($_POST['order_id'] ?? 0);

    // 1. Tiếp nhận đơn hàng: gán shipper_id = $shipperId
    if (isset($_POST['accept_order']) && $orderId > 0) {
        $upd = $db->prepare(
            "UPDATE `orders`
             SET `status` = 'Processing', `shipper_id` = ?
             WHERE `order_id` = ? AND `status` = 'Pending'"
        );
        $upd->bind_param('ii', $shipperId, $orderId);
        if ($upd->execute() && $upd->affected_rows > 0) {
            $_SESSION['shipper_msg'] = "Đã tiếp nhận đơn hàng #{$orderId}. Hãy tiến hành giao hàng!";
            $_SESSION['shipper_type'] = 'info';
        } else {
            $_SESSION['shipper_msg'] = "Đơn #{$orderId} đã có shipper khác tiếp nhận hoặc không còn chờ giao.";
            $_SESSION['shipper_type'] = 'warning';
        }
        header('Location: shipper.php?tab=delivering');
        exit;
    }

    // 2. Hoàn thành đơn hàng: chỉ shipper đã nhận đơn mới được xác nhận hoàn thành
    if (isset($_POST['complete_order']) && $orderId > 0) {
        $upd = $db->prepare(
            "UPDATE `orders`
             SET `status` = 'Delivered'
             WHERE `order_id` = ? AND `status` = 'Processing' AND `shipper_id` = ?"
        );
        $upd->bind_param('ii', $orderId, $shipperId);
        if ($upd->execute() && $upd->affected_rows > 0) {
            $_SESSION['shipper_msg'] = "Đã hoàn thành đơn hàng #{$orderId} (Đã giao hàng)!";
            $_SESSION['shipper_type'] = 'success';
        } else {
            $_SESSION['shipper_msg'] = "Bạn không thể hoàn thành đơn #{$orderId} (đơn do shipper khác phụ trách hoặc đã hoàn tất).";
            $_SESSION['shipper_type'] = 'warning';
        }
        header('Location: shipper.php?tab=delivered');
        exit;
    }
}

if (!empty($_SESSION['shipper_msg'])) {
    $msg = $_SESSION['shipper_msg'];
    $msgType = $_SESSION['shipper_type'] ?? 'success';
    unset($_SESSION['shipper_msg'], $_SESSION['shipper_type']);
}

$tab = $_GET['tab'] ?? 'pending';

if ($tab === 'delivering') {
    $stmt = $db->prepare("
        SELECT o.*, COALESCE(u.full_name, 'Khách hàng') AS customer_name, s.full_name AS shipper_name
        FROM `orders` o
        LEFT JOIN `users` u ON o.user_id = u.user_id
        LEFT JOIN `users` s ON o.shipper_id = s.user_id
        WHERE o.status = 'Processing' AND o.shipper_id = ?
        ORDER BY o.order_date DESC, o.order_id DESC
    ");
    $stmt->bind_param('i', $shipperId);
} elseif ($tab === 'delivered') {
    $stmt = $db->prepare("
        SELECT o.*, COALESCE(u.full_name, 'Khách hàng') AS customer_name, s.full_name AS shipper_name
        FROM `orders` o
        LEFT JOIN `users` u ON o.user_id = u.user_id
        LEFT JOIN `users` s ON o.shipper_id = s.user_id
        WHERE o.status = 'Delivered' AND o.shipper_id = ?
        ORDER BY o.order_date DESC, o.order_id DESC
    ");
    $stmt->bind_param('i', $shipperId);
} else {
    $stmt = $db->prepare("
        SELECT o.*, COALESCE(u.full_name, 'Khách hàng') AS customer_name, s.full_name AS shipper_name
        FROM `orders` o
        LEFT JOIN `users` u ON o.user_id = u.user_id
        LEFT JOIN `users` s ON o.shipper_id = s.user_id
        WHERE o.status = 'Pending'
        ORDER BY o.order_date DESC, o.order_id DESC
    ");
}

$stmt->execute();
$orders = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$pageTitle = 'Giao hàng (Shipper) - Fast Food';
$currentPage = 'shipper';
require_once 'header.php';
?>

<header class="page-head">
    <div class="container">
        <h1 class="script">Khu vực Shipper</h1>
        <p class="text-muted-2 mb-0">Tiếp nhận đơn mới và xác nhận hoàn thành giao hàng</p>
    </div>
</header>

<section class="section pt-4">
    <div class="container">
        <?php if ($msg): ?>
            <div class="alert alert-<?= htmlspecialchars($msgType, ENT_QUOTES, 'UTF-8') ?> alert-dismissible fade show"
                role="alert">
                <?= htmlspecialchars($msg, ENT_QUOTES, 'UTF-8') ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="d-flex flex-wrap gap-2 mb-4">
            <a href="shipper.php?tab=pending"
                class="btn btn-sm <?= $tab === 'pending' ? 'btn-ketchup' : 'btn-outline-bun' ?>">
                Đơn chờ tiếp nhận
            </a>
            <a href="shipper.php?tab=delivering"
                class="btn btn-sm <?= $tab === 'delivering' ? 'btn-ketchup' : 'btn-outline-bun' ?>">
                Đơn tôi đang giao
            </a>
            <a href="shipper.php?tab=delivered"
                class="btn btn-sm <?= $tab === 'delivered' ? 'btn-ketchup' : 'btn-outline-bun' ?>">
                Đơn tôi đã giao
            </a>
        </div>

        <?php if (empty($orders)): ?>
            <div class="empty-state py-5">
                <p class="mb-0">Hiện chưa có đơn hàng nào trong mục này.</p>
            </div>
        <?php else: ?>
            <div class="row g-4">
                <?php foreach ($orders as $ord): ?>
                    <?php
                    $oid = (int) $ord['order_id'];
                    $st = $ord['status'];
                    $stLabel = match ($st) {
                        'Pending' => 'Chờ tiếp nhận',
                        'Processing' => 'Đang giao',
                        'Delivered' => 'Đã giao hàng',
                        'Cancelled' => 'Đã hủy',
                        default => $st,
                    };
                    $badgeBg = match ($st) {
                        'Pending' => '#f2b134',
                        'Processing' => '#0d6efd',
                        'Delivered' => '#198754',
                        default => '#6c757d',
                    };
                    $badgeClr = ($st === 'Pending') ? '#000' : '#fff';
                    ?>
                    <div class="col-md-6">
                        <div
                            style="background:var(--panel);border:1px solid var(--line);border-radius:var(--radius);padding:1.5rem;height:100%;display:flex;flex-direction:column;justify-content:space-between">
                            <div>
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <strong style="color:var(--mustard);font-size:1.15rem">Đơn #<?= $oid ?></strong>
                                    <span class="badge" style="background:<?= $badgeBg ?>;color:<?= $badgeClr ?>">
                                        <?= htmlspecialchars($stLabel, ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                </div>
                                <p class="mb-1" style="color:var(--bun)">
                                    <i class="bi bi-person me-2"></i>Khách:
                                    <strong><?= htmlspecialchars($ord['customer_name'], ENT_QUOTES, 'UTF-8') ?></strong>
                                </p>
                                <?php if (!empty($ord['shipper_name'])): ?>
                                    <p class="mb-1" style="color:var(--bun)">
                                        <i class="bi bi-truck me-2"></i>Người giao:
                                        <strong><?= htmlspecialchars($ord['shipper_name'], ENT_QUOTES, 'UTF-8') ?></strong>
                                    </p>
                                <?php endif; ?>
                                <p class="mb-1" style="color:var(--muted)">
                                    <i class="bi bi-telephone me-2"></i>
                                    <a href="tel:<?= htmlspecialchars($ord['phone_number'], ENT_QUOTES, 'UTF-8') ?>"
                                        style="color:var(--mustard)">
                                        <?= htmlspecialchars($ord['phone_number'], ENT_QUOTES, 'UTF-8') ?>
                                    </a>
                                </p>
                                <p class="mb-2" style="color:var(--muted)">
                                    <i
                                        class="bi bi-geo-alt me-2"></i><?= htmlspecialchars($ord['shipping_address'], ENT_QUOTES, 'UTF-8') ?>
                                </p>
                                <?php if (!empty($ord['latitude']) && !empty($ord['longitude'])): ?>
                                    <p class="mb-2">
                                        <a target="_blank" rel="noopener"
                                            href="https://www.openstreetmap.org/?mlat=<?= urlencode($ord['latitude']) ?>&mlon=<?= urlencode($ord['longitude']) ?>#map=17/<?= urlencode($ord['latitude']) ?>/<?= urlencode($ord['longitude']) ?>"
                                            style="color:var(--mustard);font-size:.88rem">
                                            <i class="bi bi-map me-1"></i>Xem vị trí ghim trên bản đồ
                                        </a>
                                    </p>
                                <?php endif; ?>
                                <?php if (!empty($ord['note'])): ?>
                                    <p class="mb-2" style="color:var(--muted);font-size:.9rem">
                                        <i class="bi bi-chat-left-text me-2"></i>Ghi chú:
                                        <?= htmlspecialchars($ord['note'], ENT_QUOTES, 'UTF-8') ?>
                                    </p>
                                <?php endif; ?>
                            </div>

                            <div class="pt-3 mt-2 d-flex justify-content-between align-items-center"
                                style="border-top:1px solid var(--line)">
                                <strong
                                    style="color:var(--mustard);font-size:1.1rem"><?= format_vnd($ord['total_amount']) ?></strong>

                                <?php if ($st === 'Pending'): ?>
                                    <form method="post" class="d-inline">
                                        <input type="hidden" name="accept_order" value="1">
                                        <input type="hidden" name="order_id" value="<?= $oid ?>">
                                        <button type="submit" class="btn btn-warning btn-sm text-dark fw-semibold">
                                            <i class="bi bi-box-arrow-in-right me-1"></i>Tiếp nhận đơn hàng
                                        </button>
                                    </form>
                                <?php elseif ($st === 'Processing'): ?>
                                    <form method="post" class="d-inline"
                                        onsubmit="return confirm('Xác nhận đã giao xong đơn #<?= $oid ?>?');">
                                        <input type="hidden" name="complete_order" value="1">
                                        <input type="hidden" name="order_id" value="<?= $oid ?>">
                                        <button type="submit" class="btn btn-success btn-sm">
                                            <i class="bi bi-check2-circle me-1"></i>Hoàn thành đơn hàng
                                        </button>
                                    </form>
                                <?php elseif ($st === 'Delivered'): ?>
                                    <span class="text-success small fw-semibold"><i class="bi bi-check-all me-1"></i>Đã giao
                                        hàng</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require_once 'footer.php'; ?>