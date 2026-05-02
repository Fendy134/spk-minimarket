<?php
define('BASE_URL', '');
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';
requireLogin();

$admin = getCurrentAdmin();
?>
<!DOCTYPE html>
<html>
<head>
<title>Debug Session</title>
<style>
  body { font-family: Arial; margin: 20px; background: #f5f5f5; }
  .box { background: white; padding: 20px; border-radius: 8px; margin-bottom: 20px; border: 1px solid #ddd; }
  h2 { margin-top: 0; color: #333; }
  code { background: #f0f0f0; padding: 10px; display: block; border-radius: 4px; overflow-x: auto; }
  .good { color: green; font-weight: bold; }
  .bad { color: red; font-weight: bold; }
  table { width: 100%; border-collapse: collapse; }
  td, th { border: 1px solid #ddd; padding: 10px; text-align: left; }
  th { background: #f0f0f0; }
</style>
</head>
<body>

<div class="box">
  <h2>🔍 Debug Session & Role</h2>
  <table>
    <tr><th>Variabel</th><th>Nilai</th><th>Status</th></tr>
    <tr>
      <td>$_SESSION['admin_id']</td>
      <td><?= $_SESSION['admin_id'] ?? 'TIDAK ADA' ?></td>
      <td><?= isset($_SESSION['admin_id']) ? '<span class="good">✓</span>' : '<span class="bad">✗</span>' ?></td>
    </tr>
    <tr>
      <td>$_SESSION['username']</td>
      <td><?= $_SESSION['username'] ?? 'TIDAK ADA' ?></td>
      <td><?= isset($_SESSION['username']) ? '<span class="good">✓</span>' : '<span class="bad">✗</span>' ?></td>
    </tr>
    <tr>
      <td>$_SESSION['role']</td>
      <td><?= $_SESSION['role'] ?? 'TIDAK ADA' ?></td>
      <td><?= isset($_SESSION['role']) ? '<span class="good">✓</span>' : '<span class="bad">✗</span>' ?></td>
    </tr>
    <tr>
      <td>$_SESSION['nama']</td>
      <td><?= $_SESSION['nama'] ?? 'TIDAK ADA' ?></td>
      <td><?= isset($_SESSION['nama']) ? '<span class="good">✓</span>' : '<span class="bad">✗</span>' ?></td>
    </tr>
  </table>
</div>

<div class="box">
  <h2>📋 getCurrentAdmin() Result:</h2>
  <table>
    <tr><th>Key</th><th>Value</th></tr>
    <?php foreach ($admin as $key => $val): ?>
    <tr><td><?= $key ?></td><td><?= $val ?></td></tr>
    <?php endforeach; ?>
  </table>
</div>

<div class="box">
  <h2>🔐 Permission Functions:</h2>
  <table>
    <tr><th>Fungsi</th><th>Hasil</th></tr>
    <tr>
      <td>isAdmin()</td>
      <td><?= isAdmin() ? '<span class="good">TRUE</span>' : '<span class="bad">FALSE</span>' ?></td>
    </tr>
    <tr>
      <td>isOperator()</td>
      <td><?= isOperator() ? '<span class="good">TRUE</span>' : '<span class="bad">FALSE</span>' ?></td>
    </tr>
    <tr>
      <td>canDeleteProduk()</td>
      <td><?= canDeleteProduk() ? '<span class="good">TRUE</span>' : '<span class="bad">FALSE</span>' ?></td>
    </tr>
  </table>
</div>
INSERT INTO admin (username, password, nama_lengkap, role)
VALUES ('operator',
        '$2y$10$Ht5JWnQ2M/uHuZvJZXwXZOkxFczPc9pN7F21WYvyUvPVWXYJSLj2C',
        'Operator',
        'operator');
<div class="box">
  <h2>Raw Session Dump:</h2>
  <code><?php print_r($_SESSION); ?></code>
</div>

<a href="index.php" style="padding: 10px 15px; background: #2A4D3E; color: white; text-decoration: none; border-radius: 4px; display: inline-block;">← Kembali ke Dashboard</a>

</body>
</html>
