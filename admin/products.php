<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id']) || (int) ($_SESSION['role_id'] ?? 0) !== 1) {
    $redirectUrl = '../login.php?redirect=' . urlencode($_SERVER['REQUEST_URI']);
    header('Location: ' . $redirectUrl);
    exit;
}

require_once __DIR__ . '/../models/config.php';
require_once __DIR__ . '/../models/db.php';

new Db();
$db = Db::$connection;

$msg     = '';
$msgType = 'success';

// 1. Đổi trạng thái nhanh (Toggle Available)
if (isset($_GET['toggle_id'])) {
    $toggleId = (int) $_GET['toggle_id'];
    $stmt     = $db->prepare("UPDATE `products` SET `is_available` = IF(`is_available` = 1, 0, 1) WHERE `product_id` = ?");
    $stmt->bind_param('i', $toggleId);
    if ($stmt->execute()) {
        $_SESSION['flash_msg']  = 'Đã cập nhật trạng thái hiển thị của món ăn!';
        $_SESSION['flash_type'] = 'success';
    }
    header('Location: products.php');
    exit;
}

// 2. Xóa sản phẩm
if (isset($_GET['delete_id'])) {
    $delId = (int) $_GET['delete_id'];

    $chkStmt = $db->prepare("SELECT COUNT(*) AS cnt FROM `orderdetails` WHERE `product_id` = ?");
    $chkStmt->bind_param('i', $delId);
    $chkStmt->execute();
    $inOrders = (int) ($chkStmt->get_result()->fetch_assoc()['cnt'] ?? 0);

    if ($inOrders > 0) {
        $upd = $db->prepare("UPDATE `products` SET `is_available` = 0 WHERE `product_id` = ?");
        $upd->bind_param('i', $delId);
        $upd->execute();
        $_SESSION['flash_msg']  = 'Món ăn đã có trong lịch sử đơn hàng nên hệ thống tự động chuyển sang chế độ "Ngừng kinh doanh" (Xóa mềm) để bảo toàn dữ liệu giao dịch.';
        $_SESSION['flash_type'] = 'warning';
    } else {
        $del = $db->prepare("DELETE FROM `products` WHERE `product_id` = ?");
        $del->bind_param('i', $delId);
        $del->execute();
        $_SESSION['flash_msg']  = 'Đã xóa món ăn hoàn toàn khỏi hệ thống!';
        $_SESSION['flash_type'] = 'success';
    }
    header('Location: products.php');
    exit;
}

