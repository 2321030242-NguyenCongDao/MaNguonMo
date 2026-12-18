<?php
require __DIR__ . '/common.php';

$id = (int)($_GET['id'] ?? 0);
$stmt = $conn->prepare('SELECT d.*, c.name AS category FROM destinations d
    LEFT JOIN categories c ON c.id = d.category_id WHERE d.id = ?');
$stmt->bind_param('i', $id);
$stmt->execute();
$p = $stmt->get_result()->fetch_assoc();
if (!$p) {
    http_response_code(404);
    page_start('Không tìm thấy địa điểm');
    page_end();
    exit;
}

$uid = current_user_id();
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    if (!$uid) { header('Location: login.php'); exit; }
    $action = (string)($_POST['action'] ?? '');

    if ($action === 'favorite' || $action === 'unfavorite') {
        $sql = $action === 'favorite'
            ? 'INSERT IGNORE INTO favorites (user_id, destination_id) VALUES (?, ?)'
            : 'DELETE FROM favorites WHERE user_id = ? AND destination_id = ?';
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('ii', $uid, $id);
        $stmt->execute();
    } elseif ($action === 'review') {
        $rating = (int)($_POST['rating'] ?? 0);
        $comment = trim((string)($_POST['comment'] ?? ''));
        if ($rating < 1 || $rating > 5 || $comment === '' || mb_strlen($comment) > 1000) {
            $error = 'Hãy chọn 1–5 sao và nhập bình luận không quá 1000 ký tự.';
        } else {
            // Mỗi người một đánh giá cho mỗi địa điểm; gửi lại thì cập nhật
            $stmt = $conn->prepare('INSERT INTO reviews (user_id, destination_id, rating, comment) VALUES (?,?,?,?)
                ON DUPLICATE KEY UPDATE rating = VALUES(rating), comment = VALUES(comment)');
            $stmt->bind_param('iiis', $uid, $id, $rating, $comment);
            $stmt->execute();
        }
    } elseif ($action === 'delete_review' && ($_SESSION['role'] ?? '') === 'admin') {
        $rid = (int)($_POST['review_id'] ?? 0);
        $stmt = $conn->prepare('DELETE FROM reviews WHERE id = ? AND destination_id = ?');
        $stmt->bind_param('ii', $rid, $id);
        $stmt->execute();
    }
    if (!$error) { header('Location: place.php?id=' . $id); exit; }
}

$stmt = $conn->prepare('SELECT r.*, u.username FROM reviews r JOIN users u ON u.id = r.user_id
    WHERE r.destination_id = ? ORDER BY r.created_at DESC');
$stmt->bind_param('i', $id);
$stmt->execute();
$reviews = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$stmt = $conn->prepare('SELECT 1 FROM favorites WHERE user_id = ? AND destination_id = ?');
$stmt->bind_param('ii', $uid, $id);
$stmt->execute();
$isFavorite = (bool)$stmt->get_result()->fetch_row();

page_start($p['name']);
?>
<?php if ($p['image']): ?><img src="<?= e($p['image']) ?>" alt="<?= e($p['name']) ?>"><?php endif; ?>
<p><b>Danh mục:</b> <?= e($p['category']) ?></p>
<p><b>Địa chỉ:</b> <?= e(implode(', ', array_filter([$p['address'], $p['province'], $p['country']]))) ?></p>
<p><?= nl2br(e($p['description'])) ?></p>
<?php if ($p['latitude'] !== null && $p['longitude'] !== null): ?>
<div id="map"></div>
<script>
const pos = [<?= (float)$p['latitude'] ?>, <?= (float)$p['longitude'] ?>];
const map = L.map('map').setView(pos, 13);
<?= tile_js() ?>

L.marker(pos).addTo(map);
</script>
<?php include __DIR__ . '/directions.php'; ?>
<?php endif; ?>
<?php if ($uid): ?>
  <form method="post">
    <?= csrf_field() ?>
    <button name="action" value="<?= $isFavorite ? 'unfavorite' : 'favorite' ?>"><?= $isFavorite ? 'Bỏ yêu thích' : 'Lưu yêu thích' ?></button>
  </form>
<?php endif; ?>

<h2>Đánh giá (<?= count($reviews) ?>)</h2>
<?php if ($reviews): ?><p>Điểm trung bình: <?= number_format(array_sum(array_column($reviews, 'rating')) / count($reviews), 1) ?>/5</p><?php endif; ?>
<?php if ($error): ?><p class="error"><?= e($error) ?></p><?php endif; ?>
<?php if ($uid): ?>
  <form class="stack" method="post">
    <?= csrf_field() ?>
    <label>Số sao
      <select name="rating"><?php for ($i = 5; $i >= 1; $i--): ?><option value="<?= $i ?>"><?= $i ?> sao</option><?php endfor; ?></select>
    </label>
    <label>Bình luận <textarea name="comment" rows="3" maxlength="1000" required></textarea></label>
    <button name="action" value="review">Gửi đánh giá</button>
  </form>
<?php else: ?>
  <p><a href="login.php">Đăng nhập</a> để đánh giá và lưu yêu thích.</p>
<?php endif; ?>

<?php foreach ($reviews as $r): ?>
  <div class="card">
    <b><?= e($r['username']) ?></b> · <?= (int)$r['rating'] ?>/5
    <p><?= nl2br(e($r['comment'])) ?></p>
    <?php if (($_SESSION['role'] ?? '') === 'admin'): ?>
      <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="review_id" value="<?= (int)$r['id'] ?>">
        <button name="action" value="delete_review">Xóa bình luận</button>
      </form>
    <?php endif; ?>
  </div>
<?php endforeach; ?>
<?php page_end(); ?>
