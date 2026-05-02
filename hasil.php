<?php
define('BASE_URL', '');
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';
requireLogin();
$pageTitle = 'Hasil SAW';

function calcSAW(array $products, array $weights): array {
    if (empty($products)) return [];
    $maxC1 = max(array_column($products,'c1')); if(!$maxC1) $maxC1=1;
    $minC2 = min(array_column($products,'c2')); if(!$minC2) $minC2=1;
    $maxC3 = max(array_column($products,'c3')); if(!$maxC3) $maxC3=1;
    $minC4 = min(array_column($products,'c4')); if(!$minC4) $minC4=1;
    $maxC5 = max(array_column($products,'c5')); if(!$maxC5) $maxC5=1;
    foreach ($products as &$p) {
        $p['n1'] = $p['c1']/$maxC1;
        $p['n2'] = $p['c2'] ? $minC2/$p['c2'] : 0;
        $p['n3'] = $p['c3']/$maxC3;
        $p['n4'] = $p['c4'] ? $minC4/$p['c4'] : 0;
        $p['n5'] = $p['c5']/$maxC5;
        $p['score'] = $p['n1']*($weights['C1']/100) + $p['n2']*($weights['C2']/100)
                    + $p['n3']*($weights['C3']/100) + $p['n4']*($weights['C4']/100)
                    + $p['n5']*($weights['C5']/100);
    }
    usort($products, fn($a,$b)=>$b['score']<=>$a['score']);
    return $products;
}

$filterKat = $_GET['kat'] ?? '';

$sql = "SELECT p.id, p.kode, p.nama, k.nama AS kategori,
               p.c1_penjualan AS c1, p.c2_stok AS c2,
               p.c3_margin AS c3, p.c4_leadtime AS c4, p.c5_stockout AS c5
        FROM produk p JOIN kategori k ON k.id=p.kategori_id";
$params = [];
if ($filterKat) { $sql .= " WHERE k.nama=?"; $params[]=$filterKat; }
$sql .= " ORDER BY k.urutan, p.kode";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

$wrows = $pdo->query("SELECT kode, bobot FROM bobot_kriteria")->fetchAll(PDO::FETCH_KEY_PAIR);
$results = calcSAW($products, $wrows);

$allKats = $pdo->query("SELECT DISTINCT k.nama FROM kategori k JOIN produk p ON p.kategori_id=k.id ORDER BY k.urutan")->fetchAll(PDO::FETCH_COLUMN);

require_once __DIR__ . '/includes/header.php';
?>
<div class="page-header">
  <div><h1>Hasil Perhitungan SAW</h1><p>Matriks normalisasi dan peringkat akhir seluruh produk</p></div>
</div>

<!-- Filter -->
<div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:1.25rem;">
  <a href="hasil.php" class="btn btn-sm <?=!$filterKat?'btn-primary':''?>">Semua</a>
  <?php foreach($allKats as $k):?>
  <a href="hasil.php?kat=<?=urlencode($k)?>" class="btn btn-sm <?=$filterKat===$k?'btn-primary':''?>"><?=htmlspecialchars($k)?></a>
  <?php endforeach;?>
</div>

<!-- Bobot aktif -->
<div class="card" style="padding:0.75rem 1.25rem;margin-bottom:1.25rem;">
  <div style="display:flex;gap:1.5rem;align-items:center;flex-wrap:wrap;">
    <span style="font-size:12px;color:var(--muted);font-weight:500;">BOBOT AKTIF:</span>
    <?php foreach($wrows as $kode=>$bobot):
      $tipe = $pdo->query("SELECT tipe FROM bobot_kriteria WHERE kode='$kode'")->fetchColumn();
    ?>
    <span class="badge <?=$tipe==='benefit'?'badge-green':'badge-red'?>" style="font-size:12px;"><?=$kode?>: <?=$bobot?>%</span>
    <?php endforeach;?>
    <span style="font-size:12px;color:var(--muted)">Total: <?=array_sum($wrows)?>%</span>
  </div>
</div>

<!-- Matriks -->
<div class="card" style="padding:0;overflow-x:auto;">
  <div style="padding:1rem 1.25rem 0.5rem;"><div class="card-title" style="margin-bottom:0;">Matriks Normalisasi & Skor SAW</div></div>
  <table>
    <thead>
      <tr>
        <th>Rank</th><th>Nama Produk</th><th>Kategori</th>
        <th title="Normalisasi C1 — Penjualan">N-C1</th>
        <th title="Normalisasi C2 — Stok">N-C2</th>
        <th title="Normalisasi C3 — Margin">N-C3</th>
        <th title="Normalisasi C4 — Lead Time">N-C4</th>
        <th title="Normalisasi C5 — Stockout">N-C5</th>
        <th>Skor SAW</th>
        <th>Rekomendasi</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach($results as $i=>$p):
        $rank = $i+1;
        if ($p['score']>=0.75)      { $rec='Sangat Prioritas'; $rcls='badge-red'; }
        elseif ($p['score']>=0.5)   { $rec='Prioritas';        $rcls='badge-amber'; }
        else                         { $rec='Normal';           $rcls='badge-green'; }
        $rankBadge = $rank===1?'background:#FAEEDA;color:#854F0B':($rank===2?'background:#F1EFE8;color:#3B6D11':'background:#F1EFE8;color:#5F5E5A');
      ?>
      <tr>
        <td><span class="badge" style="<?=$rankBadge?>">#<?=$rank?></span></td>
        <td style="font-weight:500"><?=htmlspecialchars($p['nama'])?></td>
        <td><span class="badge badge-blue" style="font-size:10px"><?=htmlspecialchars($p['kategori'])?></span></td>
        <td><?=number_format($p['n1'],3)?></td>
        <td><?=number_format($p['n2'],3)?></td>
        <td><?=number_format($p['n3'],3)?></td>
        <td><?=number_format($p['n4'],3)?></td>
        <td><?=number_format($p['n5'],3)?></td>
        <td style="font-weight:500;color:var(--amber)"><?=number_format($p['score']*100,2)?>%</td>
        <td><span class="badge <?=$rcls?>"><?=$rec?></span></td>
      </tr>
      <?php endforeach;?>
      <?php if(empty($results)):?><tr><td colspan="10" class="empty-state">Belum ada data produk</td></tr><?php endif;?>
    </tbody>
  </table>
</div>

<!-- Ranking bars -->
<?php if($results):?>
<div class="card">
  <div class="card-title">Visualisasi Peringkat</div>
  <?php
  $barColors=['#2A4D3E','#378ADD','#854F0B','#993C1D','#534AB7','#0F6E56','#185FA5','#3B6D11','#639922','#888780','#D85A30'];
  foreach($results as $i=>$p):
    $pct=number_format($p['score']*100,1);
  ?>
  <div class="bar-row">
    <div class="bar-name"><?=$i+1?>. <?=htmlspecialchars($p['nama'])?></div>
    <div class="bar-track"><div class="bar-fill" style="width:<?=$pct?>%;background:<?=$barColors[$i%count($barColors)]?>;"></div></div>
    <div class="bar-val"><?=$pct?>%</div>
  </div>
  <?php endforeach;?>
</div>
<?php endif;?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
