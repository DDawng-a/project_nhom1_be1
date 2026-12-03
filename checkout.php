<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php?redirect=checkout.php');
    exit;
}

if (empty($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    header('Location: cart.php');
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
$error  = '';

// Lấy thông tin người dùng để điền sẵn form
$stmt = $db->prepare("SELECT `full_name`, `phone`, `address` FROM `users` WHERE `user_id` = ? LIMIT 1");
$stmt->bind_param('i', $userId);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc() ?: [];

// Lấy thông tin và giá mới nhất của các món trong giỏ từ DB
$cartIds = array_values(array_filter(array_map('intval', array_keys($_SESSION['cart'])), fn($id) => $id > 0));
$productMap = [];

if (!empty($cartIds)) {
    $placeholders = implode(',', array_fill(0, count($cartIds), '?'));
    $types        = str_repeat('i', count($cartIds));

    $stmtProd = $db->prepare(
        "SELECT `product_id`, `product_name`, `price`, `is_available`
         FROM `products`
         WHERE `product_id` IN ($placeholders) AND `is_available` = 1"
    );
    $stmtProd->bind_param($types, ...$cartIds);
    $stmtProd->execute();
    $products = $stmtProd->get_result()->fetch_all(MYSQLI_ASSOC);

    foreach ($products as $p) {
        $productMap[(int) $p['product_id']] = $p;
    }
}

$total      = 0;
$orderItems = [];
foreach ($_SESSION['cart'] as $pid => $qty) {
    $pid = (int) $pid;
    $qty = (int) $qty;
    if ($qty <= 0 || !isset($productMap[$pid])) {
        continue;
    }
    $price    = (float) $productMap[$pid]['price'];
    $subtotal = $price * $qty;
    $total   += $subtotal;

    $orderItems[] = [
        'product_id'   => $pid,
        'product_name' => $productMap[$pid]['product_name'],
        'price'        => $price,
        'quantity'     => $qty,
        'subtotal'     => $subtotal,
    ];
}

if (empty($orderItems)) {
    $error = 'Tất cả sản phẩm trong giỏ đều đã ngưng bán. Vui lòng chọn lại.';
}

// Xử lý đặt hàng
if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($error)) {
    $recipientName = trim($_POST['recipient_name'] ?? '');
    $phone         = trim($_POST['phone'] ?? '');
    $address       = trim($_POST['address'] ?? '');
    $note          = trim($_POST['note'] ?? '');

    if ($recipientName === '' || $phone === '' || $address === '') {
        $error = 'Vui lòng điền đầy đủ thông tin giao hàng.';
    } else {
        $db->begin_transaction();
        try {
            $stmtOrder = $db->prepare(
                "INSERT INTO `orders` (`user_id`, `total_amount`, `status`, `shipping_address`, `phone_number`, `note`)
                 VALUES (?, ?, 'Pending', ?, ?, ?)"
            );
            $stmtOrder->bind_param('idsss', $userId, $total, $address, $phone, $note);
            $stmtOrder->execute();
            $orderId = (int) $db->insert_id;

            $stmtDetail = $db->prepare(
                "INSERT INTO `orderdetails` (`order_id`, `product_id`, `product_name`, `quantity`, `unit_price`)
                 VALUES (?, ?, ?, ?, ?)"
            );
            foreach ($orderItems as $item) {
                $itemPid   = (int) $item['product_id'];
                $itemName  = (string) $item['product_name'];
                $itemQty   = (int) $item['quantity'];
                $itemPrice = (float) $item['price'];

                $stmtDetail->bind_param('iisid', $orderId, $itemPid, $itemName, $itemQty, $itemPrice);
                $stmtDetail->execute();
            }

            $db->commit();
            $_SESSION['cart'] = [];

            header('Location: order_success.php?id=' . $orderId);
            exit;
        } catch (Throwable $e) {
            $db->rollback();
            $error = 'Có lỗi khi xử lý đơn hàng. Vui lòng thử lại.';
        }
    }
}

$pageTitle   = 'Đặt hàng - Fast Food';
$currentPage = 'checkout';
require_once 'header.php';
?>

<header class="page-head">
    <div class="container">
        <h1 class="script">Xác nhận đặt hàng</h1>
    </div>
</header>

<section class="section pt-4">
    <div class="container">
        <?php if ($error): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <div class="row g-4">
            <div class="col-lg-7">
                <div style="background:var(--panel);border:1px solid var(--line);border-radius:var(--radius);padding:1.75rem">
                    <h4 style="color:var(--bun)" class="mb-3">Thông tin giao hàng</h4>
                    <form method="post" id="checkoutForm">
                        <div class="mb-3">
                            <label class="form-label" style="color:var(--muted)">Họ tên người nhận <span class="text-danger">*</span></label>
                            <input type="text" name="recipient_name" class="form-control"
                                   style="background:var(--ink);color:var(--bun);border-color:var(--line)"
                                   value="<?= htmlspecialchars($_POST['recipient_name'] ?? ($user['full_name'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                                   required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" style="color:var(--muted)">Số điện thoại <span class="text-danger">*</span></label>
                            <input type="tel" name="phone" class="form-control"
                                   style="background:var(--ink);color:var(--bun);border-color:var(--line)"
                                   value="<?= htmlspecialchars($_POST['phone'] ?? ($user['phone'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                                   required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" style="color:var(--muted)">Địa chỉ giao hàng <span class="text-danger">*</span></label>
                            <input type="text" name="address" class="form-control"
                                   style="background:var(--ink);color:var(--bun);border-color:var(--line)"
                                   value="<?= htmlspecialchars($_POST['address'] ?? ($user['address'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                                   required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" style="color:var(--muted)">Ghi chú (tùy chọn)</label>
                            <textarea name="note" class="form-control" rows="3"
                                      style="background:var(--ink);color:var(--bun);border-color:var(--line)"
                                      placeholder="Ví dụ: ít đá, nhiều xốt..."><?= htmlspecialchars($_POST['note'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
                        </div>
                        <div class="mb-4">
                            <label class="form-label" style="color:var(--muted)">Phương thức thanh toán</label>
                            <div style="background:var(--line);border-radius:8px;padding:.75rem 1rem;color:var(--bun)">
                                <i class="bi bi-cash-coin me-2" style="color:var(--mustard)"></i>
                                Thanh toán khi nhận hàng (COD)
                            </div>
                        </div>
                        <button type="submit" class="btn btn-ketchup w-100 btn-lg">
                            <i class="bi bi-bag-check me-2"></i>Xác nhận đặt hàng
                        </button>
                    </form>
                </div>
            </div>

            <div class="col-lg-5">
                <div style="background:var(--panel);border:1px solid var(--line);border-radius:var(--radius);padding:1.75rem">
                    <h4 style="color:var(--bun)" class="mb-3">Đơn hàng của bạn</h4>
                    <?php foreach ($orderItems as $item): ?>
                        <div class="d-flex justify-content-between align-items-center mb-2" style="color:var(--muted)">
                            <span>
                                <?= htmlspecialchars($item['product_name'], ENT_QUOTES, 'UTF-8') ?>
                                <small style="color:var(--muted)">× <?= (int) $item['quantity'] ?></small>
                            </span>
                            <span style="color:var(--mustard)"><?= format_vnd($item['subtotal']) ?></span>
                        </div>
                    <?php endforeach; ?>
                    <hr style="border-color:var(--line)">
                    <div class="d-flex justify-content-between" style="color:var(--mustard);font-size:1.2rem;font-weight:700">
                        <span>Tổng cộng</span>
                        <span><?= format_vnd($total) ?></span>
                    </div>
                    <p class="mt-2 mb-0" style="color:var(--muted);font-size:.85rem">
                        <i class="bi bi-info-circle me-1"></i>Phí giao hàng: Miễn phí
                    </p>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once 'footer.php'; ?>