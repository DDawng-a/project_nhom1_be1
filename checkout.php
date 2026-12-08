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

// Tọa độ cố định của quán (sửa lại theo vị trí thực tế của quán)
define('SHOP_LAT', 10.8963000);
define('SHOP_LNG', 106.7689000);
define('MAX_DELIVERY_KM', 10.0);
define('SHIP_FEE_PER_KM', 5000);

function haversine_km(float $lat1, float $lon1, float $lat2, float $lon2): float
{
    $earthRadius = 6371.0;
    $dLat = deg2rad($lat2 - $lat1);
    $dLon = deg2rad($lon2 - $lon1);
    $a = sin($dLat / 2) * sin($dLat / 2)
        + cos(deg2rad($lat1)) * cos(deg2rad($lat2))
        * sin($dLon / 2) * sin($dLon / 2);
    $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
    return $earthRadius * $c;
}

function calc_shipping_fee(float $distanceKm): float
{
    // Làm tròn quãng đường 1 chữ số thập phân và quy đổi ra tiền ship chia hết cho 1.000đ
    $roundedKm = round($distanceKm, 1);
    return round($roundedKm * SHIP_FEE_PER_KM, -3);
}

new Db();
$db = Db::$connection;

$userId = (int) $_SESSION['user_id'];
$error  = '';

$stmt = $db->prepare("SELECT `full_name`, `phone`, `address` FROM `users` WHERE `user_id` = ? LIMIT 1");
$stmt->bind_param('i', $userId);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc() ?: [];

$cartIds    = array_values(array_filter(array_map('intval', array_keys($_SESSION['cart'])), fn($id) => $id > 0));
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

