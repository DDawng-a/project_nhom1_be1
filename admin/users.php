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

$currentAdminId = (int) $_SESSION['user_id'];

// 1. Khóa / Mở khóa tài khoản trước khi xuất HTML
if (isset($_GET['toggle_status_id'])) {
    $targetId = (int) $_GET['toggle_status_id'];

    if ($targetId === $currentAdminId) {
        $_SESSION['flash_msg'] = 'Bạn không thể tự khóa tài khoản quản trị của chính mình!';
        $_SESSION['flash_type'] = 'danger';
    } else {
        $stmt = $db->prepare("UPDATE `users` SET `is_active` = IF(`is_active` = 1, 0, 1) WHERE `user_id` = ?");
        $stmt->bind_param('i', $targetId);
        if ($stmt->execute()) {
            $_SESSION['flash_msg'] = 'Đã thay đổi trạng thái hoạt động của tài khoản thành công!';
            $_SESSION['flash_type'] = 'success';
        } else {
            $_SESSION['flash_msg'] = 'Lỗi cập nhật trạng thái: ' . $db->error;
            $_SESSION['flash_type'] = 'danger';
        }
    }
    header('Location: users.php');
    exit;
}

// 2. Thay đổi vai trò tài khoản (1: Admin, 2: Customer, 3: Shipper)
if (isset($_GET['change_role_id']) && isset($_GET['new_role'])) {
    $targetId = (int) $_GET['change_role_id'];
    $newRole = (int) $_GET['new_role'];

    if ($targetId === $currentAdminId) {
        $_SESSION['flash_msg'] = 'Bạn không thể tự thay đổi quyền của chính mình!';
        $_SESSION['flash_type'] = 'danger';
    } elseif (in_array($newRole, [1, 2, 3], true)) {
        $stmt = $db->prepare("UPDATE `users` SET `role_id` = ? WHERE `user_id` = ?");
        $stmt->bind_param('ii', $newRole, $targetId);
        if ($stmt->execute()) {
            $roleText = match ($newRole) {
                1 => 'Quản trị viên (Admin)',
                3 => 'Giao hàng (Shipper)',
                default => 'Khách hàng (Customer)',
            };
            $_SESSION['flash_msg'] = "Đã cập nhật quyền tài khoản sang '{$roleText}' thành công!";
            $_SESSION['flash_type'] = 'success';
        } else {
            $_SESSION['flash_msg'] = 'Lỗi cập nhật quyền: ' . $db->error;
            $_SESSION['flash_type'] = 'danger';
        }
    }
    header('Location: users.php');
    exit;
}

$pageTitle = 'Quản Lý Người Dùng - Fast Food Admin';
$activeMenu = 'users';
require_once __DIR__ . '/header.php';

$msg = '';
$msgType = 'success';
if (!empty($_SESSION['flash_msg'])) {
    $msg = $_SESSION['flash_msg'];
    $msgType = $_SESSION['flash_type'] ?? 'success';
    unset($_SESSION['flash_msg'], $_SESSION['flash_type']);
}

$search = trim($_GET['search'] ?? '');
$filterRole = (int) ($_GET['role_id'] ?? 0);

$sql = "
    SELECT u.user_id, u.full_name, u.email, u.phone, u.address, u.role_id, u.created_at, u.is_active, r.role_name
    FROM `users` u
    LEFT JOIN `roles` r ON u.role_id = r.role_id
    WHERE 1=1
";
$params = [];
$types = '';

if ($search !== '') {
    $sql .= " AND (u.full_name LIKE ? OR u.email LIKE ? OR u.phone LIKE ?)";
    $like = '%' . $search . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $types .= 'sss';
}

if ($filterRole > 0) {
    $sql .= " AND u.role_id = ?";
    $params[] = $filterRole;
    $types .= 'i';
}

$sql .= " ORDER BY u.role_id ASC, u.user_id DESC";

$stmt = $db->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$users = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
?>

<div class="page-header">
    <div>
        <h1>Quản Lý Tài Khoản Người Dùng</h1>
        <p class="text-muted mb-0">Theo dõi thông tin khách hàng, phân quyền Admin / Shipper / Customer và khóa/mở khóa
            tài khoản.</p>
    </div>
</div>

<?php if ($msg): ?>
    <div class="alert alert-<?= htmlspecialchars($msgType, ENT_QUOTES, 'UTF-8') ?> alert-dismissible fade show shadow-sm"
        role="alert">
        <i class="bi bi-<?= $msgType === 'success' ? 'check-circle-fill' : 'exclamation-triangle-fill' ?> me-2"></i>
        <?= htmlspecialchars($msg, ENT_QUOTES, 'UTF-8') ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Đóng"></button>
    </div>
<?php endif; ?>

<div class="admin-card p-3 mb-4">
    <form method="GET" action="users.php" class="row g-2 align-items-center">
        <div class="col-md-7">
            <div class="input-group input-group-sm">
                <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-muted"></i></span>
                <input type="text" name="search" class="form-control border-start-0"
                    placeholder="Tìm theo Tên, Email hoặc Số điện thoại..."
                    value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>">
            </div>
        </div>

        <div class="col-md-3">
            <select name="role_id" class="form-select form-select-sm" onchange="this.form.submit()">
                <option value="0">-- Tất cả vai trò --</option>
                <option value="1" <?= $filterRole === 1 ? 'selected' : '' ?>>Quản trị viên (Admin)</option>
                <option value="2" <?= $filterRole === 2 ? 'selected' : '' ?>>Khách hàng (Customer)</option>
                <option value="3" <?= $filterRole === 3 ? 'selected' : '' ?>>Giao hàng (Shipper)</option>
            </select>
        </div>

        <div class="col-md-2 d-flex gap-1">
            <button type="submit" class="btn btn-sm btn-dark w-100">Tìm kiếm</button>
            <?php if ($search !== '' || $filterRole > 0): ?>
                <a href="users.php" class="btn btn-sm btn-outline-secondary" title="Đặt lại"><i
                        class="bi bi-arrow-counterclockwise"></i></a>
            <?php endif; ?>
        </div>
    </form>
