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

$userId = (int) $_SESSION['user_id'];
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

$reviewMsg = '';
$reviewMsgType = 'success';

// Xử lý gửi đánh giá khi đơn đã giao hàng
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_review'])) {
    if ($order['status'] !== 'Delivered') {
        $reviewMsg = 'Chỉ có thể đánh giá sau khi đơn hàng đã được giao hàng.';
        $reviewMsgType = 'warning';
    } else {
        $rating = (int) ($_POST['rating'] ?? 0);
        $comment = trim($_POST['comment'] ?? '');

        if ($rating < 1 || $rating > 5) {
            $reviewMsg = 'Vui lòng chọn số sao từ 1 đến 5.';
            $reviewMsgType = 'danger';
        } else {
            $stmtRev = $db->prepare("
                INSERT INTO `order_reviews` (`order_id`, `user_id`, `rating`, `comment`)
                VALUES (?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE `rating` = VALUES(`rating`), `comment` = VALUES(`comment`), `created_at` = CURRENT_TIMESTAMP
            ");
            $stmtRev->bind_param('iiis', $orderId, $userId, $rating, $comment);
            if ($stmtRev->execute()) {
                $reviewMsg = 'Cảm ơn bạn đã đánh giá đơn hàng!';
                $reviewMsgType = 'success';
            } else {
                $reviewMsg = 'Không thể lưu đánh giá lúc này, vui lòng thử lại.';
                $reviewMsgType = 'danger';
            }
        }
    }
}

// Lấy đánh giá hiện tại của đơn (nếu đã có)
$existingReview = null;
$chkRev = $db->prepare("SELECT `rating`, `comment`, `created_at` FROM `order_reviews` WHERE `order_id` = ? AND `user_id` = ? LIMIT 1");
$chkRev->bind_param('ii', $orderId, $userId);
$chkRev->execute();
$existingReview = $chkRev->get_result()->fetch_assoc() ?: null;

$stmt2 = $db->prepare(
    "SELECT od.*, COALESCE(od.product_name, p.product_name) AS display_name, p.image_url
     FROM `orderdetails` od
     LEFT JOIN `products` p ON p.product_id = od.product_id
     WHERE od.order_id = ?"
);
$stmt2->bind_param('i', $orderId);
$stmt2->execute();
$details = $stmt2->get_result()->fetch_all(MYSQLI_ASSOC);

$statusColors = [
    'Pending' => ['#f2b134', '#000'],
    'Processing' => ['#0d6efd', '#fff'],
    'Delivered' => ['#198754', '#fff'],
    'Cancelled' => ['#dc3545', '#fff'],
];
$statusLabels = [
    'Pending' => 'Chờ xử lý',
    'Processing' => 'Đang xử lý',
    'Delivered' => 'Đã giao hàng',
    'Cancelled' => 'Đã hủy',
];

$status = $order['status'];
$badgeColors = $statusColors[$status] ?? ['#6c757d', '#fff'];
$badgeText = $statusLabels[$status] ?? htmlspecialchars($status, ENT_QUOTES, 'UTF-8');

$pageTitle = 'Chi tiết đơn #' . $orderId . ' - Fast Food';
$currentPage = 'orders';
require_once 'header.php';
?>

<header class="page-head">
    <div class="container">
        <h1 class="script">Chi tiết đơn hàng #<?= $orderId ?></h1>
        <p class="text-muted-2 mb-0">
            <a href="orders.php" style="color:var(--mustard)"><i class="bi bi-arrow-left me-1"></i>Quay lại danh sách
                đơn</a>
        </p>
    </div>
</header>

<section class="section pt-4">
    <div class="container" style="max-width:800px">
        <div style="background:var(--panel);border:1px solid var(--line);border-radius:var(--radius);padding:2rem">
            <div class="row g-3 mb-4">
                <div class="col-6 col-md-3">
                    <p style="color:var(--muted);margin:0;font-size:.82rem">Mã đơn</p>
                    <strong style="color:var(--mustard)">#<?= $orderId ?></strong>
                </div>
                <div class="col-6 col-md-3">
                    <p style="color:var(--muted);margin:0;font-size:.82rem">Ngày đặt</p>
                    <strong><?= date('d/m/Y H:i', strtotime($order['order_date'])) ?></strong>
                </div>
                <div class="col-6 col-md-3">
                    <p style="color:var(--muted);margin:0;font-size:.82rem">Trạng thái</p>
                    <span class="badge" style="background:<?= $badgeColors[0] ?>;color:<?= $badgeColors[1] ?>">
                        <?= $badgeText ?>
                    </span>
                </div>
                <div class="col-6 col-md-3">
                    <p style="color:var(--muted);margin:0;font-size:.82rem">Thanh toán</p>
                    <strong>COD</strong>
                </div>
            </div>

            <hr style="border-color:var(--line)">

            <h5 style="color:var(--bun)" class="mb-2"><i class="bi bi-geo-alt me-2 text-warning"></i>Thông tin giao hàng
            </h5>
            <p style="color:var(--muted)">
                <i
                    class="bi bi-telephone me-2"></i><?= htmlspecialchars($order['phone_number'], ENT_QUOTES, 'UTF-8') ?><br>
                <i class="bi bi-house me-2"></i><?= htmlspecialchars($order['shipping_address'], ENT_QUOTES, 'UTF-8') ?>
                <?php if (!empty($order['note'])): ?>
                    <br><i
                        class="bi bi-chat-left-text me-2"></i><?= htmlspecialchars($order['note'], ENT_QUOTES, 'UTF-8') ?>
                <?php endif; ?>
            </p>

            <hr style="border-color:var(--line)">

            <h5 style="color:var(--bun)" class="mb-3"><i class="bi bi-bag me-2 text-warning"></i>Sản phẩm</h5>
            <?php foreach ($details as $d): ?>
                <?php $img = htmlspecialchars(!empty($d['image_url']) ? $d['image_url'] : 'img/favicon.png', ENT_QUOTES, 'UTF-8'); ?>
                <div class="d-flex align-items-center gap-3 mb-3 pb-3" style="border-bottom:1px solid var(--line)">
                    <img src="<?= $img ?>" width="56" height="56"
                        style="object-fit:contain;background:#e7e6e6;border-radius:10px;padding:5px;flex-shrink:0"
                        onerror="this.onerror=null;this.src='img/favicon.png'">
                    <div class="flex-grow-1">
                        <strong><?= htmlspecialchars($d['display_name'] ?? 'Sản phẩm', ENT_QUOTES, 'UTF-8') ?></strong>
                        <p class="mb-0" style="color:var(--muted);font-size:.88rem">
                            <?= format_vnd($d['unit_price']) ?> × <?= (int) $d['quantity'] ?>
                        </p>
                    </div>
                    <span style="color:var(--mustard);font-weight:700;white-space:nowrap">
                        <?= format_vnd($d['unit_price'] * $d['quantity']) ?>
                    </span>
                </div>
            <?php endforeach; ?>

            <div class="d-flex justify-content-between mt-3"
                style="font-size:1.2rem;font-weight:700;color:var(--mustard)">
                <span>Tổng cộng</span>
                <span><?= format_vnd($order['total_amount']) ?></span>
            </div>
        </div>

        <!-- Khung đánh giá đơn hàng khi đã giao hàng -->
        <?php if ($status === 'Delivered'): ?>
            <div class="mt-4"
                style="background:var(--panel);border:1px solid var(--line);border-radius:var(--radius);padding:2rem">
                <h5 style="color:var(--bun)" class="mb-3">
                    <i class="bi bi-star-fill me-2" style="color:var(--mustard)"></i>Đánh giá đơn hàng
                </h5>

                <?php if ($reviewMsg): ?>
                    <div class="alert alert-<?= htmlspecialchars($reviewMsgType, ENT_QUOTES, 'UTF-8') ?>">
                        <?= htmlspecialchars($reviewMsg, ENT_QUOTES, 'UTF-8') ?>
                    </div>
                <?php endif; ?>

                <?php $currentRating = (int) ($_POST['rating'] ?? ($existingReview['rating'] ?? 5)); ?>
                <?php $currentComment = $_POST['comment'] ?? ($existingReview['comment'] ?? ''); ?>

                <form method="post">
                    <input type="hidden" name="submit_review" value="1">
                    <div class="mb-3">
                        <label class="form-label" style="color:var(--muted)">Chọn số sao <span
                                class="text-danger">*</span></label>
                        <div class="d-flex flex-wrap gap-2">
                            <?php for ($star = 1; $star <= 5; $star++): ?>
                                <label class="btn btn-sm <?= $currentRating === $star ? 'btn-ketchup' : 'btn-outline-bun' ?>"
                                    style="cursor:pointer">
                                    <input type="radio" name="rating" value="<?= $star ?>" class="d-none"
                                        <?= $currentRating === $star ? 'checked' : '' ?>
                                        onchange="this.closest('form').querySelectorAll('label').forEach(l => { l.classList.remove('btn-ketchup'); l.classList.add('btn-outline-bun'); }); this.parentElement.classList.remove('btn-outline-bun'); this.parentElement.classList.add('btn-ketchup');">
                                    <?= $star ?> <i class="bi bi-star-fill"></i>
                                </label>
                            <?php endfor; ?>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label" style="color:var(--muted)">Nhận xét của bạn</label>
                        <textarea name="comment" rows="3" class="form-control"
                            style="background:var(--ink);color:var(--bun);border-color:var(--line)"
                            placeholder="Món ăn nóng giòn, giao nhanh..."><?= htmlspecialchars($currentComment, ENT_QUOTES, 'UTF-8') ?></textarea>
                    </div>

                    <button type="submit" class="btn btn-ketchup">
                        <i class="bi bi-send me-1"></i><?= $existingReview ? 'Cập nhật đánh giá' : 'Gửi đánh giá' ?>
                    </button>
                </form>
            </div>
        <?php endif; ?>

        <div class="d-flex flex-wrap gap-3 justify-content-center mt-4">
            <a href="orders.php" class="btn btn-outline-bun">
                <i class="bi bi-arrow-left me-2"></i>Danh sách đơn hàng
            </a>
            <a href="index.php" class="btn btn-ketchup">
                <i class="bi bi-house me-2"></i>Tiếp tục mua hàng
            </a>
        </div>
    </div>
</section>

<?php require_once 'footer.php'; ?>