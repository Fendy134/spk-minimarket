<?php
define('BASE_URL', '');
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';
requireLogin();
$pageTitle = 'Data Produk';

$msg   = '';
$error = '';

// Handle POST (tambah / edit / hapus)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';

    if ($aksi === 'tambah' || $aksi === 'edit') {
        // Operator bisa tambah/edit
        $nama  = trim($_POST['nama'] ?? '');
        $katId = (int)($_POST['kategori_id'] ?? 0);
        $c1    = (float)($_POST['c1'] ?? 0);
        $c2    = (float)($_POST['c2'] ?? 0);
        $c3    = (float)($_POST['c3'] ?? 0);
        $c4    = (float)($_POST['c4'] ?? 0);
        $c5    = (float)($_POST['c5'] ?? 0);

        if (!$nama || !$katId) {
            $error = 'Nama produk dan kategori wajib diisi.';
        } else {
            if ($aksi === 'tambah') {
                // auto-generate kode
                $jumlah = (int)$pdo->prepare("SELECT COUNT(*) FROM produk WHERE kategori_id=?")->execute([$katId]) ? $pdo->query("SELECT COUNT(*) FROM produk WHERE kategori_id=$katId")->fetchColumn() : 0;
                $kode   = 'A' . ($jumlah + 1);
                $stmt   = $pdo->prepare("INSERT INTO produk (kode,nama,kategori_id,c1_penjualan,c2_stok,c3_margin,c4_leadtime,c5_stockout) VALUES (?,?,?,?,?,?,?,?)");
                $stmt->execute([$kode,$nama,$katId,$c1,$c2,$c3,$c4,$c5]);
                logActivity($pdo,'TAMBAH_PRODUK',"Tambah produk: $nama");
                $msg = "Produk \"$nama\" berhasil ditambahkan.";
            } else {
                $id   = (int)$_POST['id'];
                $stmt = $pdo->prepare("UPDATE produk SET nama=?,kategori_id=?,c1_penjualan=?,c2_stok=?,c3_margin=?,c4_leadtime=?,c5_stockout=? WHERE id=?");
                $stmt->execute([$nama,$katId,$c1,$c2,$c3,$c4,$c5,$id]);
                logActivity($pdo,'EDIT_PRODUK',"Edit produk id=$id: $nama");
                $msg = "Produk \"$nama\" berhasil diperbarui.";
            }
        }
    } elseif ($aksi === 'hapus') {
        // Hanya admin bisa hapus
        if (!isAdmin()) {
            $error = 'Anda tidak memiliki izin untuk menghapus produk.';
        } else {
            $id   = (int)$_POST['id'];
            $nama = $pdo->query("SELECT nama FROM produk WHERE id=$id")->fetchColumn();
            $pdo->prepare("DELETE FROM produk WHERE id=?")->execute([$id]);
            logActivity($pdo,'HAPUS_PRODUK',"Hapus produk: $nama");
            $msg = "Produk \"$nama\" berhasil dihapus.";
        }
    }
}

$filterKat = $_GET['kat'] ?? '';
$sql = "SELECT p.*, k.nama AS nama_kategori FROM produk p JOIN kategori k ON k.id=p.kategori_id";
$params = [];
if ($filterKat) {
    $sql .= " WHERE k.nama = ?";
    $params[] = $filterKat;
}
$sql .= " ORDER BY k.urutan, p.kode";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

$kategoris = $pdo->query("SELECT * FROM kategori ORDER BY urutan")->fetchAll();
$allKats   = $pdo->query("SELECT DISTINCT k.nama FROM kategori k JOIN produk p ON p.kategori_id=k.id ORDER BY k.urutan")->fetchAll(PDO::FETCH_COLUMN);

require_once __DIR__ . '/includes/header.php';
?>

<div class="page-header">
  <div>
    <h1>Data Produk</h1>
    <p>Kelola data produk minimarket beserta nilai kriteria SAW</p>
  </div>
  <button class="btn btn-primary" onclick="document.getElementById('form-modal').style.display='flex'">+ Tambah Produk</button>
</div>

<?php if ($msg):   ?><div class="alert alert-success"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>

<!-- Filter -->
<div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:1.25rem;">
  <a href="produk.php" class="btn btn-sm <?= !$filterKat?'btn-primary':'' ?>">Semua</a>
  <?php foreach ($allKats as $k): ?>
  <a href="produk.php?kat=<?= urlencode($k) ?>" class="btn btn-sm <?= $filterKat===$k?'btn-primary':'' ?>"><?= htmlspecialchars($k) ?></a>
  <?php endforeach; ?>
</div>