</div>

<div class="admin-card p-0 overflow-hidden">
    <div class="table-responsive">
        <table class="table admin-table mb-0">
            <thead>
                <tr>
                    <th style="width: 60px;">ID</th>
                    <th>Họ Và Tên</th>
                    <th>Email</th>
                    <th>Số Điện Thoại</th>
                    <th>Địa Chỉ</th>
                    <th>Vai Trò</th>
                    <th>Trạng Thái</th>
                    <th class="text-end" style="min-width: 220px;">Thao Tác</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($users)): ?>
                    <?php foreach ($users as $u): ?>
                        <?php
                        $roleId = (int) $u['role_id'];
                        $isActive = (int) $u['is_active'] === 1;
                        $isSelf = (int) $u['user_id'] === $currentAdminId;
                        ?>
                        <tr>
                            <td class="text-muted fw-bold">#<?= (int) $u['user_id'] ?></td>
                            <td>
                                <strong class="text-dark"><?= htmlspecialchars($u['full_name'], ENT_QUOTES, 'UTF-8') ?></strong>
                                <?php if ($isSelf): ?>
                                    <span class="badge bg-danger ms-1" style="font-size: 0.65rem;">Chính bạn</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <a href="mailto:<?= htmlspecialchars($u['email'], ENT_QUOTES, 'UTF-8') ?>"
                                    class="text-decoration-none text-secondary">
                                    <?= htmlspecialchars($u['email'], ENT_QUOTES, 'UTF-8') ?>
                                </a>
                            </td>
                            <td><?= htmlspecialchars($u['phone'] ?: 'Chưa cập nhật', ENT_QUOTES, 'UTF-8') ?></td>
                            <td>
                                <small class="text-muted d-inline-block text-truncate" style="max-width: 200px;">
                                    <?= htmlspecialchars($u['address'] ?: 'Chưa cập nhật', ENT_QUOTES, 'UTF-8') ?>
                                </small>
                            </td>
                            <td>
                                <?php if ($roleId === 1): ?>
                                    <span class="badge bg-danger rounded-pill px-2 py-1"><i
                                            class="bi bi-shield-lock me-1"></i>Admin</span>
                                <?php elseif ($roleId === 3): ?>
                                    <span class="badge bg-info text-dark rounded-pill px-2 py-1"><i
                                            class="bi bi-truck me-1"></i>Shipper</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary rounded-pill px-2 py-1"><i
                                            class="bi bi-person me-1"></i>Customer</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($isActive): ?>
                                    <span class="badge bg-success rounded-pill px-2 py-1"><i
                                            class="bi bi-check-circle me-1"></i>Hoạt động</span>
                                <?php else: ?>
                                    <span class="badge bg-danger rounded-pill px-2 py-1"><i class="bi bi-lock me-1"></i>Đã
                                        khóa</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end">
                                <?php if (!$isSelf): ?>
                                    <?php if ($isActive): ?>
                                        <button type="button" class="btn btn-sm btn-outline-warning me-1"
                                            onclick="confirmAction('Bạn có muốn khóa tài khoản này không? Người này sẽ không thể đăng nhập.', 'users.php?toggle_status_id=<?= (int) $u['user_id'] ?>')"
                                            title="Khóa tài khoản">
                                            <i class="bi bi-lock"></i> Khóa
                                        </button>
                                    <?php else: ?>
                                        <button type="button" class="btn btn-sm btn-outline-success me-1"
                                            onclick="confirmAction('Bạn có muốn mở khóa cho tài khoản này?', 'users.php?toggle_status_id=<?= (int) $u['user_id'] ?>')"
                                            title="Mở khóa tài khoản">
                                            <i class="bi bi-unlock"></i> Mở
                                        </button>
                                    <?php endif; ?>

                                    <?php if ($roleId !== 3): ?>
                                        <button type="button" class="btn btn-sm btn-outline-info me-1"
                                            onclick="confirmAction('Cấp quyền Shipper cho tài khoản này?', 'users.php?change_role_id=<?= (int) $u['user_id'] ?>&new_role=3')"
                                            title="Cấp quyền Shipper">
                                            <i class="bi bi-truck"></i> Shipper
                                        </button>
                                    <?php endif; ?>

                                    <?php if ($roleId !== 1): ?>
                                        <button type="button" class="btn btn-sm btn-outline-danger me-1"
                                            onclick="confirmAction('Cấp quyền Quản trị viên (Admin) cho tài khoản này?', 'users.php?change_role_id=<?= (int) $u['user_id'] ?>&new_role=1')"
                                            title="Nâng quyền lên Admin">
                                            <i class="bi bi-shield-plus"></i> Admin
                                        </button>
                                    <?php endif; ?>

                                    <?php if ($roleId !== 2): ?>
                                        <button type="button" class="btn btn-sm btn-outline-secondary"
                                            onclick="confirmAction('Đặt tài khoản này về Khách hàng (Customer)?', 'users.php?change_role_id=<?= (int) $u['user_id'] ?>&new_role=2')"
                                            title="Chuyển về Customer">
                                            <i class="bi bi-person"></i>
                                        </button>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span class="text-muted small fst-italic">Tài khoản đang online</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="8" class="text-center py-4 text-muted">Không tìm thấy tài khoản người dùng nào.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>