<?php
define('BASE_URL', '');
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';
requireLogin();
requireAdmin();
$pageTitle = 'Kelola User';

$msg   = '';
$error = '';

// Handle POST (tambah / edit / hapus)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';

    if ($aksi === 'tambah' || $aksi === 'edit') {
        $username   = trim($_POST['username'] ?? '');
        $nama       = trim($_POST['nama_lengkap'] ?? '');
        $role       = $_POST['role'] ?? 'operator';
        $password   = $_POST['password'] ?? '';

        if (!$username || !$nama) {
            $error = 'Username dan nama lengkap wajib diisi.';
        } elseif ($role !== 'admin' && $role !== 'operator') {
            $error = 'Role tidak valid.';
        } elseif ($aksi === 'tambah' && !$password) {
            $error = 'Password wajib diisi untuk user baru.';
        } else {
            // Cek username unik (kecuali edit diri sendiri)
            $checkStmt = $pdo->prepare("SELECT id FROM admin WHERE username = ?");
            $checkStmt->execute([$username]);
            $existing = $checkStmt->fetch();

            if ($aksi === 'tambah' && $existing) {
                $error = 'Username sudah digunakan.';
            } elseif ($aksi === 'edit' && $existing && $existing['id'] != ($_POST['id'] ?? 0)) {
                $error = 'Username sudah digunakan.';
            } else {
                if ($aksi === 'tambah') {
                    $hash = password_hash($password, PASSWORD_BCRYPT);
                    $stmt = $pdo->prepare("INSERT INTO admin (username, password, nama_lengkap, role) VALUES (?,?,?,?)");
                    $stmt->execute([$username, $hash, $nama, $role]);
                    logActivity($pdo, 'TAMBAH_USER', "Tambah user: $username ($role)");
                    $msg = "User \"$username\" berhasil ditambahkan.";
                } else {
                    $id = (int)$_POST['id'];
                    if ($password) {
                        // Update dengan password baru
                        $hash = password_hash($password, PASSWORD_BCRYPT);
                        $stmt = $pdo->prepare("UPDATE admin SET username=?, password=?, nama_lengkap=?, role=? WHERE id=?");
                        $stmt->execute([$username, $hash, $nama, $role, $id]);
                        logActivity($pdo, 'EDIT_USER', "Edit user id=$id: $username ($role) - password diubah");
                    } else {
                        // Update tanpa password
                        $stmt = $pdo->prepare("UPDATE admin SET username=?, nama_lengkap=?, role=? WHERE id=?");
                        $stmt->execute([$username, $nama, $role, $id]);
                        logActivity($pdo, 'EDIT_USER', "Edit user id=$id: $username ($role)");
                    }
                    $msg = "User \"$username\" berhasil diperbarui.";
                }
            }
        }
    } elseif ($aksi === 'hapus') {
        $id = (int)$_POST['id'];
        $user = $pdo->query("SELECT username FROM admin WHERE id=$id")->fetch();

        // Jangan hapus diri sendiri
        if ($id === getCurrentAdmin()['id']) {
            $error = 'Tidak dapat menghapus akun sendiri.';
        } elseif (!$user) {
            $error = 'User tidak ditemukan.';
        } else {
            $pdo->prepare("DELETE FROM admin WHERE id=?")->execute([$id]);
            logActivity($pdo, 'HAPUS_USER', "Hapus user: {$user['username']}");
            $msg = "User \"{$user['username']}\" berhasil dihapus.";
        }
    }
}

// Ambil semua user
$stmt = $pdo->query("SELECT * FROM admin ORDER BY role DESC, username ASC");
$users = $stmt->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<div class="page-header">
  <div>
    <h1>Kelola User</h1>
    <p>Kelola akun admin dan operator sistem</p>
  </div>
  <button class="btn btn-primary" onclick="document.getElementById('form-modal').style.display='flex'">+ Tambah User</button>
</div>

<?php if ($msg):   ?><div class="alert alert-success"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>

