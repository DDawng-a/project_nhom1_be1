<?php
// Bật output buffering: header.php in HTML trước, nên các lệnh header('Location: ...')
// ở các trang con chỉ chạy được khi đầu ra còn nằm trong bộ đệm.
ob_start();

// Khởi động session nếu chưa có
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Kiểm tra quyền Admin: role_id = 1
if (!isset($_SESSION['user_id']) || (int)($_SESSION['role_id'] ?? 0) !== 1) {
    // Nếu chưa đăng nhập hoặc không phải admin, chuyển hướng về trang login
    $redirectUrl = '../login.php?redirect=' . urlencode($_SERVER['REQUEST_URI']);
    header('Location: ' . $redirectUrl);
    exit;
}

require_once __DIR__ . '/../models/config.php';
require_once __DIR__ . '/../models/db.php';

// Khởi tạo kết nối cơ sở dữ liệu
// Dùng lại kết nối nếu trang con (vd products.php) đã tạo trước
if (!isset($db) || !($db instanceof mysqli)) {
    new Db();
    $db = Db::$connection;
}

// Tự động kiểm tra và thêm các cột cần thiết nếu CSDL chưa được cập nhật
$checkUserCols = $db->query("SHOW COLUMNS FROM users LIKE 'is_active'");
if ($checkUserCols && $checkUserCols->num_rows === 0) {
    $db->query("ALTER TABLE users ADD COLUMN is_active TINYINT(1) NOT NULL DEFAULT 1");
}

$checkOrderCols = $db->query("SHOW COLUMNS FROM orderdetails LIKE 'product_name'");
if ($checkOrderCols && $checkOrderCols->num_rows === 0) {
    $db->query("ALTER TABLE orderdetails ADD COLUMN product_name VARCHAR(180) NULL");
}

// Đồng bộ lại thông tin Admin từ CSDL và kiểm tra lại quyền THỰC TẾ
// (tài khoản bị xóa / bị hạ quyền / bị khóa thì không được vào trang quản trị nữa)
$uStmt = $db->prepare("SELECT full_name, role_id, is_active FROM users WHERE user_id = ? LIMIT 1");
$uStmt->bind_param('i', $_SESSION['user_id']);
$uStmt->execute();
$uRow = $uStmt->get_result()->fetch_assoc();

if (!$uRow || (int)$uRow['role_id'] !== 1 || (int)$uRow['is_active'] !== 1) {
    unset($_SESSION['user_id'], $_SESSION['role_id'], $_SESSION['user_name']);
    header('Location: ../login.php');
    exit;
}
$_SESSION['user_name'] = $uRow['full_name'];
$_SESSION['role_id']   = (int)$uRow['role_id'];

// Hàm định dạng tiền tệ Việt Nam
if (!function_exists('money')) {
    function money($n) {
        return number_format((float)$n, 0, ',', '.') . '₫';
    }
}

