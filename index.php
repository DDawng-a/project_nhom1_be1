<?php
require_once "header.php";
require_once __DIR__ . '/models/product.php';

$productModel = new Product();
$featured = $productModel->getLatestProducts(8);
?>

<!-- Hero -->
<header class="hero">
    <div class="container">
        <div class="row">
            <div class="col-lg-8">
                <h1 class="script">Nóng giòn từng miếng, giao tận cửa nhà</h1>
                <p>Burger bò phô mai, gà giòn, pizza hải sản và khoai chiên vàng ruộm... Chọn món, đặt hàng, và để
                    chúng tôi lo phần còn lại.</p>
                <div class="d-flex flex-wrap gap-3">
                    <a href="#best-sellers" class="btn btn-ketchup btn-lg">Xem thực đơn</a>
                    <a href="#best-sellers" class="btn btn-outline-bun btn-lg">Món mới nhất</a>
                </div>
                <div class="hero-stats">
                    <div><strong>30 phút</strong><span>Thời gian giao trung bình</span></div>
                    <div><strong>100%</strong><span>Nguyên liệu tươi trong ngày</span></div>
                    <div><strong>8:00 - 22:00</strong><span>Phục vụ mỗi ngày</span></div>
                </div>
            </div>
        </div>
    </div>
</header>

<!-- Danh mục -->
<section class="section" id="categories">
    <div class="container">
        <div class="d-flex flex-wrap justify-content-between align-items-end mb-4 gap-3">
            <div>
                <h2 class="section-title script">Hôm nay bạn muốn ăn gì?</h2>
                <p class="section-sub mb-0">Chọn một danh mục để xem toàn bộ thực đơn.</p>
            </div>
            <?php if (!empty($navCategories) && count($navCategories) > 4): ?>
                <div class="cat-nav-btns d-flex gap-2">
                    <button type="button" class="cat-arrow" id="catPrev" aria-label="Danh mục trước">
                        <i class="bi bi-chevron-left"></i>
                    </button>
                    <button type="button" class="cat-arrow" id="catNext" aria-label="Danh mục tiếp theo">
                        <i class="bi bi-chevron-right"></i>
                    </button>
                </div>
            <?php endif; ?>
        </div>

        <div class="cat-slider" id="catSlider">
            <?php if (!empty($navCategories)): ?>
                <?php foreach ($navCategories as $c): ?>
                    <?php
                    $catId = (int) ($c['category_id'] ?? 0);
                    $catName = htmlspecialchars($c['category_name'] ?? '', ENT_QUOTES, 'UTF-8');
                    $catImg = htmlspecialchars(!empty($c['image_url']) ? $c['image_url'] : 'img/favicon.png', ENT_QUOTES, 'UTF-8');
                    ?>
                    <div class="cat-slide">
                        <a class="cat-tile" href="category.php?id=<?= $catId ?>">
                            <img src="<?= $catImg ?>" alt="<?= $catName ?>" loading="lazy"
                                onerror="this.onerror=null;this.src='img/favicon.png';this.style.opacity='.15';this.style.filter='invert(1)'">
                            <span class="cat-name script"><?= $catName ?></span>
                        </a>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="w-100">
                    <div class="empty-state">Chưa có danh mục nào.</div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- Món mới -->
<section class="section section-alt" id="best-sellers">
    <div class="container">
        <div class="d-flex flex-wrap justify-content-between align-items-end mb-4 gap-3">
            <div>
                <h2 class="section-title script">Món mới lên thực đơn</h2>
                <p class="section-sub mb-0">Những món vừa được thêm, làm ngay khi bạn đặt.</p>
            </div>
            <a href="category.php" class="btn btn-outline-bun">Xem tất cả món</a>
        </div>
        <!-- Các thẻ chứa món ăn -->
        <div class="row g-4">
            <?php if (!empty($featured)): ?>
                <?php foreach ($featured as $p): ?>
                    <?php
                    $pid = (int) ($p['product_id'] ?? 0);
                    $name = htmlspecialchars($p['product_name'] ?? '', ENT_QUOTES, 'UTF-8');
                    $desc = htmlspecialchars($p['description'] ?? '', ENT_QUOTES, 'UTF-8');
                    $img = htmlspecialchars(!empty($p['image_url']) ? $p['image_url'] : 'img/favicon.png', ENT_QUOTES, 'UTF-8');
                    $price = number_format((float) ($p['price'] ?? 0), 0, ',', '.') . '₫';
                    $isOut = isset($p['is_available']) && !(int) $p['is_available'];
                    ?>
                    <div class="col-6 col-md-4 col-lg-3">
                        <article class="product-card position-relative">
                            <?php if ($isOut): ?>
                                <span class="tag-out">Tạm hết</span>
                            <?php endif; ?>

                            <div class="product-thumb">
                                <a href="product_detail.php?id=<?= $pid ?>"
                                    class="d-flex align-items-center justify-content-center w-100 h-100"
                                    aria-label="<?= $name ?>">
                                    <img src="<?= $img ?>" alt="<?= $name ?>" loading="lazy"
                                        onerror="this.onerror=null;this.src='img/favicon.png';this.classList.add('img-fallback')">
                                </a>
                            </div>

                            <div class="product-body">
                                <h3>
                                    <a href="product_detail.php?id=<?= $pid ?>" class="text-decoration-none"
                                        style="color:inherit">
                                        <?= $name ?>
                                    </a>
                                </h3>
                                <p><?= $desc ?></p>
                                <div class="product-foot">
                                    <span class="price"><?= $price ?></span>
                                    <button class="btn-add" type="button" data-pid="<?= $pid ?>" <?= $isOut ? 'disabled' : '' ?>>
                                        <i class="bi bi-bag-plus"></i> Thêm
                                    </button>
                                </div>
                            </div>
                        </article>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="col-12">
                    <div class="empty-state">Thực đơn đang được cập nhật. Vui lòng quay lại sau.</div>
                </div>
            <?php endif; ?>
        </div>
    </div>
    </div>
</section>

<!-- Vì sao chọn -->
<section class="section" id="about">
    <div class="container">
        <h2 class="section-title script mb-4">Vì sao khách quay lại đặt tiếp</h2>
        <div class="row g-4">
            <div class="col-md-4 feature">
                <div class="icon"><i class="bi bi-fire"></i></div>
                <h3>Làm khi bạn đặt</h3>
                <p>Mỗi phần ăn được chế biến sau khi nhận đơn, không để sẵn, không hâm lại.</p>
            </div>
            <div class="col-md-4 feature">
                <div class="icon"><i class="bi bi-bicycle"></i></div>
                <h3>Giao nhanh, giữ nóng</h3>
                <p>Hộp giữ nhiệt và tuyến giao ngắn giúp món đến nơi vẫn giòn và nóng.</p>
            </div>
            <div class="col-md-4 feature">
                <div class="icon"><i class="bi bi-cash-coin"></i></div>
                <h3>Giá rõ ràng</h3>
                <p>Giá hiển thị trên từng món, không phụ thu ẩn khi thanh toán.</p>
            </div>
        </div>
    </div>
</section>

<!-- Kêu gọi đặt hàng -->
<section class="section pt-0">
    <div class="container">
        <div class="order-banner">
            <h2 class="script">Đói rồi? Đặt món ngay.</h2>
            <p class="mb-4">Chọn món, nhập địa chỉ và nhận hàng trong khoảng 30 phút.</p>
            <a href="#best-sellers" class="btn btn-lg">Chọn món ngay</a>
        </div>
    </div>
</section>
<?php require_once "footer.php"; ?>