<div class="card" style="padding:0;overflow:hidden;">
  <table>
    <thead>
      <tr>
        <th>Username</th><th>Nama Lengkap</th><th>Role</th><th>Dibuat</th><th>Aksi</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($users as $u): ?>
      <tr>
        <td><code style="font-size:11px;background:var(--bg);padding:2px 7px;border-radius:4px;border:1px solid var(--border)"><?= htmlspecialchars($u['username']) ?></code></td>
        <td style="font-weight:500"><?= htmlspecialchars($u['nama_lengkap']) ?></td>
        <td><span class="badge <?= $u['role']==='admin'?'badge-primary':'badge-blue' ?>"><?= ucfirst($u['role']) ?></span></td>
        <td style="font-size:12px;color:var(--muted)"><?= date('d/m/Y H:i', strtotime($u['created_at'])) ?></td>
        <td>
          <div style="display:flex;gap:6px;">
            <button class="btn btn-sm" onclick="editUser(<?= htmlspecialchars(json_encode($u)) ?>)">Edit</button>
            <?php if ($u['id'] !== getCurrentAdmin()['id']): ?>
            <form method="POST" style="display:inline" onsubmit="return confirm('Hapus user ini?')">
              <input type="hidden" name="aksi" value="hapus">
              <input type="hidden" name="id" value="<?= $u['id'] ?>">
              <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
            </form>
            <?php endif; ?>
          </div>
        </td>
      </tr>
      <?php endforeach; ?>
      <?php if (empty($users)): ?>
      <tr><td colspan="5" class="empty-state">Belum ada user</td></tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>

<!-- Modal -->
<div id="form-modal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,0.35);z-index:200;align-items:center;justify-content:center;">
  <div style="background:var(--panel);border-radius:12px;padding:1.75rem;width:560px;max-width:95vw;max-height:90vh;overflow-y:auto;">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1.25rem;">
      <h2 id="modal-title" style="font-family:'DM Serif Display',serif;font-size:20px;">Tambah User</h2>
      <button onclick="closeModal()" style="background:none;border:none;font-size:20px;cursor:pointer;color:var(--muted);">&times;</button>
    </div>
    <form method="POST" action="users.php">
      <input type="hidden" name="aksi" id="f-aksi" value="tambah">
      <input type="hidden" name="id"   id="f-id"   value="">

      <div class="grid-2">
        <div class="form-group" style="grid-column:1/-1">
          <label class="form-label">Username</label>
          <input type="text" name="username" id="f-username" class="form-control" placeholder="Username unik" required>
        </div>
        <div class="form-group" style="grid-column:1/-1">
          <label class="form-label">Nama Lengkap</label>
          <input type="text" name="nama_lengkap" id="f-nama" class="form-control" placeholder="Nama lengkap" required>
        </div>
        <div class="form-group">
          <label class="form-label">Role</label>
          <select name="role" id="f-role" class="form-control" required>
            <option value="operator">Operator</option>
            <option value="admin">Admin</option>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Password <span style="font-size:11px;color:var(--muted);">(kosongkan jika tidak ingin ubah)</span></label>
          <input type="password" name="password" id="f-password" class="form-control" placeholder="Password baru">
        </div>
      </div>

      <div style="display:flex;gap:10px;margin-top:1.5rem;">
        <button type="submit" class="btn btn-primary" style="flex:1">Simpan</button>
        <button type="button" onclick="closeModal()" class="btn" style="flex:1">Batal</button>
      </div>
    </form>
  </div>
</div>

<script>
function editUser(user) {
  document.getElementById('modal-title').textContent = 'Edit User';
  document.getElementById('f-aksi').value = 'edit';
  document.getElementById('f-id').value = user.id;
  document.getElementById('f-username').value = user.username;
  document.getElementById('f-nama').value = user.nama_lengkap;
  document.getElementById('f-role').value = user.role;
  document.getElementById('f-password').value = ''; // Kosongkan password
  document.getElementById('form-modal').style.display = 'flex';
}

function closeModal() {
  document.getElementById('form-modal').style.display = 'none';
  document.getElementById('modal-title').textContent = 'Tambah User';
  document.getElementById('f-aksi').value = 'tambah';
  document.getElementById('f-id').value = '';
  document.getElementById('f-username').value = '';
  document.getElementById('f-nama').value = '';
  document.getElementById('f-role').value = 'operator';
  document.getElementById('f-password').value = '';
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>