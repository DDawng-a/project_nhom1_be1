<?php
$pageTitle   = 'Giỏ hàng - Fast Food';
$currentPage = 'cart';
require_once 'header.php';
require_once __DIR__ . '/models/product.php';

// Helper định dạng tiền tệ an toàn (dùng nếu dự án chưa có hàm money())
if (!function_exists('format_vnd')) {
    function format_vnd($amount): string
    {
        return number_format((float) $amount, 0, ',', '.') . '₫';
    }
}

// Khởi tạo giỏ hàng nếu chưa có
if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

$cart  = $_SESSION['cart']; // [ product_id => quantity ]
$items = [];
$total = 0;

// Lấy thông tin sản phẩm trong giỏ từ DB qua Product / Db
if (!empty($cart)) {
    $productModel = new Product();
    $ids          = array_values(array_filter(array_map('intval', array_keys($cart)), fn($id) => $id > 0));

    if (!empty($ids)) {
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $types        = str_repeat('i', count($ids));

        $stmt = Db::$connection->prepare(
            "SELECT `product_id`, `product_name`, `price`, `image_url`, `is_available`
             FROM `products`
             WHERE `product_id` IN ($placeholders)"
        );
        $stmt->bind_param($types, ...$ids);
        $stmt->execute();
        $productRows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

        foreach ($productRows as $p) {
            $pid      = (int) $p['product_id'];
            $qty      = max(1, (int) ($cart[$pid] ?? 1));
            $price    = (float) $p['price'];
            $subtotal = $price * $qty;
            $total   += $subtotal;

            $items[] = [
                'product_id'   => $pid,
                'product_name' => $p['product_name'],
                'price'        => $price,
                'image_url'    => $p['image_url'],
                'is_available' => (int) $p['is_available'],
                'quantity'     => $qty,
                'subtotal'     => $subtotal,
            ];
        }
    }
}
?>

<header class="page-head">
    <div class="container">
        <h1 class="script">Giỏ hàng của bạn</h1>
        <p class="text-muted-2 mb-0"><?= count($items) ?> loại sản phẩm</p>
    </div>
</header>

<section class="section pt-4">
    <div class="container">
        <?php if (empty($items)): ?>
        <!-- Giỏ hàng rỗng -->
        <div class="empty-state py-5">
            <i class="bi bi-bag-x" style="font-size:4rem;color:var(--muted)"></i>
            <p class="mt-3 mb-4" style="font-size:1.2rem">Giỏ hàng của bạn đang trống.</p>
            <a href="category.php" class="btn btn-ketchup btn-lg">
                <i class="bi bi-arrow-left me-2"></i>Tiếp tục mua hàng
            </a>
        </div>
        <?php else: ?>
        <div class="row g-4">
            <!-- Bảng giỏ hàng -->
            <div class="col-lg-8">
                <div class="table-responsive" style="background:var(--panel);border-radius:var(--radius);overflow:hidden">
                    <table class="table mb-0" style="color:var(--bun)">
                        <thead style="background:var(--line)">
                            <tr>
                                <th style="width:70px">Ảnh</th>
                                <th>Tên sản phẩm</th>
                                <th class="text-end">Đơn giá</th>
                                <th class="text-center" style="width:140px">Số lượng</th>
                                <th class="text-end">Thành tiền</th>
                                <th class="text-center" style="width:60px"></th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($items as $item): ?>
                        <?php
                            $pid     = $item['product_id'];
                            $imgSrc  = htmlspecialchars(!empty($item['image_url']) ? $item['image_url'] : 'img/favicon.png', ENT_QUOTES, 'UTF-8');
                            $nameEsc = htmlspecialchars($item['product_name'], ENT_QUOTES, 'UTF-8');
                        ?>
                        <tr data-pid="<?= $pid ?>">
                            <td>
                                <img src="<?= $imgSrc ?>"
                                     alt="<?= $nameEsc ?>" width="52" height="52"
                                     style="object-fit:contain;background:#e7e6e6;border-radius:8px;padding:4px"
                                     onerror="this.onerror=null;this.src='img/favicon.png'">
                            </td>
                            <td class="align-middle">
                                <strong><?= $nameEsc ?></strong>
                                <?php if (!$item['is_available']): ?>
                                <br><small class="text-danger">Tạm ngưng bán</small>
                                <?php endif; ?>
                            </td>
                            <td class="align-middle text-end" style="color:var(--mustard)">
                                <?= format_vnd($item['price']) ?>
                            </td>
                            <td class="align-middle text-center">
                                <div class="d-flex align-items-center justify-content-center gap-1">
                                    <button type="button" class="btn btn-sm"
                                            style="background:var(--line);color:var(--bun);border:0;width:28px"
                                            onclick="changeQty(<?= $pid ?>, -1)">−</button>
                                    <span id="qty-<?= $pid ?>" style="min-width:24px;text-align:center">
                                        <?= $item['quantity'] ?>
                                    </span>
                                    <button type="button" class="btn btn-sm"
                                            style="background:var(--line);color:var(--bun);border:0;width:28px"
                                            onclick="changeQty(<?= $pid ?>, 1)">+</button>
                                </div>
                            </td>
                            <td class="align-middle text-end" id="sub-<?= $pid ?>"
                                style="color:var(--mustard);font-weight:700">
                                <?= format_vnd($item['subtotal']) ?>
                            </td>
                            <td class="align-middle text-center">
                                <button type="button" class="btn btn-sm text-danger p-0"
                                        onclick="removeItem(<?= $pid ?>)" title="Xóa">
                                    <i class="bi bi-trash3"></i>
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <div class="mt-3">
                    <a href="category.php" class="btn btn-outline-bun">
                        <i class="bi bi-arrow-left me-2"></i>Tiếp tục mua hàng
                    </a>
                </div>
            </div>

            <!-- Tóm tắt đơn hàng -->
            <div class="col-lg-4">
                <div style="background:var(--panel);border:1px solid var(--line);border-radius:var(--radius);padding:1.5rem">
                    <h4 style="color:var(--bun)">Tóm tắt đơn hàng</h4>
                    <hr style="border-color:var(--line)">
                    <div class="d-flex justify-content-between mb-2" style="color:var(--muted)">
                        <span>Tạm tính</span>
                        <span id="totalDisplay"><?= format_vnd($total) ?></span>
                    </div>
                    <div class="d-flex justify-content-between mb-2" style="color:var(--muted)">
                        <span>Phí giao hàng</span>
                        <span class="text-success">Miễn phí</span>
                    </div>
                    <hr style="border-color:var(--line)">
                    <div class="d-flex justify-content-between" style="color:var(--mustard);font-size:1.2rem;font-weight:700">
                        <span>Tổng cộng</span>
                        <span id="grandTotal"><?= format_vnd($total) ?></span>
                    </div>
                    <a href="checkout.php" class="btn btn-ketchup w-100 mt-4" id="checkoutBtn">
                        <i class="bi bi-bag-check me-2"></i>Đặt hàng ngay
                    </a>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>