// 3. Thêm mới hoặc Cập nhật sản phẩm qua POST Form
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_product'])) {
    $productId   = (int) ($_POST['product_id'] ?? 0);
    $productName = trim($_POST['product_name'] ?? '');
    $categoryId  = (int) ($_POST['category_id'] ?? 0);
    $price       = (float) ($_POST['price'] ?? 0);
    $description = trim($_POST['description'] ?? '');
    $isAvailable = isset($_POST['is_available']) ? 1 : 0;
    $existingImg = trim($_POST['existing_image'] ?? 'img/favicon.png');
    $imageUrl    = $existingImg;

    if ($productName === '') {
        $msg     = 'Vui lòng nhập tên món ăn.';
        $msgType = 'danger';
    } elseif ($categoryId <= 0) {
        $msg     = 'Vui lòng chọn danh mục hợp lệ.';
        $msgType = 'danger';
    } elseif ($price < 0) {
        $msg     = 'Đơn giá không được nhỏ hơn 0.';
        $msgType = 'danger';
    } else {
        if (isset($_FILES['product_image']) && $_FILES['product_image']['error'] === UPLOAD_ERR_OK) {
            $fileTmp  = $_FILES['product_image']['tmp_name'];
            $fileName = $_FILES['product_image']['name'];
            $fileSize = (int) $_FILES['product_image']['size'];
            $fileExt  = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

            $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
            if (in_array($fileExt, $allowedExtensions, true)) {
                if ($fileSize <= 5 * 1024 * 1024) {
                    $newFileName = 'prod_' . time() . '_' . random_int(1000, 9999) . '.' . $fileExt;
                    $targetPath  = __DIR__ . '/../img/' . $newFileName;
                    if (move_uploaded_file($fileTmp, $targetPath)) {
                        $imageUrl = 'img/' . $newFileName;
                    } else {
                        $msg     = 'Không thể lưu file ảnh lên máy chủ. Hãy kiểm tra quyền ghi của thư mục img/.';
                        $msgType = 'danger';
                    }
                } else {
                    $msg     = 'Kích thước file ảnh vượt quá 5MB.';
                    $msgType = 'danger';
                }
            } else {
                $msg     = 'Chỉ chấp nhận các định dạng ảnh: jpg, jpeg, png, webp, gif.';
                $msgType = 'danger';
            }
        } elseif (!empty($_POST['custom_image_url'])) {
            $imageUrl = trim($_POST['custom_image_url']);
        }

        if ($msgType !== 'danger') {
            if ($productId > 0) {
                $stmt = $db->prepare(
                    "UPDATE `products`
                     SET `product_name` = ?, `category_id` = ?, `price` = ?, `description` = ?, `image_url` = ?, `is_available` = ?
                     WHERE `product_id` = ?"
                );
                $stmt->bind_param('sidssii', $productName, $categoryId, $price, $description, $imageUrl, $isAvailable, $productId);
                if ($stmt->execute()) {
                    $_SESSION['flash_msg']  = 'Đã cập nhật món ăn "' . $productName . '" thành công!';
                    $_SESSION['flash_type'] = 'success';
                    header('Location: products.php');
                    exit;
                }
                $msg     = 'Có lỗi xảy ra khi cập nhật CSDL: ' . $db->error;
                $msgType = 'danger';
            } else {
                $stmt = $db->prepare(
                    "INSERT INTO `products` (`product_name`, `category_id`, `price`, `description`, `image_url`, `is_available`)
                     VALUES (?, ?, ?, ?, ?, ?)"
                );
                $stmt->bind_param('sidssi', $productName, $categoryId, $price, $description, $imageUrl, $isAvailable);
                if ($stmt->execute()) {
                    $_SESSION['flash_msg']  = 'Đã thêm món ăn mới "' . $productName . '" thành công!';
                    $_SESSION['flash_type'] = 'success';
                    header('Location: products.php');
                    exit;
                }
                $msg     = 'Có lỗi xảy ra khi thêm vào CSDL: ' . $db->error;
                $msgType = 'danger';
            }
        }
    }
}

$pageTitle  = 'Quản Lý Món Ăn - Fast Food Admin';
$activeMenu = 'products';
require_once __DIR__ . '/header.php';

if (!empty($_SESSION['flash_msg'])) {
    $msg     = $_SESSION['flash_msg'];
    $msgType = $_SESSION['flash_type'] ?? 'success';
    unset($_SESSION['flash_msg'], $_SESSION['flash_type']);
}

$categories = $db->query("SELECT `category_id`, `category_name` FROM `categories` ORDER BY `category_id`")->fetch_all(MYSQLI_ASSOC);

$search         = trim($_GET['search'] ?? '');
$filterCategory = (int) ($_GET['category_id'] ?? 0);
$filterStatus   = $_GET['status'] ?? 'all';

$sql = "
    SELECT p.*, c.category_name
    FROM `products` p
    JOIN `categories` c ON p.category_id = c.category_id
    WHERE 1=1
";
$params = [];
$types  = '';

if ($search !== '') {
    $sql     .= " AND p.product_name LIKE ?";
    $params[] = '%' . $search . '%';
    $types   .= 's';
}

if ($filterCategory > 0) {
    $sql     .= " AND p.category_id = ?";
    $params[] = $filterCategory;
    $types   .= 'i';
}

if ($filterStatus === 'active') {
    $sql .= " AND p.is_available = 1";
} elseif ($filterStatus === 'hidden') {
    $sql .= " AND p.is_available = 0";
}

$sql .= " ORDER BY p.product_id DESC";

$stmt = $db->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$productList = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
?>

<div class="page-header">
    <div>
        <h1>Quản Lý Món Ăn (Thực Đơn)</h1>
        <p class="text-muted mb-0">Thêm, chỉnh sửa thông tin, giá bán, tải ảnh và điều chỉnh trạng thái món ăn.</p>
    </div>
    <div>
        <button class="btn btn-danger d-flex align-items-center gap-1 shadow-sm" data-bs-toggle="modal"
            data-bs-target="#productModal" onclick="openAddModal()">
            <i class="bi bi-plus-lg"></i> Thêm món ăn mới
        </button>
    </div>
</div>

