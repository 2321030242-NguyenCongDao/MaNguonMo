<?php
require __DIR__ . '/common.php';
require_admin();

$error = '';
$title = $desc = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $title = trim((string)($_POST['title'] ?? ''));
    $desc = trim((string)($_POST['description'] ?? ''));
    if ($title === '' || $desc === '' || mb_strlen($title) > 255) {
        $error = 'Hãy nhập tên (tối đa 255 ký tự) và mô tả dịch vụ.';
    } else {
        $stmt = $conn->prepare('INSERT INTO services (title, description) VALUES (?, ?)');
        $stmt->bind_param('ss', $title, $desc);
        $stmt->execute();
        header('Location: admin-panel.php');
        exit;
    }
}
?>
<!DOCTYPE html>
<html>
<head>
  <title>Add Service</title>
  <style>
    body {
      font-family: 'Segoe UI', sans-serif;
      background: linear-gradient(to right, #d7efff, #ffffff);
      margin: 0;
      padding: 40px;
      display: flex;
      justify-content: center;
      align-items: center;
      height: 100vh;
    }
    .form-box {
      background: white;
      padding: 30px 40px;
      border-radius: 12px;
      box-shadow: 0 0 12px rgba(0,0,0,0.1);
      width: 400px;
    }
    h2 {
      margin-bottom: 20px;
      text-align: center;
      color: #007acc;
    }
    input, textarea {
      width: 100%;
      padding: 12px;
      margin: 8px 0 16px;
      border: 1px solid #ccc;
      border-radius: 8px;
      box-sizing: border-box;
    }
    textarea {
      height: 100px;
      resize: vertical;
    }
    button {
      background-color: #007acc;
      color: white;
      border: none;
      padding: 12px;
      width: 100%;
      border-radius: 8px;
      font-weight: bold;
      cursor: pointer;
    }
    button:hover {
      background-color: #005a99;
    }
    .back-link {
      display: inline-block;
      margin-top: 16px;
      text-decoration: none;
      color: #007acc;
    }
    .back-link:hover {
      text-decoration: underline;
    }
  </style>
</head>
<body>
  <div class="form-box">
    <h2>Add New Service</h2>
    <form method="post">
      <?= csrf_field() ?>
      <?php if ($error): ?><p style="color:#c62828"><?= e($error) ?></p><?php endif; ?>
      <input type="text" name="title" placeholder="Service Title" required>
      <textarea name="description" placeholder="Description..." required></textarea>
      <button type="submit">Add Service</button>
    </form>
    <a class="back-link" href="admin-panel.php">← Back to Admin Panel</a>
  </div>
</body>
</html>