$pageTitle = $pageTitle ?? 'Quản Trị Hệ Thống - Fast Food';
$activeMenu = $activeMenu ?? 'dashboard';
$adminName = htmlspecialchars($_SESSION['user_name'] ?? 'Admin');
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle) ?></title>
    <!-- Favicon -->
    <link rel="icon" type="image/png" href="../img/favicon.png">
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <!-- Font tùy chỉnh -->
    <style>
        :root {
            --admin-primary: #d9371e;
            --admin-primary-dark: #b32a14;
            --admin-dark: #12151e;
            --admin-sidebar: #1a1e29;
            --admin-card: #ffffff;
            --admin-border: #e2e8f0;
            --admin-text: #2d3748;
        }

        body {
            font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
            background-color: #f4f6f9;
            color: var(--admin-text);
            margin: 0;
            padding: 0;
            min-height: 100vh;
        }

        /* Thanh điều hướng Navbar trên cùng */
        .admin-navbar {
            background-color: var(--admin-sidebar);
            border-bottom: 2px solid var(--admin-primary);
            padding: 0.75rem 1.5rem;
            position: sticky;
            top: 0;
            z-index: 1030;
        }

        .admin-brand {
            color: #ffffff;
            font-weight: 700;
            font-size: 1.35rem;
            display: flex;
            align-items: center;
            gap: 10px;
            text-decoration: none;
        }

        .admin-brand img {
            width: 32px;
            height: 32px;
            filter: invert(1);
        }

        /* Bố cục Admin */
        .admin-layout {
            display: flex;
            min-height: calc(100vh - 60px);
        }

        /* Sidebar bên trái */
        .admin-sidebar {
            width: 250px;
            background-color: var(--admin-sidebar);
            color: #cbd5e1;
            padding: 1.5rem 0.75rem;
            flex-shrink: 0;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        .admin-sidebar .nav-link {
            color: #94a3b8;
            padding: 0.75rem 1rem;
            border-radius: 8px;
            margin-bottom: 0.35rem;
            display: flex;
            align-items: center;
            gap: 12px;
            font-weight: 500;
            font-size: 0.95rem;
            transition: all 0.2s ease-in-out;
            text-decoration: none;
        }

        .admin-sidebar .nav-link:hover {
            color: #ffffff;
            background-color: rgba(255, 255, 255, 0.08);
            transform: translateX(4px);
        }

        .admin-sidebar .nav-link.active {
            color: #ffffff;
            background-color: var(--admin-primary);
            box-shadow: 0 4px 12px rgba(217, 55, 30, 0.35);
        }

        .admin-sidebar .nav-link i {
            font-size: 1.2rem;
            width: 22px;
            text-align: center;
        }

        /* Nội dung chính bên phải */
        .admin-main {
            flex-grow: 1;
            padding: 2rem;
            overflow-x: auto;
        }

        /* Tiêu đề trang */
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.8rem;
            flex-wrap: wrap;
            gap: 1rem;
        }

        .page-header h1 {
            font-size: 1.65rem;
            font-weight: 700;
            color: #1a202c;
            margin: 0;
        }

        /* Thẻ Card tùy chỉnh */
        .admin-card {
            background-color: var(--admin-card);
            border: 1px solid var(--admin-border);
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.04);
            padding: 1.5rem;
            margin-bottom: 1.5rem;
        }

        /* Thẻ thống kê */
        .stat-card {
            border-radius: 12px;
            padding: 1.4rem;
            background: #fff;
            border: 1px solid var(--admin-border);
            box-shadow: 0 3px 12px rgba(0, 0, 0, 0.04);
            display: flex;
            align-items: center;
            gap: 18px;
            transition: transform 0.2s, box-shadow 0.2s;
        }

        .stat-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.08);
        }

        .stat-icon {
            width: 54px;
            height: 54px;
            border-radius: 12px;
            display: grid;
            place-items: center;
            font-size: 1.6rem;
            color: #fff;
            flex-shrink: 0;
        }

        .stat-info h3 {
            font-size: 1.7rem;
            font-weight: 700;
            margin: 0;
            color: #1a202c;
        }

        .stat-info p {
            margin: 0;
            font-size: 0.88rem;
            color: #64748b;
            font-weight: 500;
        }

        /* Bảng hiển thị dữ liệu */
        .admin-table {
            width: 100%;
            vertical-align: middle;
        }

        .admin-table thead th {
            background-color: #f8fafc;
            color: #475569;
            font-size: 0.82rem;
            text-transform: uppercase;
            font-weight: 700;
            letter-spacing: 0.5px;
            border-bottom: 2px solid #e2e8f0;
            padding: 0.9rem 1rem;
        }

        .admin-table tbody td {
            padding: 0.95rem 1rem;
            border-bottom: 1px solid #f1f5f9;
            font-size: 0.92rem;
        }

        .admin-table tbody tr:hover {
            background-color: #f8fafc;
        }

        /* Ảnh thu nhỏ thumbnail */
        .thumb-img {
            width: 48px;
            height: 48px;
            border-radius: 8px;
            object-fit: cover;
            border: 1px solid #e2e8f0;
            background-color: #f8fafc;
        }

        /* Responsive menu khi màn hình nhỏ */
        @media (max-width: 991.98px) {
            .admin-layout {
                flex-direction: column;
            }
            .admin-sidebar {
                width: 100%;
                padding: 1rem;
            }
            .admin-main {
                padding: 1.25rem;
            }
        }
    </style>
