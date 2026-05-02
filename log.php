<?php
define('BASE_URL', '');
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';
requireLogin();
requireAdmin();
$pageTitle = 'Log Aktivitas';

if (isset($_POST['clear']) && $_POST['clear']==='1') {
    $pdo->exec("TRUNCATE TABLE log_aktivitas");
    logActivity($pdo,'CLEAR_LOG','Log aktivitas dibersihkan');
    header('Location: log.php');
    exit;
}

$logs = $pdo->query("
    SELECT l.*, a.username FROM log_aktivitas l
    LEFT JOIN admin a ON a.id=l.admin_id
    ORDER BY l.created_at DESC LIMIT 200
")->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>
<div class="page-header">
  <div><h1>Log Aktivitas</h1><p>Rekam jejak aktivitas administrator (200 terbaru)</p></div>
  <form method="POST" onsubmit="return confirm('Hapus semua log?')">
    <input type="hidden" name="clear" value="1">
    <button type="submit" class="btn btn-danger">Bersihkan Log</button>
  </form>
</div>

<div class="card" style="padding:0;overflow:hidden;">
  <table>
    <thead><tr><th>Waktu</th><th>Admin</th><th>Aksi</th><th>Keterangan</th><th>IP</th></tr></thead>
    <tbody>
      <?php foreach($logs as $l):?>
      <tr>
        <td style="font-size:12px;color:var(--muted);white-space:nowrap"><?=date('d/m/Y H:i:s',strtotime($l['created_at']))?></td>
        <td><?=htmlspecialchars($l['username']??'-')?></td>
        <td><code style="font-size:11px;background:var(--bg);padding:2px 7px;border-radius:4px;border:1px solid var(--border)"><?=htmlspecialchars($l['aksi'])?></code></td>
        <td style="font-size:12px;color:var(--muted)"><?=htmlspecialchars($l['keterangan'])?></td>
        <td style="font-size:12px;color:var(--muted)"><?=htmlspecialchars($l['ip_address'])?></td>
      </tr>
      <?php endforeach;?>
      <?php if(empty($logs)):?><tr><td colspan="5" class="empty-state">Belum ada log aktivitas</td></tr><?php endif;?>
    </tbody>
  </table>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
