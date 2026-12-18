<?php
require __DIR__ . '/common.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.html');
    exit;
}

$name = trim((string)($_POST['name'] ?? ''));
$email = trim((string)($_POST['email'] ?? ''));
$message = trim((string)($_POST['message'] ?? ''));
$error = '';

if (($_POST['website'] ?? '') !== '') {
    // Ô ẩn dành cho robot: bỏ qua, vẫn báo thành công
    $name = '';
} elseif ($name === '' || mb_strlen($name) > 100) {
    $error = 'Hãy nhập họ tên (tối đa 100 ký tự).';
} elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 255) {
    $error = 'Email không hợp lệ.';
} elseif (mb_strlen($message) < 5 || mb_strlen($message) > 1000) {
    $error = 'Nội dung phản hồi cần từ 5 đến 1000 ký tự.';
}

if (!$error && $name !== '') {
    $stmt = $conn->prepare('INSERT INTO feedback (name, email, message) VALUES (?, ?, ?)');
    $stmt->bind_param('sss', $name, $email, $message);
    $stmt->execute();
}

page_start($error ? 'Chưa gửi được phản hồi' : 'Đã gửi phản hồi');
?>
<style>
.result{max-width:520px;margin:30px auto;padding:32px 28px;background:#fff;border-radius:14px;box-shadow:0 4px 18px rgba(0,0,0,.08);text-align:center}
.result .icon{width:64px;height:64px;margin:0 auto 16px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:32px;color:#fff}
.result .ok{background:#43a047}
.result .fail{background:#e74c3c}
.result p{margin:0 0 20px;font-size:17px;line-height:1.6}
.result .actions{display:flex;flex-wrap:wrap;gap:10px;justify-content:center}
.result .actions a{padding:10px 20px;border-radius:8px;font-weight:600;text-decoration:none;color:#fff;background:#00796b}
.result .actions a.second{background:#eceff1;color:#37474f}
.result .actions a:hover{opacity:.85}
</style>
<div class="result">
<?php if ($error): ?>
  <div class="icon fail">!</div>
  <p><?= e($error) ?></p>
  <div class="actions"><a href="javascript:history.back()">Quay lại sửa</a><a class="second" href="index.html">Về trang chủ</a></div>
<?php else: ?>
  <div class="icon ok">✓</div>
  <p>Cảm ơn bạn! Chúng tôi đã nhận được phản hồi của bạn.</p>
  <div class="actions"><a href="index.html">Về trang chủ</a><a class="second" href="places.php">Xem địa điểm</a></div>
<?php endif; ?>
</div>
<?php page_end(); ?>