<!-- Thông báo Flash Message -->
<?php if ($msg): ?>
    <div class="alert alert-<?= $msgType ?> alert-dismissible fade show shadow-sm" role="alert">
        <i
            class="bi bi-<?= $msgType === 'success' ? 'check-circle-fill' : ($msgType === 'warning' ? 'exclamation-triangle-fill' : 'x-circle-fill') ?> me-2"></i>
        <?= htmlspecialchars($msg) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Đóng"></button>
    </div>
<?php endif; ?>

<!-- Thanh lọc & Tìm kiếm -->
<div class="admin-card p-3 mb-4">
    <form method="GET" action="products.php" class="row g-2 align-items-center">
        <!-- Ô tìm kiếm tên món -->
        <div class="col-md-5">
            <div class="input-group input-group-sm">
                <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-muted"></i></span>
                <input type="text" name="search" class="form-control border-start-0"
                    placeholder="Tìm theo tên món ăn..." value="<?= htmlspecialchars($search) ?>">
            </div>
        </div>

        <!-- Lọc theo danh mục -->
        <div class="col-md-3">
            <select name="category_id" class="form-select form-select-sm" onchange="this.form.submit()">
                <option value="0">-- Tất cả danh mục --</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= (int) $cat['category_id'] ?>" <?= $filterCategory === (int) $cat['category_id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($cat['category_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <!-- Lọc theo trạng thái kinh doanh -->
        <div class="col-md-2">
            <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                <option value="all" <?= $filterStatus === 'all' ? 'selected' : '' ?>>Tất cả trạng thái</option>
                <option value="active" <?= $filterStatus === 'active' ? 'selected' : '' ?>>Đang bán</option>
                <option value="hidden" <?= $filterStatus === 'hidden' ? 'selected' : '' ?>>Tạm hết / Ẩn</option>
            </select>
        </div>

        <!-- Nút áp dụng & xóa lọc -->
        <div class="col-md-2 d-flex gap-1">
            <button type="submit" class="btn btn-sm btn-dark w-100">Lọc</button>
            <?php if ($search !== '' || $filterCategory > 0 || $filterStatus !== 'all'): ?>
                <a href="products.php" class="btn btn-sm btn-outline-secondary" title="Xóa bộ lọc"><i
                        class="bi bi-arrow-counterclockwise"></i></a>
            <?php endif; ?>
        </div>
    </form>
</div>

<!-- Bảng hiển thị danh sách sản phẩm -->
<div class="admin-card p-0 overflow-hidden">
    <div class="p-3 border-bottom d-flex justify-content-between align-items-center bg-white">
        <h6 class="fw-bold mb-0 text-dark">
            <i class="bi bi-list-check me-1 text-danger"></i> Danh sách món ăn (<?= count($productList) ?> món)
        </h6>
    </div>

    <div class="table-responsive">
        <table class="table admin-table mb-0">
            <thead>
                <tr>
                    <th style="width: 60px;">ID</th>
                    <th style="width: 70px;">Hình Ảnh</th>
                    <th>Tên Món Ăn</th>
                    <th>Danh Mục</th>
                    <th>Đơn Giá</th>
                    <th>Trạng Thái</th>
                    <th>Ngày Tạo</th>
                    <th class="text-end" style="min-width: 140px;">Thao Tác</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($productList)): ?>
                    <?php foreach ($productList as $p): ?>
                        <?php
                        $isAvail = (int) $p['is_available'] === 1;
                        $imgSrc = !empty($p['image_url']) ? '../' . $p['image_url'] : '../img/favicon.png';
                        // Nếu là URL ngoài
                        if (str_starts_with($p['image_url'] ?? '', 'http')) {
                            $imgSrc = $p['image_url'];
                        }
                        ?>
                        <tr>
                            <td class="text-muted fw-bold">#<?= (int) $p['product_id'] ?></td>
                            <td>
                                <img src="<?= htmlspecialchars($imgSrc) ?>" alt="<?= htmlspecialchars($p['product_name']) ?>"
                                    class="thumb-img" onerror="this.onerror=null;this.src='../img/favicon.png';">
                            </td>
                            <td>
                                <div class="fw-bold text-dark"><?= htmlspecialchars($p['product_name']) ?></div>
                                <small class="text-muted text-truncate d-inline-block" style="max-width: 250px;">
                                    <?= htmlspecialchars($p['description'] ?? '') ?>
                                </small>
                            </td>
                            <td>
                                <span class="badge bg-light text-dark border px-2 py-1">
                                    <?= htmlspecialchars($p['category_name']) ?>
                                </span>
                            </td>
                            <td>
                                <strong class="text-danger"><?= money($p['price']) ?></strong>
                            </td>
                            <td>
                                <?php if ($isAvail): ?>
                                    <a href="products.php?toggle_id=<?= (int) $p['product_id'] ?>" class="text-decoration-none"
                                        title="Bấm để chuyển sang tạm hết">
                                        <span class="badge bg-success rounded-pill px-2 py-1"><i
                                                class="bi bi-check-circle me-1"></i>Đang bán</span>
                                    </a>
                                <?php else: ?>
                                    <a href="products.php?toggle_id=<?= (int) $p['product_id'] ?>" class="text-decoration-none"
                                        title="Bấm để bật bán lại">
                                        <span class="badge bg-secondary rounded-pill px-2 py-1"><i
                                                class="bi bi-dash-circle me-1"></i>Tạm hết</span>
                                    </a>
                                <?php endif; ?>
                            </td>
                            <td><small class="text-muted"><?= date('d/m/Y', strtotime($p['created_at'])) ?></small></td>
                            <td class="text-end">
                                <!-- Nút Sửa -->
                                <button type="button" class="btn btn-sm btn-outline-primary me-1"
                                    onclick="openEditModal(<?= htmlspecialchars(json_encode($p, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8') ?>)" title="Chỉnh sửa">
                                    <i class="bi bi-pencil-square"></i>
                                </button>
                                <!-- Nút Xóa -->
                                <button type="button" class="btn btn-sm btn-outline-danger btn-delete-prod"
                                    data-id="<?= (int) $p['product_id'] ?>"
                                    data-name="<?= htmlspecialchars($p['product_name'], ENT_QUOTES, 'UTF-8') ?>"
                                    title="Xóa món ăn">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="8" class="text-center py-4 text-muted">
                            <i class="bi bi-inbox fs-3 d-block mb-2 text-secondary"></i>
                            Không tìm thấy món ăn nào phù hợp với điều kiện tìm kiếm.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Thêm / Chỉnh Sửa Món Ăn -->
