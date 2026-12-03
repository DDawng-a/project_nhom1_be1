<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php?redirect=orders.php');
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

$stmt = $db->prepare(
    "SELECT `order_id`, `order_date`, `total_amount`, `status`
     FROM `orders`
     WHERE `user_id` = ?
     ORDER BY `order_date` DESC"
);
$stmt->bind_param('i', $userId);
$stmt->execute();
$orders = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$statusColors = [
    'Pending'    => '#f2b134',
    'Processing' => '#0d6efd',
    'Delivered'  => '#198754',
    'Cancelled'  => '#dc3545',
];
$statusLabels = [
    'Pending'    => 'Chờ xử lý',
    'Processing' => 'Đang xử lý',
    'Delivered'  => 'Đã giao',
    'Cancelled'  => 'Đã hủy',
];

$pageTitle   = 'Đơn hàng của tôi - Fast Food';
$currentPage = 'orders';
require_once 'header.php';
?>

<header class="page-head">
    <div class="container">
        <h1 class="script">Đơn hàng của tôi</h1>
        <p class="text-muted-2 mb-0">Tổng <?= count($orders) ?> đơn hàng</p>
    </div>
</header>

<section class="section pt-4">
    <div class="container">
        <?php if (empty($orders)): ?>
            <div class="empty-state py-5">
                <i class="bi bi-bag-x" style="font-size:4rem;color:var(--muted)"></i>
                <p class="mt-3 mb-4" style="font-size:1.2rem">Bạn chưa có đơn hàng nào.</p>
                <a href="category.php" class="btn btn-ketchup btn-lg">Đặt hàng ngay</a>
            </div>
        <?php else: ?>
            <div style="background:var(--panel);border:1px solid var(--line);border-radius:var(--radius);overflow:hidden">
                <div class="table-responsive">
                    <table class="table mb-0" style="color:var(--bun)">
                        <thead style="background:var(--line)">
                            <tr>
                                <th>#Mã đơn</th>
                                <th>Ngày đặt</th>
                                <th>Tổng tiền</th>
                                <th>Trạng thái</th>
                                <th class="text-center">Chi tiết</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($orders as $o): ?>
                            <?php
                            $status     = $o['status'];
                            $badgeColor = $statusColors[$status] ?? '#6c757d';
                            $badgeText  = $statusLabels[$status] ?? htmlspecialchars($status, ENT_QUOTES, 'UTF-8');
                            ?>
                            <tr>
                                <td class="align-middle" style="color:var(--mustard);font-weight:700">#<?= (int) $o['order_id'] ?></td>
                                <td class="align-middle" style="color:var(--muted)">
                                    <?= date('d/m/Y H:i', strtotime($o['order_date'])) ?>
                                </td>
                                <td class="align-middle" style="color:var(--mustard);font-weight:700">
                                    <?= format_vnd($o['total_amount']) ?>
                                </td>
                                <td class="align-middle">
                                    <span class="badge" style="background:<?= $badgeColor ?>;color:<?= $status === 'Pending' ? '#000' : '#fff' ?>">
                                        <?= $badgeText ?>
                                    </span>
                                </td>
                                <td class="align-middle text-center">
                                    <a href="order_detail.php?id=<?= (int) $o['order_id'] ?>"
                                       class="btn btn-sm btn-outline-bun">
                                        Xem chi tiết
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require_once 'footer.php'; ?>