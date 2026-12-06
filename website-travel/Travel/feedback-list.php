<?php
require __DIR__ . '/common.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $id = (int)($_POST['id'] ?? 0);
    $stmt = $conn->prepare('DELETE FROM feedback WHERE id = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    header('Location: feedback-list.php');
    exit;
}

$rows = $conn->query('SELECT * FROM feedback ORDER BY created_at DESC')->fetch_all(MYSQLI_ASSOC);
page_start('Phản hồi của khách');
?>
<p><a href="admin-panel.php">← Quay lại trang quản trị</a></p>
<?php if (!$rows): ?><p>Chưa có phản hồi nào.</p><?php endif; ?>
<?php foreach ($rows as $r): ?>
  <div class="card" style="margin-bottom:12px">
    <b><?= e($r['name']) ?></b> · <?= e($r['email']) ?> · <small><?= e($r['created_at']) ?></small>
    <p><?= nl2br(e($r['message'])) ?></p>
    <form method="post">
      <?= csrf_field() ?>
      <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
      <button>Xóa</button>
    </form>
  </div>
<?php endforeach; ?>
<?php page_end(); ?>