<div class="modal fade" id="productModal" tabindex="-1" aria-labelledby="productModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <form method="POST" action="products.php" enctype="multipart/form-data" class="modal-content">
            <input type="hidden" name="save_product" value="1">
            <input type="hidden" name="product_id" id="modal_product_id" value="0">
            <input type="hidden" name="existing_image" id="modal_existing_image" value="img/favicon.png">

            <div class="modal-header bg-light">
                <h5 class="modal-title fw-bold" id="productModalLabel">Thêm Món Ăn Mới</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>

            <div class="modal-body p-4">
                <div class="row g-3">
                    <!-- Tên món ăn -->
                    <div class="col-md-8">
                        <label class="form-label fw-semibold">Tên món ăn <span class="text-danger">*</span></label>
                        <input type="text" name="product_name" id="modal_product_name" class="form-control"
                            placeholder="VD: Burger bò thượng hạng..." required>
                    </div>

                    <!-- Danh mục -->
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Danh mục <span class="text-danger">*</span></label>
                        <select name="category_id" id="modal_category_id" class="form-select" required>
                            <option value="">-- Chọn danh mục --</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= (int) $cat['category_id'] ?>">
                                    <?= htmlspecialchars($cat['category_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Đơn giá -->
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Đơn giá bán (VNĐ) <span
                                class="text-danger">*</span></label>
                        <div class="input-group">
                            <input type="number" step="500" min="0" name="price" id="modal_price" class="form-control"
                                placeholder="45000" required>
                            <span class="input-group-text">₫</span>
                        </div>
                    </div>

                    <!-- Trạng thái bán -->
                    <div class="col-md-6 d-flex align-items-center pt-3">
                        <div class="form-check form-switch fs-5">
                            <input class="form-check-input" type="checkbox" name="is_available" id="modal_is_available"
                                value="1" checked>
                            <label class="form-check-label fs-6 fw-semibold ms-2" for="modal_is_available">Đang mở bán
                                trên thực đơn</label>
                        </div>
                    </div>

                    <!-- Hình ảnh sản phẩm -->
                    <div class="col-12 border-top pt-3">
                        <label class="form-label fw-semibold">Hình ảnh món ăn</label>
                        <div class="row g-2 align-items-center">
                            <div class="col-sm-2 text-center">
                                <img src="../img/favicon.png" id="image_preview" alt="Preview"
                                    class="rounded border p-1"
                                    style="width: 70px; height: 70px; object-fit: contain; background:#f8fafc;">
                            </div>
                            <div class="col-sm-10">
                                <input type="file" name="product_image" id="modal_image_file" class="form-control mb-2"
                                    accept="image/*" onchange="previewFile(this)">
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text">Hoặc đường dẫn ảnh:</span>
                                    <input type="text" name="custom_image_url" id="modal_custom_image_url"
                                        class="form-control" placeholder="img/burger-1.png"
                                        oninput="previewUrl(this.value)">
                                </div>
                                <small class="text-muted">Hỗ trợ tải lên ảnh (JPG, PNG, WEBP tối đa 5MB) hoặc điền đường
                                    dẫn ảnh có sẵn.</small>
                            </div>
                        </div>
                    </div>

                    <!-- Mô tả món ăn -->
                    <div class="col-12">
                        <label class="form-label fw-semibold">Mô tả chi tiết</label>
                        <textarea name="description" id="modal_description" class="form-control" rows="3"
                            placeholder="Thành phần, vị sốt, hương vị đặc trưng của món ăn..."></textarea>
                    </div>
                </div>
            </div>

            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy bỏ</button>
                <button type="submit" class="btn btn-danger px-4">Lưu thông tin</button>
            </div>
        </form>
    </div>
</div>

<script>
    // Mở modal thêm mới
    function openAddModal() {
        document.getElementById('productModalLabel').innerText = 'Thêm Món Ăn Mới';
        document.getElementById('modal_product_id').value = '0';
        document.getElementById('modal_product_name').value = '';
        document.getElementById('modal_category_id').value = '';
        document.getElementById('modal_price').value = '';
        document.getElementById('modal_description').value = '';
        document.getElementById('modal_is_available').checked = true;
        document.getElementById('modal_existing_image').value = 'img/favicon.png';
        document.getElementById('modal_custom_image_url').value = '';
        document.getElementById('modal_image_file').value = '';
        document.getElementById('image_preview').src = '../img/favicon.png';
    }

    // Mở modal sửa món ăn
    function openEditModal(prod) {
        document.getElementById('productModalLabel').innerText = 'Chỉnh Sửa Món Ăn: ' + prod.product_name;
        document.getElementById('modal_product_id').value = prod.product_id;
        document.getElementById('modal_product_name').value = prod.product_name;
        document.getElementById('modal_category_id').value = prod.category_id;
        document.getElementById('modal_price').value = prod.price;
        document.getElementById('modal_description').value = prod.description || '';
        document.getElementById('modal_is_available').checked = parseInt(prod.is_available) === 1;
        document.getElementById('modal_existing_image').value = prod.image_url || 'img/favicon.png';
        document.getElementById('modal_custom_image_url').value = prod.image_url || '';
        document.getElementById('modal_image_file').value = '';

        let imgSrc = prod.image_url ? (prod.image_url.startsWith('http') ? prod.image_url : '../' + prod.image_url) : '../img/favicon.png';
        document.getElementById('image_preview').src = imgSrc;

        const modal = new bootstrap.Modal(document.getElementById('productModal'));
        modal.show();
    }

    // Xem trước file ảnh khi upload
    function previewFile(input) {
        if (input.files && input.files[0]) {
            const reader = new FileReader();
            reader.onload = function (e) {
                document.getElementById('image_preview').src = e.target.result;
            }
            reader.readAsDataURL(input.files[0]);
        }
    }

    // Xem trước ảnh khi gõ URL
    function previewUrl(url) {
        if (url.trim() !== '') {
            let src = url.startsWith('http') ? url : '../' + url;
            document.getElementById('image_preview').src = src;
        }
    }

    // Kiểm tra nếu có tham số action=new trên URL thì tự mở modal
    document.addEventListener('DOMContentLoaded', function () {
        const urlParams = new URLSearchParams(window.location.search);
        if (urlParams.get('action') === 'new') {
            openAddModal();
            const modal = new bootstrap.Modal(document.getElementById('productModal'));
            modal.show();
        }
    });

    // Xóa an toàn
    document.addEventListener('click', function (e) {
        const btn = e.target.closest('.btn-delete-prod');
        if (!btn) return;
        const id = btn.dataset.id;
        const name = btn.dataset.name;
        confirmAction('Bạn có chắc chắn muốn xóa món "' + name + '" không?', 'products.php?delete_id=' + id);
    });
</script>

<?php require_once __DIR__ . '/footer.php'; ?>