</section>

<script>
// Dữ liệu giá và số lượng từ server (dùng associative object để giữ đúng product_id)
const prices = <?= json_encode(array_column($items, 'price', 'product_id') ?: new stdClass()) ?>;
const quantities = <?= json_encode(array_column($items, 'quantity', 'product_id') ?: new stdClass()) ?>;

function formatMoney(n) {
    return new Intl.NumberFormat('vi-VN').format(Math.round(n)) + '₫';
}

function updateTotal() {
    let total = 0;
    for (const [pid, qty] of Object.entries(quantities)) {
        const subVal = (prices[pid] || 0) * qty;
        total += subVal;
        const subEl = document.getElementById('sub-' + pid);
        if (subEl) subEl.textContent = formatMoney(subVal);
    }
    const totalEl = document.getElementById('totalDisplay');
    const grandEl = document.getElementById('grandTotal');
    if (totalEl) totalEl.textContent = formatMoney(total);
    if (grandEl) grandEl.textContent = formatMoney(total);
}

function changeQty(pid, delta) {
    const current = quantities[pid] || 0;
    const newQty  = current + delta;

    if (newQty <= 0) {
        removeItem(pid);
        return;
    }

    fetch('cart_action.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: `action=update&product_id=${pid}&quantity=${newQty}`
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            quantities[pid] = newQty;
            const qtyEl = document.getElementById('qty-' + pid);
            if (qtyEl) qtyEl.textContent = newQty;
            updateTotal();
            updateBadge(data.cartCount ?? data.cart_count ?? 0);
        }
    });
}

function removeItem(pid) {
    fetch('cart_action.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: `action=remove&product_id=${pid}`
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            const row = document.querySelector(`tr[data-pid="${pid}"]`);
            if (row) row.remove();
            delete quantities[pid];
            delete prices[pid];
            updateTotal();
            updateBadge(data.cartCount ?? data.cart_count ?? 0);
            if (Object.keys(quantities).length === 0) {
                location.reload();
            }
        }
    });
}

function updateBadge(count) {
    const badge = document.getElementById('cartBadge');
    if (badge) {
        badge.textContent = count;
        badge.style.display = count > 0 ? '' : 'none';
    }
}
</script>

<?php require_once 'footer.php'; ?>