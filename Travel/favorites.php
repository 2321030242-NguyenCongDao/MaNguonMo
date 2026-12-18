<?php
require __DIR__ . '/common.php';
$uid = current_user_id();
if (!$uid) { header('Location: login.php'); exit; }

$stmt = $conn->prepare('SELECT d.id, d.name, d.province FROM favorites f
    JOIN destinations d ON d.id = f.destination_id WHERE f.user_id = ? ORDER BY d.name');
$stmt->bind_param('i', $uid);
$stmt->execute();
$places = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

page_start('Địa điểm yêu thích');
?>
<?php if (!$places): ?><p>Bạn chưa lưu địa điểm nào. <a href="places.php">Xem địa điểm</a></p><?php endif; ?>
<div class="grid">
  <?php foreach ($places as $p): ?>
    <div class="card">
      <h3><a href="place.php?id=<?= (int)$p['id'] ?>"><?= e($p['name']) ?></a></h3>
      <p><?= e($p['province']) ?></p>
    </div>
  <?php endforeach; ?>
</div>
<?php page_end(); ?>
