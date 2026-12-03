<?php
$pageTitle = 'Quản Lý Danh Mục - Fast Food Admin';
$activeMenu = 'categories';
require_once __DIR__ . '/header.php';

$msg = '';
$msgType = 'success';

// Xử lý Xóa danh mục
if (isset($_GET['delete_id'])) {
    $delId = (int) $_GET['delete_id'];

    // Kiểm tra xem danh mục có sản phẩm nào không
    $chkStmt = $db->prepare("SELECT COUNT(*) AS cnt FROM products WHERE category_id = ?");
    $chkStmt->bind_param('i', $delId);
    $chkStmt->execute();
    $prodCount = (int) ($chkStmt->get_result()->fetch_assoc()['cnt'] ?? 0);

    if ($prodCount > 0) {
        $_SESSION['flash_msg'] = "Không thể xóa danh mục này vì đang có {$prodCount} sản phẩm liên kết. Bạn cần chuyển hoặc xóa các sản phẩm đó trước!";
        $_SESSION['flash_type'] = 'danger';
    } else {
        $del = $db->prepare("DELETE FROM categories WHERE category_id = ?");
        $del->bind_param('i', $delId);
        if ($del->execute()) {
            $_SESSION['flash_msg'] = 'Đã xóa danh mục thành công!';
            $_SESSION['flash_type'] = 'success';
        } else {
            $_SESSION['flash_msg'] = 'Lỗi xóa danh mục: ' . $db->error;
            $_SESSION['flash_type'] = 'danger';
        }
    }
    header('Location: categories.php');
    exit;
}

// Xử lý Thêm mới hoặc Cập nhật danh mục
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_category'])) {
    $categoryId = (int) ($_POST['category_id'] ?? 0);
    $categoryName = trim($_POST['category_name'] ?? '');
    $existingImg = trim($_POST['existing_image'] ?? 'img/favicon.png');
    $imageUrl = $existingImg;

    if ($categoryName === '') {
        $msg = 'Vui lòng nhập tên danh mục.';
        $msgType = 'danger';
    } else {
        // Xử lý upload ảnh nếu có
        if (isset($_FILES['category_image']) && $_FILES['category_image']['error'] === UPLOAD_ERR_OK) {
            $fileTmp = $_FILES['category_image']['tmp_name'];
            $fileName = $_FILES['category_image']['name'];
            $fileExt = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
            $allowed = ['jpg', 'jpeg', 'png', 'webp', 'gif'];

            if (in_array($fileExt, $allowed)) {
                $newFileName = 'cat_' . time() . '_' . rand(100, 999) . '.' . $fileExt;
                $targetPath = __DIR__ . '/../img/' . $newFileName;
                if (move_uploaded_file($fileTmp, $targetPath)) {
                    $imageUrl = 'img/' . $newFileName;
                } else {
                    $msg = 'Không thể lưu file ảnh lên máy chủ. Hãy kiểm tra quyền ghi của thư mục img/.';
                    $msgType = 'danger';
                }
            } else {
                $msg = 'Chỉ chấp nhận các định dạng ảnh: jpg, jpeg, png, webp, gif.';
                $msgType = 'danger';
            }
        } elseif (!empty($_POST['custom_image_url'])) {
            $imageUrl = trim($_POST['custom_image_url']);
        }

        if ($msgType === 'danger') {
            // Có lỗi upload ảnh -> dừng, giữ nguyên form để người dùng sửa
        } elseif ($categoryId > 0) {
            // Cập nhật danh mục
            $stmt = $db->prepare("UPDATE categories SET category_name = ?, image_url = ? WHERE category_id = ?");
            $stmt->bind_param('ssi', $categoryName, $imageUrl, $categoryId);
            if ($stmt->execute()) {
                $_SESSION['flash_msg'] = 'Đã cập nhật danh mục "' . $categoryName . '" thành công!';
                $_SESSION['flash_type'] = 'success';
                header('Location: categories.php');
                exit;
            }
            $msg = 'Lỗi cập nhật danh mục: ' . $db->error;
            $msgType = 'danger';
        } else {
            // Thêm mới danh mục
            $stmt = $db->prepare("INSERT INTO categories (category_name, image_url) VALUES (?, ?)");
            $stmt->bind_param('ss', $categoryName, $imageUrl);
            if ($stmt->execute()) {
                $_SESSION['flash_msg'] = 'Đã thêm danh mục mới "' . $categoryName . '" thành công!';
                $_SESSION['flash_type'] = 'success';
                header('Location: categories.php');
                exit;
            }
            $msg = 'Lỗi thêm danh mục: ' . $db->error;
            $msgType = 'danger';
        }
    }
}

