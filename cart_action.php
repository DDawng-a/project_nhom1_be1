<?php
// Khởi động session để đọc/ghi dữ liệu giỏ hàng
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Khai báo kiểu dữ liệu trả về là JSON cho JavaScript đọc
header('Content-Type: application/json; charset=utf-8');

// Nạp file kết nối DB và model Product
require_once __DIR__ . '/models/config.php';
require_once __DIR__ . '/models/product.php';

// Chỉ cho phép gửi yêu cầu bằng phương thức POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'message' => 'Phương thức không hợp lệ.'
    ]);
    exit;
}

// Lấy hành động (mặc định là 'add'), ID sản phẩm và số lượng từ request
$action = $_POST['action'] ?? 'add';
$pid    = (int) ($_POST['product_id'] ?? 0);
$qty    = max(1, (int) ($_POST['quantity'] ?? 1));

// Khởi tạo mảng giỏ hàng trong session nếu chưa có
if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

switch ($action) {
    case 'add':
        // Kiểm tra ID sản phẩm hợp lệ
        if ($pid <= 0) {
            echo json_encode([
                'success' => false,
                'message' => 'Sản phẩm không hợp lệ.'
            ]);
            exit;
        }

        // Kiểm tra sản phẩm có tồn tại và đang mở bán (is_available = 1) trong DB không
        $productModel = new Product();
        $stmt = Product::$connection->prepare(
            "SELECT product_id, product_name, is_available FROM `products` WHERE product_id = ? LIMIT 1"
        );
        $stmt->bind_param('i', $pid);
        $stmt->execute();
        $product = $stmt->get_result()->fetch_assoc();

        if (!$product) {
            echo json_encode([
                'success' => false,
                'message' => 'Không tìm thấy món ăn này.'
            ]);
            exit;
        }

        if ((int) $product['is_available'] !== 1) {
            echo json_encode([
                'success' => false,
                'message' => 'Món này hiện đang tạm hết hàng.'
            ]);
            exit;
        }

        // Cộng dồn số lượng món vào giỏ hàng trong session
        $_SESSION['cart'][$pid] = ($_SESSION['cart'][$pid] ?? 0) + $qty;

        // Tính lại tổng số lượng tất cả món đang có trong giỏ để cập nhật badge
        $totalCount = array_sum($_SESSION['cart']);

        echo json_encode([
            'success'      => true,
            'message'      => 'Đã thêm "' . $product['product_name'] . '" vào giỏ hàng!',
            'cartCount'    => $totalCount,
            'itemQuantity' => $_SESSION['cart'][$pid]
        ]);
        break;

    case 'update':
        // Cập nhật số lượng cụ thể (nếu <= 0 thì xóa khỏi giỏ)
        if ($pid > 0) {
            if ($qty <= 0) {
                unset($_SESSION['cart'][$pid]);
            } else {
                $_SESSION['cart'][$pid] = $qty;
            }
        }
        echo json_encode([
            'success'   => true,
            'cartCount' => array_sum($_SESSION['cart'])
        ]);
        break;

    case 'remove':
        // Xóa hẳn 1 món khỏi giỏ
        if ($pid > 0) {
            unset($_SESSION['cart'][$pid]);
        }
        echo json_encode([
            'success'   => true,
            'cartCount' => array_sum($_SESSION['cart'])
        ]);
        break;
}