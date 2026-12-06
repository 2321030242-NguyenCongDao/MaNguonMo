<?php
// Dùng chung cho add-destination.php và edit-destination.php
require_once __DIR__ . '/common.php';
require_admin();

$id = $editing ? (int)($_GET['id'] ?? 0) : 0;
$row = ['name'=>'', 'country'=>'Việt Nam', 'image'=>'', 'category_id'=>null, 'province'=>'',
        'address'=>'', 'description'=>'', 'latitude'=>'', 'longitude'=>''];
if ($editing) {
    $stmt = $conn->prepare('SELECT * FROM destinations WHERE id = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $found = $stmt->get_result()->fetch_assoc();
    if (!$found) exit('Không tìm thấy địa điểm.');
    $row = $found;
}
$error = '';
function to_decimal($s) {
    $s = trim($s);
    if (preg_match('/^(\d+(?:\.\d+)?)\s*°\s*(?:(\d+(?:\.\d+)?)\s*[\'′]\s*)?(?:(\d+(?:\.\d+)?)\s*["″]\s*)?([NSEW])?$/iu', $s, $m)) {
        $v = (float)$m[1] + (float)($m[2] ?? 0) / 60 + (float)($m[3] ?? 0) / 3600;
        if (isset($m[4]) && in_array(strtoupper($m[4]), ['S', 'W'])) $v = -$v;
        return $v;
    }
    return filter_var($s, FILTER_VALIDATE_FLOAT);
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    foreach (['name','country','province','address','description','latitude','longitude'] as $k) {
        $row[$k] = trim((string)($_POST[$k] ?? ''));
    }
    $row['category_id'] = (int)($_POST['category_id'] ?? 0) ?: null;
    $lat = to_decimal($row['latitude']);
    $lng = to_decimal($row['longitude']);

    if ($row['name'] === '') $error = 'Chưa nhập tên địa điểm.';
    elseif ($lat === false || $lng === false || abs($lat) > 90 || abs($lng) > 180) $error = 'Tọa độ không hợp lệ.';

    $file = $_FILES['photo'] ?? null;
    if (!$error && $file && $file['error'] !== UPLOAD_ERR_NO_FILE) {
        $types = ['image/jpeg'=>'jpg', 'image/png'=>'png', 'image/webp'=>'webp'];
        $info = $file['error'] === UPLOAD_ERR_OK ? @getimagesize($file['tmp_name']) : false;
        if (!$info || !isset($types[$info['mime']]) || $file['size'] > 2 * 1024 * 1024) {
            $error = 'Ảnh phải là JPG, PNG hoặc WEBP, tối đa 2 MB.';
        } else {
            if (!is_dir(__DIR__ . '/uploads')) mkdir(__DIR__ . '/uploads', 0755);
            $path = 'uploads/' . bin2hex(random_bytes(8)) . '.' . $types[$info['mime']];
            if (move_uploaded_file($file['tmp_name'], __DIR__ . '/' . $path)) $row['image'] = $path;
            else $error = 'Không lưu được ảnh.';
        }
    }

    if (!$error) {
        $values = [$row['name'], $row['country'], $row['image'], $row['category_id'], $row['province'],
                   $row['address'], $row['description'], $lat, $lng];
        if ($editing) {
            $sql = 'UPDATE destinations SET name=?, country=?, image=?, category_id=?, province=?,
                    address=?, description=?, latitude=?, longitude=? WHERE id=?';
            $values[] = $id;
            $types = 'sssisssddi';
        } else {
            $sql = 'INSERT INTO destinations (name, country, image, category_id, province, address,
                    description, latitude, longitude) VALUES (?,?,?,?,?,?,?,?,?)';
            $types = 'sssisssdd';
        }
        $stmt = $conn->prepare($sql);
        $stmt->bind_param($types, ...$values);
        $stmt->execute();
        header('Location: admin-panel.php');
        exit;
    }
}

$categories = $conn->query('SELECT * FROM categories ORDER BY name')->fetch_all(MYSQLI_ASSOC);
page_start($editing ? 'Sửa địa điểm' : 'Thêm địa điểm');
?>
<?php if ($error): ?><p class="error"><?= e($error) ?></p><?php endif; ?>
<form class="stack" method="post" enctype="multipart/form-data">
  <?= csrf_field() ?>
  <label>Tên địa điểm <input name="name" maxlength="255" required value="<?= e($row['name']) ?>"></label>
  <label>Danh mục
    <select name="category_id">
      <option value="0">Chưa phân loại</option>
      <?php foreach ($categories as $c): ?>
        <option value="<?= (int)$c['id'] ?>" <?= (int)$row['category_id'] === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
      <?php endforeach; ?>
    </select>
  </label>
  <label>Quốc gia <input name="country" maxlength="255" value="<?= e($row['country']) ?>"></label>
  <label>Tỉnh thành <input name="province" maxlength="100" value="<?= e($row['province']) ?>"></label>
  <label>Địa chỉ <input name="address" maxlength="255" value="<?= e($row['address']) ?>"></label>
  <label>Mô tả <textarea name="description" rows="5"><?= e($row['description']) ?></textarea></label>
  <label>Ảnh (để trống nếu không đổi) <input type="file" name="photo" accept="image/jpeg,image/png,image/webp"></label>
  <p>Bấm lên bản đồ để chọn vị trí.</p>
  <div id="map"></div>
  <label>Vĩ độ <input id="lat" name="latitude" required value="<?= e($row['latitude']) ?>"></label>
  <label>Kinh độ <input id="lng" name="longitude" required value="<?= e($row['longitude']) ?>"></label>
  <button>Lưu</button> <a href="admin-panel.php">Quay lại</a>
</form>
<script>
const lat = document.getElementById('lat'), lng = document.getElementById('lng');
const has = lat.value !== '' && lng.value !== '' && !isNaN(lat.value) && !isNaN(lng.value);
const map = L.map('map').setView(has ? [+lat.value, +lng.value] : [16.0, 107.5], has ? 12 : 5);
<?= tile_js() ?>

let marker = has ? L.marker([+lat.value, +lng.value]).addTo(map) : null;
map.on('click', ev => {
  const p = ev.latlng.wrap();
  lat.value = p.lat.toFixed(7);
  lng.value = p.lng.toFixed(7);
  if (marker) marker.setLatLng(p); else marker = L.marker(p).addTo(map);
});
</script>
<?php page_end(); ?>
