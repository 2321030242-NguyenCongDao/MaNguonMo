<?php
require __DIR__ . '/common.php';

$error = '';
$done = false;
$username = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $username = strtolower(trim((string)($_POST['username'] ?? '')));
    $password = (string)($_POST['password'] ?? '');

    if (!preg_match('/^[a-z0-9_]{3,50}$/', $username)) $error = 'Tên đăng nhập gồm 3–50 chữ không dấu, số hoặc dấu gạch dưới.';
    elseif (strlen($password) < 8) $error = 'Mật khẩu cần ít nhất 8 ký tự.';
    elseif ($password !== (string)($_POST['confirm'] ?? '')) $error = 'Mật khẩu nhập lại không khớp.';
    else {
        $stmt = $conn->prepare('SELECT id FROM users WHERE username = ?');
        $stmt->bind_param('s', $username);
        $stmt->execute();
        if ($stmt->get_result()->fetch_assoc()) $error = 'Tên đăng nhập đã tồn tại.';
        else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            // Vai trò luôn là user, không nhận từ biểu mẫu
            $stmt = $conn->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, 'user')");
            $stmt->bind_param('ss', $username, $hash);
            $stmt->execute();
            $done = true;
        }
    }
}
page_start('Đăng ký tài khoản');
?>
<?php if ($done): ?>
  <p>Đăng ký thành công. <a href="login.php">Đăng nhập</a> và chọn vai trò User.</p>
<?php else: ?>
  <?php if ($error): ?><p class="error"><?= e($error) ?></p><?php endif; ?>
  <form class="stack" method="post">
    <?= csrf_field() ?>
    <label>Tên đăng nhập <input name="username" required value="<?= e($username) ?>"></label>
    <label>Mật khẩu <input type="password" name="password" required minlength="8"></label>
    <label>Nhập lại mật khẩu <input type="password" name="confirm" required minlength="8"></label>
    <button>Đăng ký</button>
  </form>
<?php endif; ?>
<?php page_end(); ?>