<div class="card" style="padding:0;overflow:hidden;">
  <table>
    <thead>
      <tr>
        <th>Kode</th><th>Nama Produk</th><th>Kategori</th>
        <th title="Unit/hari">C1</th><th title="Stok">C2</th><th title="Margin%">C3</th>
        <th title="Lead Time">C4</th><th title="Stockout">C5</th><th>Aksi</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($products as $p): ?>
      <tr>
        <td><code style="font-size:11px;background:var(--bg);padding:2px 7px;border-radius:4px;border:1px solid var(--border)"><?= htmlspecialchars($p['kode']) ?></code></td>
        <td style="font-weight:500"><?= htmlspecialchars($p['nama']) ?></td>
        <td><span class="badge badge-blue"><?= htmlspecialchars($p['nama_kategori']) ?></span></td>
        <td><?= $p['c1_penjualan'] ?></td>
        <td style="color:<?= $p['c2_stok']<=5?'var(--danger)':'inherit' ?>;font-weight:<?= $p['c2_stok']<=5?500:400 ?>"><?= $p['c2_stok'] ?></td>
        <td><?= $p['c3_margin'] ?>%</td>
        <td><?= $p['c4_leadtime'] ?></td>
        <td><?= $p['c5_stockout'] ?></td>
        <td>
          <div style="display:flex;gap:6px;">
            <button class="btn btn-sm" onclick="editProduk(<?= htmlspecialchars(json_encode($p)) ?>)">Edit</button>
            <?php if (isAdmin()): ?>
            <form method="POST" style="display:inline" onsubmit="return confirm('Hapus produk ini?')">
              <input type="hidden" name="aksi" value="hapus">
              <input type="hidden" name="id" value="<?= $p['id'] ?>">
              <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
            </form>
            <?php endif; ?>
          </div>
        </td>
      </tr>
      <?php endforeach; ?>
      <?php if (empty($products)): ?>
      <tr><td colspan="9" class="empty-state">Belum ada produk</td></tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>

<!-- Modal -->
<div id="form-modal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,0.35);z-index:200;align-items:center;justify-content:center;">
  <div style="background:var(--panel);border-radius:12px;padding:1.75rem;width:560px;max-width:95vw;max-height:90vh;overflow-y:auto;">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1.25rem;">
      <h2 id="modal-title" style="font-family:'DM Serif Display',serif;font-size:20px;">Tambah Produk</h2>
      <button onclick="closeModal()" style="background:none;border:none;font-size:20px;cursor:pointer;color:var(--muted);">&times;</button>
    </div>
    <form method="POST" action="produk.php<?= $filterKat?'?kat='.urlencode($filterKat):'' ?>">
      <input type="hidden" name="aksi" id="f-aksi" value="tambah">
      <input type="hidden" name="id"   id="f-id"   value="">

      <div class="grid-2">
        <div class="form-group" style="grid-column:1/-1">
          <label class="form-label">Nama Produk</label>
          <input type="text" name="nama" id="f-nama" class="form-control" placeholder="Nama produk" required>
        </div>
        <div class="form-group" style="grid-column:1/-1">
          <label class="form-label">Kategori</label>
          <select name="kategori_id" id="f-kat" class="form-control" required>
            <option value="">— pilih kategori —</option>
            <?php foreach ($kategoris as $k): ?>
            <option value="<?= $k['id'] ?>"><?= htmlspecialchars($k['nama']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">C1 — Penjualan (unit/hari)</label>
          <input type="number" name="c1" id="f-c1" class="form-control" min="0" step="0.01" value="0">
        </div>
        <div class="form-group">
          <label class="form-label">C2 — Stok Tersisa (unit)</label>
          <input type="number" name="c2" id="f-c2" class="form-control" min="0" step="0.01" value="0">
        </div>
        <div class="form-group">
          <label class="form-label">C3 — Margin Keuntungan (%)</label>
          <input type="number" name="c3" id="f-c3" class="form-control" min="0" max="100" step="0.01" value="0">
        </div>
        <div class="form-group">
          <label class="form-label">C4 — Lead Time Supplier (hari)</label>
          <input type="number" name="c4" id="f-c4" class="form-control" min="0" step="0.01" value="0">
        </div>
        <div class="form-group">
          <label class="form-label">C5 — Frekuensi Stockout (kali)</label>
          <input type="number" name="c5" id="f-c5" class="form-control" min="0" step="0.01" value="0">
        </div>
      </div>

      <div style="display:flex;justify-content:flex-end;gap:8px;margin-top:0.5rem;">
        <button type="button" onclick="closeModal()" class="btn">Batal</button>
        <button type="submit" class="btn btn-primary">Simpan</button>
      </div>
    </form>
  </div>
</div>

<script>
function closeModal() {
  document.getElementById('form-modal').style.display='none';
  document.getElementById('modal-title').textContent='Tambah Produk';
  document.getElementById('f-aksi').value='tambah';
  document.getElementById('f-id').value='';
  ['f-nama','f-c1','f-c2','f-c3','f-c4','f-c5'].forEach(id=>document.getElementById(id).value='');
  document.getElementById('f-kat').value='';
}
function editProduk(p) {
  document.getElementById('modal-title').textContent='Edit Produk';
  document.getElementById('f-aksi').value='edit';
  document.getElementById('f-id').value=p.id;
  document.getElementById('f-nama').value=p.nama;
  document.getElementById('f-kat').value=p.kategori_id;
  document.getElementById('f-c1').value=p.c1_penjualan;
  document.getElementById('f-c2').value=p.c2_stok;
  document.getElementById('f-c3').value=p.c3_margin;
  document.getElementById('f-c4').value=p.c4_leadtime;
  document.getElementById('f-c5').value=p.c5_stockout;
  document.getElementById('form-modal').style.display='flex';
}
document.getElementById('form-modal').addEventListener('click', function(e){ if(e.target===this) closeModal(); });
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
