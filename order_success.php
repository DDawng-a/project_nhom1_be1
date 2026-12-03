<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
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

$userId  = (int) $_SESSION['user_id'];
$orderId = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($orderId <= 0) {
    header('Location: orders.php');
    exit;
}

$stmt = $db->prepare("SELECT * FROM `orders` WHERE `order_id` = ? AND `user_id` = ? LIMIT 1");
$stmt->bind_param('ii', $orderId, $userId);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();

if (!$order) {
    header('Location: orders.php');
    exit;
}

$stmt2 = $db->prepare(
    "SELECT od.*, COALESCE(od.product_name, p.product_name) AS display_name, p.image_url
     FROM `orderdetails` od
     LEFT JOIN `products` p ON p.product_id = od.product_id
     WHERE od.order_id = ?"
);
$stmt2->bind_param('i', $orderId);
$stmt2->execute();
$details = $stmt2->get_result()->fetch_all(MYSQLI_ASSOC);

$pageTitle   = 'Đặt hàng thành công - Fast Food';
$currentPage = 'orders';
require_once 'header.php';
?>

<header class="page-head">
    <div class="container text-center">
        <div style="font-size:4rem;color:#4caf50"><i class="bi bi-check-circle-fill"></i></div>
        <h1 class="script mt-2">Đặt hàng thành công!</h1>
        <p class="text-muted-2">Cảm ơn bạn đã đặt hàng. Chúng tôi sẽ giao trong thời gian sớm nhất.</p>
    </div>
</header>

<section class="section pt-4">
    <div class="container" style="max-width:720px">
        <div style="background:var(--panel);border:1px solid var(--line);border-radius:var(--radius);padding:2rem">
            <div class="row g-3 mb-4">
                <div class="col-6">
                    <p style="color:var(--muted);margin:0;font-size:.85rem">Mã đơn hàng</p>
                    <strong style="color:var(--mustard);font-size:1.1rem">#<?= $orderId ?></strong>
                </div>
                <div class="col-6">
                    <p style="color:var(--muted);margin:0;font-size:.85rem">Ngày đặt</p>
                    <strong><?= date('d/m/Y H:i', strtotime($order['order_date'])) ?></strong>
                </div>
                <div class="col-6">
                    <p style="color:var(--muted);margin:0;font-size:.85rem">Trạng thái</p>
                    <span class="badge" style="background:var(--mustard);color:#000"><?= htmlspecialchars($order['status'], ENT_QUOTES, 'UTF-8') ?></span>
                </div>
                <div class="col-6">
                    <p style="color:var(--muted);margin:0;font-size:.85rem">Thanh toán</p>
                    <strong>COD - Thanh toán khi nhận</strong>
                </div>
            </div>

            <hr style="border-color:var(--line)">

            <h5 style="color:var(--bun)" class="mb-2"><i class="bi bi-geo-alt me-2"></i>Thông tin giao hàng</h5>
            <p style="color:var(--muted);margin:0">
                <strong style="color:var(--bun)"><?= htmlspecialchars($order['phone_number'], ENT_QUOTES, 'UTF-8') ?></strong><br>
                <?= htmlspecialchars($order['shipping_address'], ENT_QUOTES, 'UTF-8') ?>
                <?php if (!empty($order['note'])): ?>
                    <br><em>Ghi chú: <?= htmlspecialchars($order['note'], ENT_QUOTES, 'UTF-8') ?></em>
                <?php endif; ?>
            </p>

            <hr style="border-color:var(--line)">

            <h5 style="color:var(--bun)" class="mb-3"><i class="bi bi-bag me-2"></i>Sản phẩm đã đặt</h5>
            <?php foreach ($details as $d): ?>
                <?php $img = htmlspecialchars(!empty($d['image_url']) ? $d['image_url'] : 'img/favicon.png', ENT_QUOTES, 'UTF-8'); ?>
                <div class="d-flex align-items-center gap-3 mb-2">
                    <img src="<?= $img ?>"
                         width="48" height="48"
                         style="object-fit:contain;background:#e7e6e6;border-radius:8px;padding:4px"
                         onerror="this.onerror=null;this.src='img/favicon.png'">
                    <div class="flex-grow-1">
                        <strong><?= htmlspecialchars($d['display_name'] ?? 'Sản phẩm', ENT_QUOTES, 'UTF-8') ?></strong><br>
                        <small style="color:var(--muted)">× <?= (int) $d['quantity'] ?> &nbsp;<?= format_vnd($d['unit_price']) ?>/món</small>
                    </div>
                    <span style="color:var(--mustard);font-weight:700"><?= format_vnd($d['unit_price'] * $d['quantity']) ?></span>
                </div>
            <?php endforeach; ?>

            <hr style="border-color:var(--line)">
            <div class="d-flex justify-content-between" style="color:var(--mustard);font-size:1.2rem;font-weight:700">
                <span>Tổng cộng</span>
                <span><?= format_vnd($order['total_amount']) ?></span>
            </div>
        </div>

        <div class="d-flex flex-wrap gap-3 justify-content-center mt-4">
            <a href="orders.php" class="btn btn-outline-bun">
                <i class="bi bi-clock-history me-2"></i>Xem lịch sử đơn hàng
            </a>
            <a href="index.php" class="btn btn-ketchup">
                <i class="bi bi-house me-2"></i>Tiếp tục mua hàng
            </a>
        </div>
    </div>
</section>

<?php require_once 'footer.php'; ?>