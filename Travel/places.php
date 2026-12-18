<?php
require __DIR__ . '/common.php';

$q = trim((string)($_GET['q'] ?? ''));
$cat = (int)($_GET['category'] ?? 0);
$like = '%' . addcslashes($q, '%_\\') . '%';

$stmt = $conn->prepare('SELECT d.*, c.name AS category FROM destinations d
    LEFT JOIN categories c ON c.id = d.category_id
    WHERE (d.name LIKE ? OR IFNULL(d.province, "") LIKE ?) AND (? = 0 OR d.category_id = ?)
    ORDER BY d.name');
$stmt->bind_param('ssii', $like, $like, $cat, $cat);
$stmt->execute();
$places = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$categories = $conn->query('SELECT * FROM categories ORDER BY name')->fetch_all(MYSQLI_ASSOC);

$markers = [];
foreach ($places as $p) {
    if ($p['latitude'] !== null && $p['longitude'] !== null) {
        $markers[] = ['id' => (int)$p['id'], 'name' => $p['name'], 'lat' => (float)$p['latitude'], 'lng' => (float)$p['longitude']];
    }
}

page_start('Địa điểm du lịch');
?>
<form method="get">
  <input name="q" value="<?= e($q) ?>" placeholder="Tên hoặc tỉnh thành">
  <select name="category">
    <option value="0">Tất cả danh mục</option>
    <?php foreach ($categories as $c): ?>
      <option value="<?= (int)$c['id'] ?>" <?= $cat === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
    <?php endforeach; ?>
  </select>
  <button>Tìm kiếm</button>
</form>
<div id="map"></div>
<?php if (!$places): ?><p>Không tìm thấy địa điểm phù hợp.</p><?php endif; ?>
<div class="grid">
  <?php foreach ($places as $p): ?>
    <div class="card">
      <?php if ($p['image']): ?><img src="<?= e($p['image']) ?>" alt="<?= e($p['name']) ?>"><?php endif; ?>
      <h3><a href="place.php?id=<?= (int)$p['id'] ?>"><?= e($p['name']) ?></a></h3>
      <p><?= e($p['province']) ?> <?= $p['category'] ? '· ' . e($p['category']) : '' ?></p>
    </div>
  <?php endforeach; ?>
</div>
<script>
const map = L.map('map').setView([16.0, 107.5], 5);
<?= tile_js() ?>

const data = <?= json_encode($markers, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
data.forEach(p => {
  const a = document.createElement('a');
  a.href = 'place.php?id=' + p.id;
  a.textContent = p.name;
  L.marker([p.lat, p.lng]).addTo(map).bindPopup(a);
});
if (data.length) map.fitBounds(data.map(p => [p.lat, p.lng]), {maxZoom: 12, padding: [30, 30]});
</script>
<?php page_end(); ?>