$subtotalTotal = 0;
$orderItems    = [];
foreach ($_SESSION['cart'] as $pid => $qty) {
    $pid = (int) $pid;
    $qty = (int) $qty;
    if ($qty <= 0 || !isset($productMap[$pid])) {
        continue;
    }
    $price         = (float) $productMap[$pid]['price'];
    $subtotal      = $price * $qty;
    $subtotalTotal += $subtotal;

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
    $latRaw        = trim($_POST['latitude'] ?? '');
    $lngRaw        = trim($_POST['longitude'] ?? '');

    if ($recipientName === '' || $phone === '' || $address === '') {
        $error = 'Vui lòng chọn vị trí trên bản đồ và điền đầy đủ thông tin giao hàng.';
    } elseif ($latRaw === '' || $lngRaw === '' || !is_numeric($latRaw) || !is_numeric($lngRaw)) {
        $error = 'Vui lòng chọn vị trí giao hàng trên bản đồ để hệ thống tính khoảng cách.';
    } else {
        $lat        = (float) $latRaw;
        $lng        = (float) $lngRaw;
        $distanceKm = haversine_km(SHOP_LAT, SHOP_LNG, $lat, $lng);

        if ($distanceKm > MAX_DELIVERY_KM) {
            $error = 'Vị trí nằm ngoài bán kính hỗ trợ giao hàng (' . MAX_DELIVERY_KM . 'km). Hiện tại cách quán khoảng ' . number_format($distanceKm, 1) . ' km.';
        } else {
            $shippingFee = calc_shipping_fee($distanceKm);
            $finalTotal  = $subtotalTotal + $shippingFee;

            $db->begin_transaction();
            try {
                $stmtOrder = $db->prepare(
                    "INSERT INTO `orders` (`user_id`, `total_amount`, `status`, `shipping_address`, `latitude`, `longitude`, `phone_number`, `note`)
                     VALUES (?, ?, 'Pending', ?, ?, ?, ?, ?)"
                );
                $stmtOrder->bind_param('idsddss', $userId, $finalTotal, $address, $lat, $lng, $phone, $note);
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
}

$pageTitle   = 'Đặt hàng - Fast Food';
$currentPage = 'checkout';
require_once 'header.php';
?>

<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<style>
    #locationMap {
        height: 300px;
        width: 100%;
        border-radius: 10px;
        border: 1px solid var(--line);
        z-index: 1;
    }
    .map-hint {
        font-size: 0.85rem;
        color: var(--muted);
    }
</style>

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
                        <input type="hidden" name="latitude" id="latitude" value="<?= htmlspecialchars($_POST['latitude'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                        <input type="hidden" name="longitude" id="longitude" value="<?= htmlspecialchars($_POST['longitude'] ?? '', ENT_QUOTES, 'UTF-8') ?>">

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
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                                <label class="form-label mb-0" style="color:var(--muted)">
                                    Chọn vị trí giao hàng trên bản đồ (tối đa <?= MAX_DELIVERY_KM ?>km) <span class="text-danger">*</span>
                                </label>
                                <button type="button" class="btn btn-sm btn-outline-warning" id="btnLocateMe">
                                    <i class="bi bi-crosshair me-1"></i>Chọn vị trí của tôi
                                </button>
                            </div>

                            <div id="locationMap" class="mb-2"></div>
                            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
                                <span class="map-hint" id="mapStatus">Nhấn lên bản đồ hoặc kéo ghim để tính khoảng cách và phí ship.</span>
                                <span class="map-hint" id="distanceBadge">Khoảng cách: -- km</span>
                            </div>

                            <!-- Cảnh báo ngoài bán kính 10km -->
                            <div id="outOfRangeAlert" class="alert alert-danger py-2 px-3 d-none mb-2" role="alert">
                                <i class="bi bi-exclamation-triangle-fill me-1"></i>
                                Khoảng cách vượt quá bán kính hỗ trợ giao hàng (<strong><?= MAX_DELIVERY_KM ?> km</strong>). Vui lòng chọn vị trí gần quán hơn.
                            </div>

                            <label class="form-label" style="color:var(--muted)">Địa chỉ giao hàng <span class="text-danger">*</span></label>
                            <input type="text" name="address" id="addressInput" class="form-control"
                                   style="background:var(--ink);color:var(--bun);border-color:var(--line)"
                                   placeholder="Nhấn chọn vị trí trên bản đồ để điền địa chỉ..."
                                   value="<?= htmlspecialchars($_POST['address'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                   required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label" style="color:var(--muted)">Ghi chú (tùy chọn)</label>
                            <textarea name="note" class="form-control" rows="3"
                                      style="background:var(--ink);color:var(--bun);border-color:var(--line)"
                                      placeholder="Ví dụ: ít đá, nhiều xốt, giao trước cổng..."><?= htmlspecialchars($_POST['note'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
                        </div>

                        <div class="mb-4">
                            <label class="form-label" style="color:var(--muted)">Phương thức thanh toán</label>
                            <div style="background:var(--line);border-radius:8px;padding:.75rem 1rem;color:var(--bun)">
                                <i class="bi bi-cash-coin me-2" style="color:var(--mustard)"></i>
                                Thanh toán khi nhận hàng (COD)
                            </div>
                        </div>

                        <button type="submit" id="submitOrderBtn" class="btn btn-ketchup w-100 btn-lg">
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

                    <div class="d-flex justify-content-between mb-2" style="color:var(--muted)">
                        <span>Tiền món ăn</span>
                        <span id="subtotalText" data-subtotal="<?= (float) $subtotalTotal ?>"><?= format_vnd($subtotalTotal) ?></span>
                    </div>

                    <div class="d-flex justify-content-between mb-2" style="color:var(--muted)">
                        <span>Phí giao hàng (5.000đ/km)</span>
                        <span id="shippingFeeText" style="color:var(--mustard)">Chưa tính</span>
                    </div>

                    <hr style="border-color:var(--line)">

                    <div class="d-flex justify-content-between" style="color:var(--mustard);font-size:1.2rem;font-weight:700">
                        <span>Tổng cộng</span>
                        <span id="grandTotalText"><?= format_vnd($subtotalTotal) ?></span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const shopLat = <?= SHOP_LAT ?>;
    const shopLng = <?= SHOP_LNG ?>;
    const maxKm = <?= MAX_DELIVERY_KM ?>;
    const feePerKm = <?= SHIP_FEE_PER_KM ?>;
    const subtotal = parseFloat(document.getElementById('subtotalText').dataset.subtotal) || 0;

    const latInput = document.getElementById('latitude');
    const lngInput = document.getElementById('longitude');
    const addressInput = document.getElementById('addressInput');
    const mapStatus = document.getElementById('mapStatus');
    const distanceBadge = document.getElementById('distanceBadge');
    const outOfRangeAlert = document.getElementById('outOfRangeAlert');
    const submitOrderBtn = document.getElementById('submitOrderBtn');
    const shippingFeeText = document.getElementById('shippingFeeText');
    const grandTotalText = document.getElementById('grandTotalText');
    const btnLocateMe = document.getElementById('btnLocateMe');

    const map = L.map('locationMap').setView([shopLat, shopLng], 14);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; OpenStreetMap'
    }).addTo(map);

    // Ghim vị trí quán + vòng bán kính 10km
    L.circleMarker([shopLat, shopLng], { radius: 7, color: '#d9371e', fillColor: '#d9371e', fillOpacity: 1 })
        .addTo(map)
        .bindPopup('Quán Fast Food');

    L.circle([shopLat, shopLng], {
        radius: maxKm * 1000,
        color: '#f2b134',
        weight: 1.5,
        fillColor: '#f2b134',
        fillOpacity: 0.08
    }).addTo(map);

    const initLat = parseFloat(latInput.value) || shopLat;
    const initLng = parseFloat(lngInput.value) || shopLng;
    const marker = L.marker([initLat, initLng], { draggable: true }).addTo(map);

    function formatVnd(num) {
        return Math.round(num).toLocaleString('vi-VN') + '₫';
    }

    function haversineKm(lat1, lon1, lat2, lon2) {
        const R = 6371;
        const toRad = d => d * Math.PI / 180;
        const dLat = toRad(lat2 - lat1);
        const dLon = toRad(lon2 - lon1);
        const a = Math.sin(dLat / 2) ** 2
            + Math.cos(toRad(lat1)) * Math.cos(toRad(lat2)) * Math.sin(dLon / 2) ** 2;
        return R * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
    }

    function updateDistanceAndFee(lat, lng) {
        const km = haversineKm(shopLat, shopLng, lat, lng);
        const roundedKm = Math.round(km * 10) / 10;
        distanceBadge.textContent = `Khoảng cách: ${roundedKm.toFixed(1)} km`;

        if (km > maxKm) {
            outOfRangeAlert.classList.remove('d-none');
            submitOrderBtn.classList.add('d-none');
            submitOrderBtn.disabled = true;
            shippingFeeText.textContent = 'Không hỗ trợ giao';
            grandTotalText.textContent = formatVnd(subtotal);
        } else {
            outOfRangeAlert.classList.add('d-none');
            submitOrderBtn.classList.remove('d-none');
            submitOrderBtn.disabled = false;
            const shipFee = Math.round((roundedKm * feePerKm) / 1000) * 1000;
            shippingFeeText.textContent = formatVnd(shipFee);
            grandTotalText.textContent = formatVnd(subtotal + shipFee);
        }
    }

    async function reverseGeocode(lat, lng) {
        mapStatus.textContent = 'Đang lấy địa chỉ từ vị trí đã chọn...';
        try {
            const url = `https://nominatim.openstreetmap.org/reverse?format=jsonv2&lat=${encodeURIComponent(lat)}&lon=${encodeURIComponent(lng)}&accept-language=vi`;
            const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
            const data = await res.json();
            if (data && data.display_name) {
                addressInput.value = data.display_name;
                mapStatus.textContent = 'Đã cập nhật địa chỉ theo vị trí trên bản đồ.';
            } else {
                addressInput.value = `Vị trí (${lat.toFixed(6)}, ${lng.toFixed(6)})`;
                mapStatus.textContent = 'Đã chọn tọa độ; bạn có thể bổ sung số nhà/tên đường.';
            }
        } catch (e) {
            addressInput.value = `Vị trí (${lat.toFixed(6)}, ${lng.toFixed(6)})`;
            mapStatus.textContent = 'Không lấy được tên đường tự động, bạn có thể nhập/chỉnh sửa địa chỉ.';
        }
    }

    function selectLocation(lat, lng, shouldZoom = false) {
        latInput.value = Number(lat).toFixed(7);
        lngInput.value = Number(lng).toFixed(7);
        marker.setLatLng([lat, lng]);
        if (shouldZoom) {
            map.setView([lat, lng], 16);
        }
        updateDistanceAndFee(lat, lng);
        reverseGeocode(lat, lng);
    }

    map.on('click', function (e) {
        selectLocation(e.latlng.lat, e.latlng.lng, false);
    });

    marker.on('dragend', function () {
        const pos = marker.getLatLng();
        selectLocation(pos.lat, pos.lng, false);
    });

    btnLocateMe.addEventListener('click', function () {
        if (!navigator.geolocation) {
            mapStatus.textContent = 'Trình duyệt không hỗ trợ định vị. Hãy nhấn trực tiếp trên bản đồ.';
            return;
        }
        mapStatus.textContent = 'Đang xin quyền truy cập vị trí của bạn...';
        navigator.geolocation.getCurrentPosition(
            function (pos) {
                selectLocation(pos.coords.latitude, pos.coords.longitude, true);
            },
            function (err) {
                mapStatus.textContent = err.code === err.PERMISSION_DENIED
                    ? 'Bạn đã từ chối quyền vị trí. Hãy nhấn lên bản đồ để chọn.'
                    : 'Không thể lấy vị trí hiện tại. Hãy chọn trên bản đồ.';
            },
            { enableHighAccuracy: true, timeout: 10000, maximumAge: 0 }
        );
    });

    if (latInput.value && lngInput.value) {
        updateDistanceAndFee(initLat, initLng);
    }
});
</script>

<?php require_once 'footer.php'; ?>