</head>
<body>

<!-- Navbar Trên cùng -->
<nav class="admin-navbar">
    <div class="container-fluid d-flex justify-content-between align-items-center">
        <a href="index.php" class="admin-brand">
            <img src="../img/favicon.png" alt="Logo">
            <span>Fast Food <span class="badge bg-danger ms-1" style="font-size: 0.7rem;">ADMIN PANEL</span></span>
        </a>
        <div class="d-flex align-items-center gap-3">
            <a href="../index.php" class="btn btn-sm btn-outline-light d-none d-sm-inline-flex align-items-center gap-1" target="_blank">
                <i class="bi bi-box-arrow-up-right"></i> Xem trang chủ
            </a>
            <div class="dropdown">
                <button class="btn btn-sm btn-dark text-white dropdown-toggle d-flex align-items-center gap-2" data-bs-toggle="dropdown">
                    <i class="bi bi-person-circle fs-5 text-warning"></i>
                    <span><?= $adminName ?></span>
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                    <li><span class="dropdown-item-text text-muted small">Quyền: Quản trị viên</span></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item" href="../orders.php"><i class="bi bi-receipt me-2"></i>Lịch sử đơn</a></li>
                    <li><a class="dropdown-item text-danger" href="../logout.php"><i class="bi bi-box-arrow-right me-2"></i>Đăng xuất</a></li>
                </ul>
            </div>
        </div>
    </div>
</nav>

<!-- Khung bố cục chứa Sidebar & Main Content -->
<div class="admin-layout">
    <!-- Sidebar Menu Trái -->
    <aside class="admin-sidebar">
        <div class="nav flex-column">
            <div class="text-uppercase text-secondary px-3 mb-2" style="font-size: 0.72rem; font-weight: 700; letter-spacing: 0.6px;">Menu Quản Trị</div>
            
            <a href="index.php" class="nav-link <?= $activeMenu === 'dashboard' ? 'active' : '' ?>">
                <i class="bi bi-speedometer2"></i>
                <span>Bảng điều khiển</span>
            </a>
            
            <a href="products.php" class="nav-link <?= $activeMenu === 'products' ? 'active' : '' ?>">
                <i class="bi bi-egg-fried"></i>
                <span>Quản lý món ăn</span>
            </a>
            
            <a href="categories.php" class="nav-link <?= $activeMenu === 'categories' ? 'active' : '' ?>">
                <i class="bi bi-grid"></i>
                <span>Quản lý danh mục</span>
            </a>
            
            <a href="orders.php" class="nav-link <?= $activeMenu === 'orders' ? 'active' : '' ?>">
                <i class="bi bi-cart-check"></i>
                <span>Quản lý đơn hàng</span>
            </a>
            
            <a href="users.php" class="nav-link <?= $activeMenu === 'users' ? 'active' : '' ?>">
                <i class="bi bi-people"></i>
                <span>Quản lý người dùng</span>
            </a>
        </div>

        <div class="px-3 pt-4 border-top border-secondary-subtle">
            <small class="text-secondary d-block">Phiên bản: <strong>v1.0 E-Commerce</strong></small>
            <small class="text-secondary">&copy; <?= date('Y') ?> Nhóm 1</small>
        </div>
    </aside>

    <!-- Khu vực Nội dung chính bắt đầu từ đây -->
    <main class="admin-main">