<?php
// Xử lý đăng xuất
if (session_status() === PHP_SESSION_NONE) session_start();

// Xóa toàn bộ dữ liệu session
$_SESSION = [];

// Xóa cookie session nếu có
if (isset($_COOKIE[session_name()])) {
    setcookie(session_name(), '', time() - 3600, '/');
}

// Hủy session
session_destroy();

// Redirect về trang chủ
header('Location: index.php');
exit;
