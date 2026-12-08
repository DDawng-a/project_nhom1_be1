<?php
// Khởi động session
if (session_status() === PHP_SESSION_NONE) session_start();

// Nếu đã đăng nhập rồi thì chuyển hướng theo role trong session
if (!empty($_SESSION['user_id'])) {
    $sessionRole = (int) ($_SESSION['role_id'] ?? $_SESSION['role'] ?? 0);
    if ($sessionRole === 1) {
        header('Location: admin/index.php');
        exit;
    }
    if ($sessionRole === 3) {
        header('Location: shipper.php');
        exit;
    }
    $redirect = $_GET['redirect'] ?? 'index.php';
    $redirect = preg_replace('/[^a-zA-Z0-9_.\-\/]/', '', $redirect);
    header('Location: ' . ($redirect !== '' ? $redirect : 'index.php'));
    exit;
}

require_once __DIR__ . '/models/config.php';
require_once __DIR__ . '/models/db.php';
new Db();
$db = Db::$connection;

$error   = '';
$success = '';

// Lấy flash message từ register
if (!empty($_SESSION['flash_success'])) {
    $success = $_SESSION['flash_success'];
    unset($_SESSION['flash_success']);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $pass  = $_POST['password'] ?? '';

    // Validate cơ bản
    if (!$email || !$pass) {
        $error = 'Vui lòng nhập đầy đủ email và mật khẩu.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Email không hợp lệ.';
    } else {
        // Truy vấn user bằng prepared statement
        $stmt = $db->prepare("SELECT user_id, full_name, password, role_id FROM users WHERE email = ? LIMIT 1");
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();

        if (!$user) {
            $error = 'Email hoặc mật khẩu không đúng.';
        } elseif (isset($user['is_active']) && $user['is_active'] == 0) {
            $error = 'Tài khoản của bạn đã bị khóa. Vui lòng liên hệ quản trị viên.';
        } else {
            // Kiểm tra mật khẩu: ưu tiên bcrypt, fallback plain-text (dữ liệu cũ)
            $valid = false;
            if (password_verify($pass, $user['password'])) {
                $valid = true; // bcrypt hợp lệ
            } elseif ($pass === $user['password']) {
                // Plain-text tương thích (cần cập nhật hash sau)
                $valid = true;
                // Tự động nâng cấp lên bcrypt
                $newHash = password_hash($pass, PASSWORD_DEFAULT);
                $upd = $db->prepare("UPDATE users SET password = ? WHERE user_id = ?");
                $upd->bind_param('si', $newHash, $user['user_id']);
                $upd->execute();
            }

            if ($valid) {
                session_regenerate_id(true);
                $_SESSION['user_id']   = $user['user_id'];
                $_SESSION['user_name'] = $user['full_name'];
                $_SESSION['role_id']   = $user['role_id'];
                $_SESSION['role']      = $user['role_id'];

                $loginRole = (int) $user['role_id'];
                if ($loginRole === 1) {
                    header('Location: admin/index.php');
                    exit;
                }
                if ($loginRole === 3) {
                    header('Location: shipper.php');
                    exit;
                }

                $redirect = $_GET['redirect'] ?? 'index.php';
                $redirect = preg_replace('/[^a-zA-Z0-9_.\-\/]/', '', $redirect);
                header('Location: ' . ($redirect !== '' ? $redirect : 'index.php'));
                exit;
            } else {
                $error = 'Email hoặc mật khẩu không đúng.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Đăng nhập - Fast Food</title>
    <link rel="icon" type="image/png" href="img/favicon.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
    <style>
        body { display:flex; align-items:center; justify-content:center; min-height:100vh; }
        .auth-card { background:var(--panel); border:1px solid var(--line); border-radius:var(--radius); padding:2.5rem; width:100%; max-width:440px; }
        .auth-card h2 { color:var(--bun); }
        .form-label { color:var(--muted); }
        .form-control { background:var(--ink); color:var(--bun); border-color:var(--line); }
        .form-control:focus { background:var(--ink); color:var(--bun); border-color:var(--mustard); box-shadow:0 0 0 .2rem rgba(242,177,52,.15); }
        .form-check-label { color:var(--muted); }
    </style>
</head>
<body>
<div class="auth-card shadow-lg">
    <div class="text-center mb-4">
        <a href="index.php" class="script" style="font-size:2rem;color:var(--bun)">
            <img src="img/favicon.png" width="32" style="filter:invert(1)"> Fast Food
        </a>
        <h2 class="mt-3 mb-0">Đăng nhập</h2>
    </div>

    <?php if ($success): ?>
    <div class="alert alert-success py-2"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
    <div class="alert alert-danger py-2"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="post" novalidate>
        <div class="mb-3">
            <label class="form-label" for="email">Email</label>
            <input type="email" id="email" name="email" class="form-control"
                   value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                   placeholder="email@example.com" required autofocus>
        </div>
        <div class="mb-3">
            <label class="form-label" for="password">Mật khẩu</label>
            <div class="input-group">
                <input type="password" id="password" name="password" class="form-control"
                       placeholder="••••••" required>
                <button class="btn btn-outline-secondary" type="button"
                        onclick="togglePwd('password', this)" tabindex="-1">
                    <i class="bi bi-eye"></i>
                </button>
            </div>
        </div>
        <div class="mb-4 form-check">
            <input class="form-check-input" type="checkbox" id="remember" name="remember">
            <label class="form-check-label" for="remember">Ghi nhớ đăng nhập</label>
        </div>
        <button type="submit" class="btn btn-ketchup w-100">Đăng nhập</button>
    </form>

    <hr style="border-color:var(--line);margin:1.5rem 0">
    <p class="text-center mb-0" style="color:var(--muted)">
        Chưa có tài khoản?
        <a href="register.php" style="color:var(--mustard)">Đăng ký ngay</a>
    </p>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Toggle hiển thị mật khẩu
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
