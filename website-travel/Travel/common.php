<?php
session_start();
require __DIR__ . '/db.php';
$conn->set_charset('utf8mb4');

function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

function require_admin() {
    if (!isset($_SESSION['user']) || ($_SESSION['role'] ?? '') !== 'admin') {
        header('Location: login.php');
        exit;
    }
}

function current_user_id() {
    global $conn;
    if (!isset($_SESSION['user'])) return 0;
    $stmt = $conn->prepare('SELECT id FROM users WHERE username = ?');
    $stmt->bind_param('s', $_SESSION['user']);
    $stmt->execute();
    return (int)($stmt->get_result()->fetch_assoc()['id'] ?? 0);
}

function csrf_field() {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return '<input type="hidden" name="csrf" value="' . $_SESSION['csrf'] . '">';
}

function check_csrf() {
    if (empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], (string)($_POST['csrf'] ?? ''))) {
        http_response_code(403);
        exit('Phiên làm việc không hợp lệ, hãy tải lại trang.');
    }
}

function page_start($title) {
    echo '<!DOCTYPE html><html lang="vi"><head><meta charset="utf-8">'
       . '<meta name="viewport" content="width=device-width, initial-scale=1"><title>' . e($title) . '</title>'
       . '<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">'
       . '<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>'
       . '<style>
body{font-family:Segoe UI,Arial,sans-serif;max-width:1000px;margin:0 auto;padding:16px;background:#f6f9fb;color:#222}
a{color:#00796b}
input,select,textarea,button{font:inherit;padding:9px;border:1px solid #bbb;border-radius:6px;box-sizing:border-box}
button{background:#00796b;color:#fff;border:0;cursor:pointer}
form.stack label{display:block;margin-bottom:12px}
form.stack input,form.stack select,form.stack textarea{display:block;width:100%}
#map{height:380px;border-radius:8px;margin:16px 0}
.grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(240px,1fr));gap:14px}
.card{background:#fff;border:1px solid #ddd;border-radius:8px;padding:12px}
img{max-width:100%;border-radius:6px}
.error{color:#c62828}
.menu{display:flex;flex-wrap:wrap;align-items:center;gap:8px;padding:10px 14px;background:#fff;border-radius:10px;box-shadow:0 2px 8px rgba(0,0,0,0.08)}
.menu a{padding:8px 14px;border-radius:8px;font-weight:600;text-decoration:none}
.menu a:hover{background:#e0f2f1}
.menu .user{margin-left:auto}
.menu a.logout{background:#e74c3c;color:#fff}
</style></head><body>'
       . '<nav class="menu"><a href="index.html">Trang chủ</a><a href="places.php">Địa điểm</a>'
       . (isset($_SESSION['user'])
           ? '<a href="favorites.php">Yêu thích</a><span class="user">Xin chào, ' . e($_SESSION['user']) . '</span><a class="logout" href="logout.php">Đăng xuất</a>'
           : '<a href="login.php">Đăng nhập</a><a href="register.php">Đăng ký</a>')
       . '</nav>'
       . '<h1>' . e($title) . '</h1>';
}

function page_end() { echo '</body></html>'; }

function tile_js() {
    return "L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png',{maxZoom:19,"
         . "attribution:'&copy; <a href=\"https://www.openstreetmap.org/copyright\">OpenStreetMap</a> contributors'}).addTo(map);";
}
