<?php
define('BASE_URL', '');
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';
requireLogin();
$pageTitle = 'Kategori';

$msg=''; $error='';

if ($_SERVER['REQUEST_METHOD']==='POST') {
    $aksi = $_POST['aksi']??'';
    if ($aksi==='tambah'||$aksi==='edit') {
        $nama = trim($_POST['nama']??'');
        $urutan=(int)($_POST['urutan']??0);
        if (!$nama) { $error='Nama kategori wajib diisi.'; }
        else {
            if ($aksi==='tambah') {
                $pdo->prepare("INSERT INTO kategori (nama,urutan) VALUES (?,?)")->execute([$nama,$urutan]);
                logActivity($pdo,'TAMBAH_KATEGORI',"Tambah: $nama");
                $msg="Kategori \"$nama\" ditambahkan.";
            } else {
                $id=(int)$_POST['id'];
                $pdo->prepare("UPDATE kategori SET nama=?,urutan=? WHERE id=?")->execute([$nama,$urutan,$id]);
                logActivity($pdo,'EDIT_KATEGORI',"Edit id=$id: $nama");
                $msg="Kategori diperbarui.";
            }
        }
    } elseif ($aksi==='hapus') {
        $id=(int)$_POST['id'];
        $cek=$pdo->query("SELECT COUNT(*) FROM produk WHERE kategori_id=$id")->fetchColumn();
        if ($cek>0) { $error="Kategori tidak bisa dihapus, masih ada $cek produk."; }
        else {
            $nama=$pdo->query("SELECT nama FROM kategori WHERE id=$id")->fetchColumn();
            $pdo->prepare("DELETE FROM kategori WHERE id=?")->execute([$id]);
            logActivity($pdo,'HAPUS_KATEGORI',"Hapus: $nama");
            $msg="Kategori dihapus.";
        }
    }
}

$kategoris=$pdo->query("SELECT k.*, (SELECT COUNT(*) FROM produk p WHERE p.kategori_id=k.id) AS jml_produk FROM kategori k ORDER BY k.urutan")->fetchAll();
require_once __DIR__ . '/includes/header.php';
?>
<div class="page-header">
  <div><h1>Kategori</h1><p>Kelola kategori produk minimarket</p></div>
  <button class="btn btn-primary" onclick="document.getElementById('cat-modal').style.display='flex'">+ Tambah Kategori</button>
</div>
<?php if($msg):?><div class="alert alert-success"><?=htmlspecialchars($msg)?></div><?php endif;?>
<?php if($error):?><div class="alert alert-danger"><?=htmlspecialchars($error)?></div><?php endif;?>

<div class="card" style="padding:0;overflow:hidden;">
  <table>
    <thead><tr><th>#</th><th>Nama Kategori</th><th>Urutan</th><th>Jml Produk</th><th>Aksi</th></tr></thead>
    <tbody>
      <?php foreach($kategoris as $i=>$k):?>
      <tr>
        <td><?=$i+1?></td>
        <td style="font-weight:500"><?=htmlspecialchars($k['nama'])?></td>
        <td><?=$k['urutan']?></td>
        <td><span class="badge badge-blue"><?=$k['jml_produk']?> produk</span></td>
        <td>
          <div style="display:flex;gap:6px;">
            <button class="btn btn-sm" onclick="editKat(<?=htmlspecialchars(json_encode($k))?>)">Edit</button>
            <form method="POST" style="display:inline" onsubmit="return confirm('Hapus kategori ini?')">
              <input type="hidden" name="aksi" value="hapus">
              <input type="hidden" name="id" value="<?=$k['id']?>">
              <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
            </form>
          </div>
        </td>
      </tr>
      <?php endforeach;?>
    </tbody>
  </table>
</div>

<div id="cat-modal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,0.35);z-index:200;align-items:center;justify-content:center;">
  <div style="background:var(--panel);border-radius:12px;padding:1.75rem;width:420px;max-width:95vw;">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1.25rem;">
      <h2 id="cat-modal-title" style="font-family:'DM Serif Display',serif;font-size:20px;">Tambah Kategori</h2>
      <button onclick="closeModal()" style="background:none;border:none;font-size:20px;cursor:pointer;color:var(--muted);">&times;</button>
    </div>
    <form method="POST">
      <input type="hidden" name="aksi" id="c-aksi" value="tambah">
      <input type="hidden" name="id"   id="c-id" value="">
      <div class="form-group"><label class="form-label">Nama Kategori</label><input type="text" name="nama" id="c-nama" class="form-control" required></div>
      <div class="form-group"><label class="form-label">Urutan</label><input type="number" name="urutan" id="c-urutan" class="form-control" value="0"></div>
      <div style="display:flex;justify-content:flex-end;gap:8px;margin-top:0.5rem;">
        <button type="button" onclick="closeModal()" class="btn">Batal</button>
        <button type="submit" class="btn btn-primary">Simpan</button>
      </div>
    </form>
  </div>
</div>
<script>
function closeModal(){ document.getElementById('cat-modal').style.display='none'; document.getElementById('cat-modal-title').textContent='Tambah Kategori'; document.getElementById('c-aksi').value='tambah'; document.getElementById('c-id').value=''; document.getElementById('c-nama').value=''; document.getElementById('c-urutan').value=0; }
function editKat(k){ document.getElementById('cat-modal-title').textContent='Edit Kategori'; document.getElementById('c-aksi').value='edit'; document.getElementById('c-id').value=k.id; document.getElementById('c-nama').value=k.nama; document.getElementById('c-urutan').value=k.urutan; document.getElementById('cat-modal').style.display='flex'; }
document.getElementById('cat-modal').addEventListener('click',function(e){if(e.target===this)closeModal();});
</script>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