// Lấy flash message nếu có
if (!empty($_SESSION['flash_msg'])) {
    $msg = $_SESSION['flash_msg'];
    $msgType = $_SESSION['flash_type'] ?? 'success';
    unset($_SESSION['flash_msg'], $_SESSION['flash_type']);
}

// Lấy danh sách danh mục kèm số lượng sản phẩm
$categories = $db->query("
    SELECT c.*, COUNT(p.product_id) AS total_products
    FROM categories c
    LEFT JOIN products p ON c.category_id = p.category_id
    GROUP BY c.category_id, c.category_name, c.image_url
    ORDER BY c.category_id ASC
")->fetch_all(MYSQLI_ASSOC);
?>

<div class="page-header">
    <div>
        <h1>Quản Lý Danh Mục Thực Đơn</h1>
        <p class="text-muted mb-0">Phân loại các nhóm món ăn như Burgers, Pizzas, Drinks, Side Dishes...</p>
    </div>
    <div>
        <button class="btn btn-danger d-flex align-items-center gap-1 shadow-sm" data-bs-toggle="modal"
            data-bs-target="#categoryModal" onclick="openAddCatModal()">
            <i class="bi bi-plus-lg"></i> Thêm danh mục mới
        </button>
    </div>
</div>

<!-- Flash Message -->
<?php if ($msg): ?>
    <div class="alert alert-<?= $msgType ?> alert-dismissible fade show shadow-sm" role="alert">
        <i class="bi bi-<?= $msgType === 'success' ? 'check-circle-fill' : 'exclamation-triangle-fill' ?> me-2"></i>
        <?= htmlspecialchars($msg) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Đóng"></button>
    </div>
<?php endif; ?>

<!-- Danh sách danh mục -->
<div class="admin-card p-0 overflow-hidden">
    <div class="table-responsive">
        <table class="table admin-table mb-0">
            <thead>
                <tr>
                    <th style="width: 70px;">ID</th>
                    <th style="width: 80px;">Icon / Ảnh</th>
                    <th>Tên Danh Mục</th>
                    <th>Số Món Đang Có</th>
                    <th>Đường Dẫn Ảnh</th>
                    <th class="text-end" style="width: 140px;">Thao Tác</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($categories)): ?>
                    <?php foreach ($categories as $cat): ?>
                        <?php
                        $imgSrc = !empty($cat['image_url']) ? '../' . $cat['image_url'] : '../img/favicon.png';
                        if (str_starts_with($cat['image_url'] ?? '', 'http')) {
                            $imgSrc = $cat['image_url'];
                        }
                        ?>
                        <tr>
                            <td class="text-muted fw-bold">#<?= (int) $cat['category_id'] ?></td>
                            <td>
                                <img src="<?= htmlspecialchars($imgSrc) ?>" alt="<?= htmlspecialchars($cat['category_name']) ?>"
                                    class="thumb-img" onerror="this.onerror=null;this.src='../img/favicon.png';">
                            </td>
                            <td>
                                <strong class="text-dark fs-6"><?= htmlspecialchars($cat['category_name']) ?></strong>
                            </td>
                            <td>
                                <a href="products.php?category_id=<?= (int) $cat['category_id'] ?>" class="text-decoration-none">
                                    <span class="badge bg-primary rounded-pill px-3 py-1">
                                        <?= (int) $cat['total_products'] ?> món
                                    </span>
                                </a>
                            </td>
                            <td>
                                <code class="small text-muted"><?= htmlspecialchars($cat['image_url'] ?? 'Mặc định') ?></code>
                            </td>
                            <td class="text-end">
                                <!-- Nút Sửa -->
                                <button type="button" class="btn btn-sm btn-outline-primary me-1"
                                    onclick="openEditCatModal(<?= htmlspecialchars(json_encode($cat, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8') ?>)" title="Chỉnh sửa danh mục">
                                    <i class="bi bi-pencil-square"></i>
                                </button>
                                <!-- Nút Xóa -->
                                <button type="button" class="btn btn-sm btn-outline-danger btn-delete-cat"
                                    data-id="<?= (int) $cat['category_id'] ?>"
                                    data-name="<?= htmlspecialchars($cat['category_name'], ENT_QUOTES, 'UTF-8') ?>"
                                    title="Xóa danh mục">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" class="text-center py-4 text-muted">Chưa có danh mục nào. Hãy tạo danh mục đầu tiên!
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Thêm / Sửa Danh Mục -->
<div class="modal fade" id="categoryModal" tabindex="-1" aria-labelledby="categoryModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" action="categories.php" enctype="multipart/form-data" class="modal-content">
            <input type="hidden" name="save_category" value="1">
            <input type="hidden" name="category_id" id="modal_cat_id" value="0">
            <input type="hidden" name="existing_image" id="modal_cat_existing_image" value="img/favicon.png">

            <div class="modal-header bg-light">
                <h5 class="modal-title fw-bold" id="categoryModalLabel">Thêm Danh Mục Mới</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>

            <div class="modal-body p-4">
                <div class="mb-3">
                    <label class="form-label fw-semibold">Tên danh mục <span class="text-danger">*</span></label>
                    <input type="text" name="category_name" id="modal_cat_name" class="form-control"
                        placeholder="VD: Burgers, Pizzas, Tráng miệng..." required>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold">Ảnh đại diện danh mục</label>
                    <div class="d-flex align-items-center gap-3 mb-2">
                        <img src="../img/favicon.png" id="cat_image_preview" alt="Preview" class="rounded border p-1"
                            style="width: 60px; height: 60px; object-fit: contain; background:#f8fafc;">
                        <div class="flex-grow-1">
                            <input type="file" name="category_image" class="form-control form-control-sm mb-1"
                                accept="image/*" onchange="previewCatFile(this)">
                            <input type="text" name="custom_image_url" id="modal_cat_custom_url"
                                class="form-control form-control-sm"
                                placeholder="Hoặc điền link: img/category-burger.png"
                                oninput="previewCatUrl(this.value)">
                        </div>
                    </div>
                    <small class="text-muted">Hình ảnh hiển thị ở các ô chọn danh mục trên trang chủ.</small>
                </div>
            </div>

            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy bỏ</button>
                <button type="submit" class="btn btn-danger px-4">Lưu danh mục</button>
            </div>
        </form>
    </div>
