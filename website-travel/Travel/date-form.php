<?php
// Dùng chung cho add-date.php và edit-date.php
require_once __DIR__ . '/common.php';
require_admin();

$id = $editing ? (int)($_GET['id'] ?? 0) : 0;
$row = ['destination_id' => 0, 'depart_date' => '', 'return_date' => ''];
if ($editing) {
    $stmt = $conn->prepare('SELECT * FROM travel_dates WHERE id = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $found = $stmt->get_result()->fetch_assoc();
    if (!$found) exit('Không tìm thấy ngày khởi hành.');
    $row = $found;
}
$error = '';

function valid_date($s) {
    $d = DateTime::createFromFormat('Y-m-d', $s);
    return $d && $d->format('Y-m-d') === $s;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $row['destination_id'] = (int)($_POST['destination_id'] ?? 0);
    $row['depart_date'] = trim((string)($_POST['depart_date'] ?? ''));
    $row['return_date'] = trim((string)($_POST['return_date'] ?? ''));

    $stmt = $conn->prepare('SELECT 1 FROM destinations WHERE id = ?');
    $stmt->bind_param('i', $row['destination_id']);
    $stmt->execute();

    if (!$stmt->get_result()->fetch_row()) $error = 'Hãy chọn địa điểm hợp lệ.';
    elseif (!valid_date($row['depart_date']) || !valid_date($row['return_date'])) $error = 'Ngày không hợp lệ.';
    elseif ($row['return_date'] < $row['depart_date']) $error = 'Ngày về không được trước ngày đi.';

    if (!$error) {
        if ($editing) {
            $stmt = $conn->prepare('UPDATE travel_dates SET destination_id = ?, depart_date = ?, return_date = ? WHERE id = ?');
            $stmt->bind_param('issi', $row['destination_id'], $row['depart_date'], $row['return_date'], $id);
        } else {
            $stmt = $conn->prepare('INSERT INTO travel_dates (destination_id, depart_date, return_date) VALUES (?, ?, ?)');
            $stmt->bind_param('iss', $row['destination_id'], $row['depart_date'], $row['return_date']);
        }
        $stmt->execute();
        header('Location: admin-panel.php');
        exit;
    }
}

$destinations = $conn->query('SELECT id, name FROM destinations ORDER BY name')->fetch_all(MYSQLI_ASSOC);
page_start($editing ? 'Sửa ngày khởi hành' : 'Thêm ngày khởi hành');
?>
<?php if ($error): ?><p class="error"><?= e($error) ?></p><?php endif; ?>
<?php if (!$destinations): ?>
  <p>Chưa có địa điểm nào. <a href="add-destination.php">Thêm địa điểm trước</a>.</p>
<?php else: ?>
<form class="stack" method="post">
  <?= csrf_field() ?>
  <label>Địa điểm
    <select name="destination_id" required>
      <?php foreach ($destinations as $d): ?>
        <option value="<?= (int)$d['id'] ?>" <?= (int)$row['destination_id'] === (int)$d['id'] ? 'selected' : '' ?>><?= e($d['name']) ?></option>
      <?php endforeach; ?>
    </select>
  </label>
  <label>Ngày đi <input type="date" id="depart" name="depart_date" required value="<?= e($row['depart_date']) ?>"></label>
  <label>Ngày về <input type="date" id="ret" name="return_date" required value="<?= e($row['return_date']) ?>"></label>
  <button>Lưu</button> <a href="admin-panel.php">Quay lại</a>
</form>
<script>
const dep = document.getElementById('depart'), ret = document.getElementById('ret');
function sync() { ret.min = dep.value; if (ret.value && ret.value < dep.value) ret.value = dep.value; }
dep.addEventListener('change', sync); sync();
</script>
<?php endif; ?>
<?php page_end(); ?>
