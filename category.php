<?php
require_once __DIR__ . '/models/config.php';
require_once __DIR__ . '/models/category.php';

$categoryModel = new Category();

// Lấy ID danh mục từ URL
$catId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
// Lấy tiêu chí sắp xếp từ URL
$sort = $_GET['sort'] ?? 'new';
// Lấy từ khóa tìm kiếm
$q = trim($_GET['q'] ?? '');
// Phân trang
$page = max(1, isset($_GET['page']) ? (int) $_GET['page'] : 1);
$perPage = 12;

$allowedSorts = ['new', 'price_asc', 'price_desc', 'name'];
if (!in_array($sort, $allowedSorts, true)) {
    $sort = 'new';
}

// Lấy thông tin danh mục hiện tại và danh sách sản phẩm đã lọc/sắp xếp/phân trang
$currentCat = $categoryModel->getCategoryById($catId);
$filteredProducts = $categoryModel->getFilteredProducts($catId, (bool) $currentCat, $q, $sort);
$pagination = $categoryModel->paginateProducts($filteredProducts, $page, $perPage);

$pagedProducts = $pagination['items'];
$totalItems = $pagination['totalItems'];
$totalPages = $pagination['totalPages'];
$page = $pagination['currentPage'];

$currentQueryParams = [
    'id' => $currentCat ? $catId : 0,
    'sort' => $sort,
    'q' => $q,
    'page' => $page,
];

$title = $currentCat ? $currentCat['category_name'] : 'Tất cả món';
$pageTitle = $title . ' - Fast Food';
$currentPage = 'category';

require_once 'header.php';
?>

<header class="page-head">
    <div class="container">
        <h1 class="script"><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></h1>
        <p class="text-muted-2 mb-0">
            <?= $totalItems ?> món đang có trong thực đơn
            <?php if ($q !== ''): ?>
                cho từ khóa "<strong><?= htmlspecialchars($q, ENT_QUOTES, 'UTF-8') ?></strong>"
            <?php endif; ?>
        </p>
    </div>
</header>

<section class="section pt-4">
    <div class="container">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
            <!-- Lọc theo danh mục -->
            <nav class="filter-pills" aria-label="Lọc theo danh mục">
                <a href="<?= htmlspecialchars($categoryModel->buildFilterUrl($currentQueryParams, ['id' => null, 'page' => null]), ENT_QUOTES, 'UTF-8') ?>"
                    class="<?= !$currentCat ? 'active' : '' ?>">Tất cả</a>
                <?php foreach ($navCategories as $c): ?>
                    <a href="<?= htmlspecialchars($categoryModel->buildFilterUrl($currentQueryParams, ['id' => (int) $c['category_id'], 'page' => null]), ENT_QUOTES, 'UTF-8') ?>"
                        class="<?= $catId === (int) $c['category_id'] ? 'active' : '' ?>">
                        <?= htmlspecialchars($c['category_name'], ENT_QUOTES, 'UTF-8') ?>
                    </a>
                <?php endforeach; ?>
            </nav>

            <!-- Sắp xếp, Tìm Kiếm -->
            <form method="get" action="category.php" class="menu-toolbar" id="filterForm">
                <?php if ($currentCat): ?>
                    <input type="hidden" name="id" value="<?= $catId ?>">
                <?php endif; ?>

                <div class="sort-control">
                    <label for="sort" class="sort-label">Sắp xếp</label>
                    <select id="sort" name="sort" class="form-select form-select-sm dark sort-select"
                        onchange="this.form.submit()">
                        <option value="new" <?= $sort === 'new' ? 'selected' : '' ?>>Mới nhất</option>
                        <option value="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>>Giá thấp đến cao</option>
                        <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>Giá cao đến thấp
                        </option>
                        <option value="name" <?= $sort === 'name' ? 'selected' : '' ?>>Tên A–Z</option>
                    </select>
                </div>

                <div class="search-control">
                    <input type="search" name="q" class="form-control form-control-sm dark search-input"
                        placeholder="Tìm tên món..." value="<?= htmlspecialchars($q, ENT_QUOTES, 'UTF-8') ?>"
                        aria-label="Tìm kiếm tên món">
                    <?php if ($q !== ''): ?>
                        <a href="<?= htmlspecialchars($categoryModel->buildFilterUrl($currentQueryParams, ['q' => null, 'page' => null]), ENT_QUOTES, 'UTF-8') ?>"
                            class="search-clear" title="Xóa từ khóa" aria-label="Xóa từ khóa">&times;</a>
                    <?php endif; ?>
                    <button type="submit" class="btn-search-go" aria-label="Tìm kiếm">Tìm</button>
                </div>
            </form>
        </div>
            
        <!-- Danh sách món ănx -->
        <div class="row g-4">
            <?php if (!empty($pagedProducts)): ?>
                <?php foreach ($pagedProducts as $p): ?>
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
                                        onerror="this.onerror=null;this.src='img/favicon.png';this.style.opacity='.15';this.style.filter='invert(1)';this.style.maxWidth='40%'">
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
                    <div class="empty-state">
                        <p class="mb-3">
                            <?= $q !== '' ? 'Không tìm thấy món nào khớp với "' . htmlspecialchars($q, ENT_QUOTES, 'UTF-8') . '".' : 'Danh mục này chưa có món nào.' ?>
                        </p>
                        <a href="category.php" class="btn btn-ketchup">Xem tất cả món</a>
                    </div>
                </div>
            <?php endif; ?>
        </div>
        <!-- Phân trang -->
        <?php if ($totalPages > 1): ?>
            <nav class="pagination-wrap mt-5" aria-label="Phân trang thực đơn">
                <a class="page-pill <?= $page <= 1 ? 'disabled' : '' ?>"
                    href="<?= $page <= 1 ? '#' : htmlspecialchars($categoryModel->buildFilterUrl($currentQueryParams, ['page' => $page - 1]), ENT_QUOTES, 'UTF-8') ?>"
                    aria-disabled="<?= $page <= 1 ? 'true' : 'false' ?>">&laquo; Trước</a>

                <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                    <a class="page-pill <?= $i === $page ? 'active' : '' ?>"
                        href="<?= htmlspecialchars($categoryModel->buildFilterUrl($currentQueryParams, ['page' => $i]), ENT_QUOTES, 'UTF-8') ?>">
                        <?= $i ?>
                    </a>
                <?php endfor; ?>

                <a class="page-pill <?= $page >= $totalPages ? 'disabled' : '' ?>"
                    href="<?= $page >= $totalPages ? '#' : htmlspecialchars($categoryModel->buildFilterUrl($currentQueryParams, ['page' => $page + 1]), ENT_QUOTES, 'UTF-8') ?>"
                    aria-disabled="<?= $page >= $totalPages ? 'true' : 'false' ?>">Sau &raquo;</a>
            </nav>
        <?php endif; ?>
    </div>
</section>

<?php require_once 'footer.php'; ?>