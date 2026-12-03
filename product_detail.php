<?php
require_once __DIR__ . '/models/config.php';
require_once __DIR__ . '/models/product.php';

$productModel = new Product();
$pid = isset($_GET['id']) ? (int) $_GET['id'] : 0;

// Gọi model lấy chi tiết món; nếu không có thì quay về trang danh mục
$product = $productModel->getProductDetailById($pid);
if (!$product) {
    header('Location: category.php');
    exit;
}

$catId = (int) $product['category_id'];
$related = $productModel->getRelatedProducts($catId, $pid, 4);

$pageTitle = htmlspecialchars($product['product_name'] ?? '', ENT_QUOTES, 'UTF-8') . ' - Fast Food';
$currentPage = 'category';

require_once 'header.php';

$mainImg = htmlspecialchars(!empty($product['image_url']) ? $product['image_url'] : 'img/favicon.png', ENT_QUOTES, 'UTF-8');
$prodName = htmlspecialchars($product['product_name'] ?? '', ENT_QUOTES, 'UTF-8');
$catName = htmlspecialchars($product['category_name'] ?? '', ENT_QUOTES, 'UTF-8');
?>

<header class="page-head">
    <div class="container">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb" style="--bs-breadcrumb-divider-color:var(--muted);color:var(--muted)">
                <li class="breadcrumb-item"><a href="index.php" style="color:var(--mustard)">Trang chủ</a></li>
                <li class="breadcrumb-item">
                    <a href="category.php?id=<?= $catId ?>" style="color:var(--mustard)">
                        <?= $catName ?>
                    </a>
                </li>
                <li class="breadcrumb-item active" style="color:var(--muted)"><?= $prodName ?></li>
            </ol>
        </nav>
    </div>
</header>

<section class="section pt-4">
    <div class="container">
        <div class="row g-5 align-items-start">
            <!-- Ảnh sản phẩm -->
            <div class="col-md-5">
                <div class="detail-img">
                    <img src="<?= $mainImg ?>" alt="<?= $prodName ?>"
                        onerror="this.onerror=null;this.src='img/favicon.png';this.classList.add('img-fallback')">
                </div>
            </div>

            <!-- Thông tin sản phẩm -->
            <div class="col-md-7">
                <span
                    style="background:var(--line);color:var(--muted);border-radius:999px;padding:.25rem .9rem;font-size:.85rem">
                    <?= $catName ?>
                </span>
                <h1 class="mt-2 mb-3" style="color:var(--bun);font-size:clamp(1.8rem,4vw,2.6rem)">
                    <?= $prodName ?>
                </h1>
                <div class="price mb-3" style="font-size:2rem"><?= Product::formatPrice($product['price'] ?? 0) ?></div>

                <?php if (!empty($product['description'])): ?>
                    <p style="color:var(--muted);line-height:1.8;margin-bottom:2rem">
                        <?= nl2br(htmlspecialchars($product['description'], ENT_QUOTES, 'UTF-8')) ?>
                    </p>
                <?php endif; ?>

                <?php if (!empty($product['is_available'])): ?>
                    <div class="d-flex flex-wrap gap-3 align-items-center">
                        <div class="d-flex align-items-center gap-2">
                            <button type="button" class="btn btn-sm" id="btnMinus"
                                style="background:var(--line);color:var(--bun);border:0;width:36px;height:36px;border-radius:50%;font-size:1.2rem"
                                onclick="changeDetailQty(-1)">−</button>
                            <span id="detailQty"
                                style="min-width:2rem;text-align:center;font-size:1.1rem;font-weight:600">1</span>
                            <button type="button" class="btn btn-sm"
                                style="background:var(--line);color:var(--bun);border:0;width:36px;height:36px;border-radius:50%;font-size:1.2rem"
                                onclick="changeDetailQty(1)">+</button>
                        </div>
                        <button type="button" class="btn btn-ketchup btn-lg flex-grow-1" id="addDetailToCartBtn"
                            onclick="addDetailToCart(<?= $pid ?>)">
                            <i class="bi bi-bag-plus me-2"></i>Thêm vào giỏ hàng
                        </button>
                    </div>
                <?php else: ?>
                    <div class="alert alert-secondary">Sản phẩm này đang tạm ngưng bán.</div>
                <?php endif; ?>

                <div class="mt-4">
                    <a href="category.php?id=<?= $catId ?>" class="btn btn-outline-bun btn-sm">
                        <i class="bi bi-arrow-left me-1"></i>Quay lại danh mục
                    </a>
                </div>
            </div>
        </div>

        <!-- Sản phẩm liên quan -->
        <?php if (!empty($related)): ?>
            <div class="mt-5">
                <h3 class="script mb-4" style="color:var(--mustard)">Món khác trong danh mục</h3>
                <div class="row g-4">
                    <?php foreach ($related as $p): ?>
                        <?php
                        $rPid = (int) ($p['product_id'] ?? 0);
                        $rName = htmlspecialchars($p['product_name'] ?? '', ENT_QUOTES, 'UTF-8');
                        $rDesc = htmlspecialchars($p['description'] ?? '', ENT_QUOTES, 'UTF-8');
                        $rImg = htmlspecialchars(!empty($p['image_url']) ? $p['image_url'] : 'img/favicon.png', ENT_QUOTES, 'UTF-8');
                        $rPrice = Product::formatPrice($p['price'] ?? 0);
                        $rIsOut = isset($p['is_available']) && !(int) $p['is_available'];
                        ?>
                        <div class="col-6 col-md-4 col-lg-3">
                            <article class="product-card position-relative">
                                <?php if ($rIsOut): ?>
                                    <span class="tag-out">Tạm hết</span>
                                <?php endif; ?>
                                <div class="product-thumb">
                                    <a href="product_detail.php?id=<?= $rPid ?>"
                                        class="d-flex align-items-center justify-content-center w-100 h-100"
                                        aria-label="<?= $rName ?>">
                                        <img src="<?= $rImg ?>" alt="<?= $rName ?>" loading="lazy"
                                            onerror="this.onerror=null;this.src='img/favicon.png';this.style.opacity='.15';this.style.filter='invert(1)';this.style.maxWidth='40%'">
                                    </a>
                                </div>
                                <div class="product-body">
                                    <h3>
                                        <a href="product_detail.php?id=<?= $rPid ?>" class="text-decoration-none"
                                            style="color:inherit">
                                            <?= $rName ?>
                                        </a>
                                    </h3>
                                    <p><?= $rDesc ?></p>
                                    <div class="product-foot">
                                        <span class="price"><?= $rPrice ?></span>
                                        <button class="btn-add" type="button" data-pid="<?= $rPid ?>" <?= $rIsOut ? 'disabled' : '' ?>>
                                            <i class="bi bi-bag-plus"></i> Thêm
                                        </button>
                                    </div>
                                </div>
                            </article>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- Toast thông báo thêm giỏ -->
