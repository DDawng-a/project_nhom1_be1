<?php
// Khởi động session
if (session_status() === PHP_SESSION_NONE) session_start();

// Nếu đã đăng nhập rồi thì redirect luôn
if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

require_once __DIR__ . '/models/config.php';
require_once __DIR__ . '/models/db.php';
new Db();
$db = Db::$connection;

$errors  = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName    = trim($_POST['full_name'] ?? '');
    $email       = trim($_POST['email'] ?? '');
    $pass        = $_POST['password'] ?? '';
    $confirm     = $_POST['confirm_password'] ?? '';
    $phone       = trim($_POST['phone'] ?? '');
    $address     = trim($_POST['address'] ?? '');

    // --- Validate ---
    if (!$fullName) {
        $errors[] = 'Họ tên không được để trống.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Email không hợp lệ.';
    }
    if (strlen($pass) < 6) {
        $errors[] = 'Mật khẩu phải có ít nhất 6 ký tự.';
    }
    if ($pass !== $confirm) {
        $errors[] = 'Xác nhận mật khẩu không khớp.';
    }

    // Kiểm tra email đã tồn tại
    if (empty($errors)) {
        $stmt = $db->prepare("SELECT user_id FROM users WHERE email = ? LIMIT 1");
        $stmt->bind_param('s', $email);
        $stmt->execute();
        if ($stmt->get_result()->fetch_assoc()) {
            $errors[] = 'Email này đã được đăng ký. Vui lòng dùng email khác.';
        }
    }

    // --- Lưu vào DB ---
    if (empty($errors)) {
        $hashed  = password_hash($pass, PASSWORD_DEFAULT);
        $role_id = 2; // Customer
        $phoneVal   = $phone ?: null;
        $addressVal = $address ?: null;

        $stmt = $db->prepare(
            "INSERT INTO users (full_name, email, password, phone, address, role_id) VALUES (?, ?, ?, ?, ?, ?)"
        );
        $stmt->bind_param('sssssi', $fullName, $email, $hashed, $phoneVal, $addressVal, $role_id);

        if ($stmt->execute()) {
            // Flash message rồi redirect về login
            $_SESSION['flash_success'] = 'Đăng ký thành công! Vui lòng đăng nhập.';
            header('Location: login.php');
            exit;
        } else {
            $errors[] = 'Có lỗi xảy ra khi lưu tài khoản. Vui lòng thử lại.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Đăng ký - Fast Food</title>
    <link rel="icon" type="image/png" href="img/favicon.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
    <style>
        body { display:flex; align-items:center; justify-content:center; min-height:100vh; padding:2rem 1rem; }
        .auth-card { background:var(--panel); border:1px solid var(--line); border-radius:var(--radius); padding:2.5rem; width:100%; max-width:500px; }
        .form-label { color:var(--muted); }
        .form-control { background:var(--ink); color:var(--bun); border-color:var(--line); }
        .form-control:focus { background:var(--ink); color:var(--bun); border-color:var(--mustard); box-shadow:0 0 0 .2rem rgba(242,177,52,.15); }
        .text-muted { color:var(--muted) !important; }
    </style>
</head>
<body>
<div class="auth-card shadow-lg">
    <div class="text-center mb-4">
        <a href="index.php" class="script" style="font-size:2rem;color:var(--bun)">
            <img src="img/favicon.png" width="32" style="filter:invert(1)"> Fast Food
        </a>
        <h2 class="mt-3 mb-0" style="color:var(--bun)">Tạo tài khoản mới</h2>
    </div>

    <?php if (!empty($errors)): ?>
    <div class="alert alert-danger py-2">
        <ul class="mb-0 ps-3">
            <?php foreach ($errors as $e): ?>
            <li><?= htmlspecialchars($e) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
    <?php endif; ?>

    <form method="post" novalidate>
        <div class="mb-3">
            <label class="form-label" for="full_name">Họ và tên <span class="text-danger">*</span></label>
            <input type="text" id="full_name" name="full_name" class="form-control"
                   value="<?= htmlspecialchars($_POST['full_name'] ?? '') ?>"
                   placeholder="Nguyễn Văn A" required autofocus>
        </div>
        <div class="mb-3">
            <label class="form-label" for="email">Email <span class="text-danger">*</span></label>
            <input type="email" id="email" name="email" class="form-control"
                   value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                   placeholder="email@example.com" required>
        </div>
        <div class="mb-3">
            <label class="form-label" for="password">Mật khẩu <span class="text-danger">*</span></label>
            <div class="input-group">
                <input type="password" id="password" name="password" class="form-control"
                       placeholder="Ít nhất 6 ký tự" required>
                <button class="btn btn-outline-secondary" type="button"
                        onclick="togglePwd('password', this)" tabindex="-1">
                    <i class="bi bi-eye"></i>
                </button>
            </div>
        </div>
        <div class="mb-3">
            <label class="form-label" for="confirm_password">Xác nhận mật khẩu <span class="text-danger">*</span></label>
            <div class="input-group">
                <input type="password" id="confirm_password" name="confirm_password" class="form-control"
                       placeholder="Nhập lại mật khẩu" required>
                <button class="btn btn-outline-secondary" type="button"
                        onclick="togglePwd('confirm_password', this)" tabindex="-1">
                    <i class="bi bi-eye"></i>
                </button>
            </div>
        </div>
        <div class="mb-3">
            <label class="form-label" for="phone">Số điện thoại <span class="text-muted">(tùy chọn)</span></label>
            <input type="tel" id="phone" name="phone" class="form-control"
                   value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>"
                   placeholder="0901 234 567">
        </div>
        <div class="mb-4">
            <label class="form-label" for="address">Địa chỉ <span class="text-muted">(tùy chọn)</span></label>
            <input type="text" id="address" name="address" class="form-control"
                   value="<?= htmlspecialchars($_POST['address'] ?? '') ?>"
                   placeholder="Số nhà, đường, quận, thành phố">
        </div>
        <button type="submit" class="btn btn-ketchup w-100">Đăng ký</button>
    </form>

    <hr style="border-color:var(--line);margin:1.5rem 0">
    <p class="text-center mb-0" style="color:var(--muted)">
        Đã có tài khoản?
        <a href="login.php" style="color:var(--mustard)">Đăng nhập</a>
    </p>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
function togglePwd(id, btn) {
    const inp = document.getElementById(id);
    const icon = btn.querySelector('i');
    if (inp.type === 'password') {
        inp.type = 'text';
        icon.className = 'bi bi-eye-slash';
    } else {
        inp.type = 'password';
        icon.className = 'bi bi-eye';
    }
}
</script>
</body>
</html>
