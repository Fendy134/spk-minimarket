<?php
define('BASE_URL', '');
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';
requireLogin();
requireAdmin();
$pageTitle = 'Bobot Kriteria';

$msg=''; $error='';

if ($_SERVER['REQUEST_METHOD']==='POST') {
    $bobots = $_POST['bobot'] ?? [];
    $total  = array_sum($bobots);
    if (abs($total - 100) > 0.01) {
        $error = "Total bobot harus 100%. Saat ini: {$total}%.";
    } else {
        foreach ($bobots as $kode => $val) {
            $pdo->prepare("UPDATE bobot_kriteria SET bobot=? WHERE kode=?")->execute([(float)$val, $kode]);
        }
        logActivity($pdo,'UPDATE_BOBOT','Update bobot kriteria SAW');
        $msg = 'Bobot kriteria berhasil disimpan.';
    }
}

$kriteria = $pdo->query("SELECT * FROM bobot_kriteria ORDER BY kode")->fetchAll();
require_once __DIR__ . '/includes/header.php';
?>
<div class="page-header">
  <div><h1>Bobot Kriteria</h1><p>Atur bobot tiap kriteria untuk perhitungan SAW. Total harus = 100%.</p></div>
</div>
<?php if($msg):?><div class="alert alert-success"><?=htmlspecialchars($msg)?></div><?php endif;?>
<?php if($error):?><div class="alert alert-danger"><?=htmlspecialchars($error)?></div><?php endif;?>

<div class="grid-2">
  <div class="card">
    <div class="card-title">Pengaturan Bobot</div>
    <div class="alert alert-info" style="margin-bottom:1.25rem;">Total semua bobot harus tepat <strong>100%</strong>.</div>
    <form method="POST" id="bobot-form">
      <?php foreach($kriteria as $k):?>
      <div style="display:flex;align-items:center;gap:12px;padding:10px 0;border-bottom:1px solid var(--border);">
        <div style="flex:1;">
          <div style="font-size:13px;font-weight:500"><?=htmlspecialchars($k['kode'])?> — <?=htmlspecialchars($k['nama'])?></div>
          <div style="margin-top:3px;"><span class="badge <?=$k['tipe']==='benefit'?'badge-green':'badge-red' ?>"><?=ucfirst($k['tipe'])?></span></div>
        </div>
        <div style="display:flex;align-items:center;gap:8px;">
          <input type="range" name="bobot[<?=$k['kode']?>]" id="slider-<?=$k['kode']?>"
            min="0" max="100" step="1" value="<?=(int)$k['bobot']?>"
            oninput="syncVal('<?=$k['kode']?>',this.value)" style="width:120px;">
          <div style="display:flex;align-items:center;gap:2px;">
            <input type="number" id="num-<?=$k['kode']?>" min="0" max="100" step="1"
              value="<?=(int)$k['bobot']?>"
              oninput="syncSlider('<?=$k['kode']?>',this.value)"
              style="width:56px;padding:5px 8px;font-size:14px;font-weight:500;border:1px solid var(--border);border-radius:6px;background:var(--bg);color:var(--text);text-align:center;">
            <span style="font-size:13px;color:var(--muted)">%</span>
          </div>
        </div>
      </div>
      <?php endforeach;?>

      <div style="display:flex;justify-content:space-between;align-items:center;margin-top:1rem;padding-top:0.75rem;border-top:1px solid var(--border);">
        <div style="font-size:13px;color:var(--muted)">Total bobot: <strong id="total-bobot" style="font-size:16px;color:var(--text)">100</strong>%</div>
        <button type="submit" class="btn btn-primary">Simpan Bobot</button>
      </div>
    </form>
  </div>

  <div class="card">
    <div class="card-title">Penjelasan Kriteria</div>
    <table>
      <thead><tr><th>Kode</th><th>Kriteria</th><th>Tipe</th><th>Keterangan</th></tr></thead>
      <tbody>
        <tr><td>C1</td><td>Tingkat Penjualan</td><td><span class="badge badge-green">Benefit</span></td><td style="font-size:12px;color:var(--muted)">Semakin tinggi penjualan, semakin prioritas</td></tr>
        <tr><td>C2</td><td>Stok Tersisa</td><td><span class="badge badge-red">Cost</span></td><td style="font-size:12px;color:var(--muted)">Stok sedikit = perlu segera restok</td></tr>
        <tr><td>C3</td><td>Margin Keuntungan</td><td><span class="badge badge-green">Benefit</span></td><td style="font-size:12px;color:var(--muted)">Margin besar = prioritas lebih tinggi</td></tr>
        <tr><td>C4</td><td>Lead Time Supplier</td><td><span class="badge badge-red">Cost</span></td><td style="font-size:12px;color:var(--muted)">Lead time lama = harus order lebih awal</td></tr>
        <tr><td>C5</td><td>Frekuensi Stockout</td><td><span class="badge badge-green">Benefit</span></td><td style="font-size:12px;color:var(--muted)">Sering kosong = sangat butuh restok</td></tr>
      </tbody>
    </table>

    <hr class="divider">
    <div class="card-title">Formula SAW</div>
    <div style="font-size:13px;line-height:1.8;color:var(--muted);">
      <p><strong style="color:var(--text)">Normalisasi Benefit:</strong><br>r<sub>ij</sub> = x<sub>ij</sub> / max(x<sub>ij</sub>)</p>
      <p style="margin-top:10px;"><strong style="color:var(--text)">Normalisasi Cost:</strong><br>r<sub>ij</sub> = min(x<sub>ij</sub>) / x<sub>ij</sub></p>
      <p style="margin-top:10px;"><strong style="color:var(--text)">Skor Akhir:</strong><br>V<sub>i</sub> = Σ (w<sub>j</sub> × r<sub>ij</sub>)</p>
    </div>
  </div>
</div>

<script>
function syncVal(kode, val) {
  document.getElementById('num-'+kode).value = val;
  updateTotal();
}
function syncSlider(kode, val) {
  document.getElementById('slider-'+kode).value = val;
  updateTotal();
}
function updateTotal() {
  const nums = document.querySelectorAll('input[type="number"][id^="num-"]');
  let total = 0;
  nums.forEach(n => total += parseFloat(n.value)||0);
  const el = document.getElementById('total-bobot');
  el.textContent = total.toFixed(0);
  el.style.color = Math.abs(total-100)<0.5 ? 'var(--accent)' : 'var(--danger)';
}
updateTotal();
</script>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
