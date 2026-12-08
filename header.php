<?php
// Khởi động session nếu chưa chạy
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/models/config.php';
require_once __DIR__ . '/models/category.php';

$pageTitle = $pageTitle ?? 'Fast Food';
$currentPage = $currentPage ?? '';
$cartCount = $cartCount ?? (isset($_SESSION['cart']) && is_array($_SESSION['cart']) ? array_sum($_SESSION['cart']) : 0);
$loggedIn = $loggedIn ?? !empty($_SESSION['user_id']);
$userName = htmlspecialchars($userName ?? ($_SESSION['user_name'] ?? 'Tài khoản'));
$userRole = (int) ($_SESSION['role_id'] ?? $_SESSION['role'] ?? 0);

$categoryModel = new Category();
$navCategories = $categoryModel->getAllCategory();
?>
<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($pageTitle) ?></title>
    <link rel="icon" type="image/png" href="img/favicon.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css?v=<?= filemtime(__DIR__ . '/css/style.css') ?>">
</head>

<body>
    <nav class="navbar navbar-expand-lg fixed-top site-nav" id="siteNav">
        <div class="container">
            <a class="navbar-brand script" href="index.php">
                <img src="img/favicon.png" alt=""> Fast Food
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navMenu"
                aria-controls="navMenu" aria-expanded="false" aria-label="Mở menu">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navMenu">
                <ul class="navbar-nav mx-auto">
                    <li class="nav-item">
                        <a class="nav-link <?= $currentPage === 'home' ? 'active' : '' ?>" href="index.php">Trang
                            chủ</a>
                    </li>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle <?= $currentPage === 'category' ? 'active' : '' ?>"
                            href="category.php" id="navCatDropdown" role="button" data-bs-toggle="dropdown"
                            aria-expanded="false">
                            Danh mục
                        </a>
                        <ul class="dropdown-menu" aria-labelledby="navCatDropdown">
                            <li><a class="dropdown-item" href="category.php">Tất cả món</a></li>
                            <?php if (!empty($navCategories)): ?>
                                <?php foreach ($navCategories as $c): ?>
                                    <li>
                                        <a class="dropdown-item" href="category.php?id=<?= (int) $c['category_id'] ?>">
                                            <?= htmlspecialchars($c['category_name']) ?>
                                        </a>
                                    </li>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </ul>
                    </li>
                    <li class="nav-item"><a class="nav-link" href="index.php#about">Vì sao chọn chúng tôi</a></li>
                    <li class="nav-item"><a class="nav-link" href="#contact">Liên hệ</a></li>
                </ul>

                <div class="d-flex align-items-center gap-2">
                    <!-- Nút giỏ hàng có badge số lượng -->
                    <a href="cart.php" class="btn btn-outline-bun btn-sm position-relative" aria-label="Giỏ hàng">
                        <i class="bi bi-bag"></i> Giỏ hàng
                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill"
                            style="background:var(--mustard);color:#000;font-size:.65rem;<?= $cartCount === 0 ? 'display:none' : '' ?>"
                            id="cartBadge"><?= (int) $cartCount ?></span>
                    </a>

                    <?php if ($loggedIn): ?>
                        <!-- Dropdown user khi đã đăng nhập -->
                        <div class="dropdown">
                            <button class="btn btn-ketchup btn-sm dropdown-toggle" data-bs-toggle="dropdown">
                                <i class="bi bi-person-circle"></i> <?= $userName ?>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <?php if ($userRole === 1): ?>
                                    <li>
                                        <a class="dropdown-item" href="admin/index.php">
                                            <i class="bi bi-speedometer2 me-2"></i>Trang quản trị
                                        </a>
                                    </li>
                                <?php elseif ($userRole === 3): ?>
                                    <li>
                                        <a class="dropdown-item" href="shipper.php">
                                            <i class="bi bi-truck me-2"></i>Trang giao hàng (Shipper)
                                        </a>
                                    </li>
                                <?php endif; ?>
                                <li><a class="dropdown-item" href="orders.php"><i class="bi bi-clock-history me-2"></i>Đơn
                                        hàng của tôi</a></li>
                                <li>
                                    <hr class="dropdown-divider">
                                </li>
                                <li><a class="dropdown-item text-danger" href="logout.php"><i
                                            class="bi bi-box-arrow-right me-2"></i>Đăng xuất</a></li>
                            </ul>
                        </div>
                    <?php else: ?>
                        <!-- Nút đăng nhập / đăng ký khi chưa đăng nhập -->
                        <a href="login.php" class="btn btn-outline-bun btn-sm">Đăng nhập</a>
                        <a href="register.php" class="btn btn-ketchup btn-sm">Đăng ký</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>