</div>

<script>
    function openAddCatModal() {
        document.getElementById('categoryModalLabel').innerText = 'Thêm Danh Mục Mới';
        document.getElementById('modal_cat_id').value = '0';
        document.getElementById('modal_cat_name').value = '';
        document.getElementById('modal_cat_existing_image').value = 'img/favicon.png';
        document.getElementById('modal_cat_custom_url').value = '';
        document.querySelector('input[name="category_image"]').value = '';
        document.getElementById('cat_image_preview').src = '../img/favicon.png';
    }

    function openEditCatModal(cat) {
        document.getElementById('categoryModalLabel').innerText = 'Chỉnh Sửa Danh Mục: ' + cat.category_name;
        document.getElementById('modal_cat_id').value = cat.category_id;
        document.getElementById('modal_cat_name').value = cat.category_name;
        document.getElementById('modal_cat_existing_image').value = cat.image_url || 'img/favicon.png';
        document.getElementById('modal_cat_custom_url').value = cat.image_url || '';
        document.querySelector('input[name="category_image"]').value = '';

        let imgSrc = cat.image_url ? (cat.image_url.startsWith('http') ? cat.image_url : '../' + cat.image_url) : '../img/favicon.png';
        document.getElementById('cat_image_preview').src = imgSrc;

        const modal = new bootstrap.Modal(document.getElementById('categoryModal'));
        modal.show();
    }

    function previewCatFile(input) {
        if (input.files && input.files[0]) {
            const reader = new FileReader();
            reader.onload = function (e) {
                document.getElementById('cat_image_preview').src = e.target.result;
            }
            reader.readAsDataURL(input.files[0]);
        }
    }

    function previewCatUrl(url) {
        if (url.trim() !== '') {
            let src = url.startsWith('http') ? url : '../' + url;
            document.getElementById('cat_image_preview').src = src;
        }
    }

    // Xóa danh mục (nút xóa trước đây chưa có trình xử lý nên bấm không có tác dụng)
    document.addEventListener('click', function (e) {
        const btn = e.target.closest('.btn-delete-cat');
        if (!btn) return;
        confirmAction('Bạn có chắc chắn muốn xóa danh mục "' + btn.dataset.name + '" không?',
            'categories.php?delete_id=' + btn.dataset.id);
    });
</script>

<?php require_once __DIR__ . '/footer.php'; ?>