<div class="toast-container position-fixed bottom-0 end-0 p-3" style="z-index:9999">
    <div id="cartToast" class="toast align-items-center border-0" role="alert"
        style="background:var(--panel);color:var(--bun);border:1px solid var(--line) !important">
        <div class="d-flex">
            <div class="toast-body" id="toastMsg">Đã thêm vào giỏ hàng!</div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
        </div>
    </div>
</div>

<script>
    let detailQty = 1;

    function changeDetailQty(delta) {
        detailQty = Math.max(1, detailQty + delta);
        document.getElementById('detailQty').textContent = detailQty;
    }

    function addDetailToCart(pid) {
        const btn = document.getElementById('addDetailToCartBtn');
        if (btn) btn.disabled = true;

        const formData = new FormData();
        formData.append('action', 'add');
        formData.append('product_id', pid);
        formData.append('quantity', detailQty);

        fetch('cart_action.php', {
            method: 'POST',
            body: formData
        })
            .then(r => r.json())
            .then(data => {
                const toastEl = document.getElementById('cartToast');
                const toastMsg = document.getElementById('toastMsg');
                const count = data.cartCount ?? data.cart_count ?? 0;

                if (data.success) {
                    toastMsg.textContent = 'Đã thêm ' + detailQty + ' món vào giỏ hàng!';
                    updateDetailBadge(count);
                } else {
                    toastMsg.textContent = data.message || 'Có lỗi xảy ra.';
                }

                if (typeof bootstrap !== 'undefined' && bootstrap.Toast) {
                    new bootstrap.Toast(toastEl, { delay: 2500 }).show();
                } else {
                    alert(toastMsg.textContent);
                }
            })
            .catch(() => {
                alert('Lỗi kết nối máy chủ, vui lòng thử lại.');
            })
            .finally(() => {
                if (btn) btn.disabled = false;
            });
    }

    function updateDetailBadge(count) {
        const badge = document.getElementById('cartBadge');
        if (badge) {
            badge.textContent = count;
            badge.style.display = count > 0 ? '' : 'none';
        }
    }
</script>

<?php require_once 'footer.php'; ?>