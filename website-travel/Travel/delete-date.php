<?php
require __DIR__ . '/common.php';
require_admin();

$id = (int)($_GET['id'] ?? 0);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $stmt = $conn->prepare('DELETE FROM travel_dates WHERE id = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    header('Location: admin-panel.php');
    exit;
}
page_start('Xóa ngày khởi hành');
?>
<p>Bạn chắc chắn muốn xóa ngày khởi hành này?</p>
<form method="post">
  <?= csrf_field() ?>
  <button>Xóa</button> <a href="admin-panel.php">Hủy</a>
</form>
<?php page_end(); ?>
