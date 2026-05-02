<?php
define('BASE_URL', '');
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';
requireLogin();
$pageTitle = 'Dashboard';

// --- Metrics ---
$totalProduk   = $pdo->query("SELECT COUNT(*) FROM produk")->fetchColumn();
$totalKategori = $pdo->query("SELECT COUNT(*) FROM kategori WHERE id IN (SELECT DISTINCT kategori_id FROM produk)")->fetchColumn();
$stokKritis    = $pdo->query("SELECT COUNT(*) FROM produk WHERE c2_stok <= 5")->fetchColumn();

// --- SAW Calculation Helper ---
function calcSAW(array $products, array $weights): array {
    if (empty($products)) return [];
    $maxC1 = max(array_column($products, 'c1')); if (!$maxC1) $maxC1 = 1;
    $minC2 = min(array_column($products, 'c2')); if (!$minC2) $minC2 = 1;
    $maxC3 = max(array_column($products, 'c3')); if (!$maxC3) $maxC3 = 1;
    $minC4 = min(array_column($products, 'c4')); if (!$minC4) $minC4 = 1;
    $maxC5 = max(array_column($products, 'c5')); if (!$maxC5) $maxC5 = 1;
    foreach ($products as &$p) {
        $p['n1'] = $p['c1'] / $maxC1;
        $p['n2'] = $p['c2'] ? $minC2 / $p['c2'] : 0;
        $p['n3'] = $p['c3'] / $maxC3;
        $p['n4'] = $p['c4'] ? $minC4 / $p['c4'] : 0;
        $p['n5'] = $p['c5'] / $maxC5;
        $p['score'] = $p['n1']*($weights['c1']/100) + $p['n2']*($weights['c2']/100)
                    + $p['n3']*($weights['c3']/100) + $p['n4']*($weights['c4']/100)
                    + $p['n5']*($weights['c5']/100);
    }
    usort($products, fn($a,$b) => $b['score'] <=> $a['score']);
    return $products;
}

// Fetch products
$rows = $pdo->query("
    SELECT p.id, p.kode, p.nama, k.nama AS kategori,
           p.c1_penjualan AS c1, p.c2_stok AS c2, p.c3_margin AS c3,
           p.c4_leadtime AS c4, p.c5_stockout AS c5
    FROM produk p JOIN kategori k ON k.id = p.kategori_id
")->fetchAll();

// Fetch weights
$wrows = $pdo->query("SELECT kode, bobot FROM bobot_kriteria")->fetchAll(PDO::FETCH_KEY_PAIR);
$weights = ['c1'=>$wrows['C1']??30,'c2'=>$wrows['C2']??25,'c3'=>$wrows['C3']??15,'c4'=>$wrows['C4']??15,'c5'=>$wrows['C5']??15];

$results = calcSAW($rows, $weights);
$top5    = array_slice($results, 0, 5);
$topScore= $results[0]['score'] ?? 0;

// Stok kritis list
$kritis = $pdo->query("
    SELECT p.nama, p.c2_stok, p.c1_penjualan, k.nama AS kategori
    FROM produk p JOIN kategori k ON k.id = p.kategori_id
    WHERE p.c2_stok <= 5 ORDER BY p.c2_stok ASC LIMIT 6
")->fetchAll();

// Per-kategori
$katStats = $pdo->query("
    SELECT k.nama AS kategori, COUNT(p.id) AS jml,
           SUM(CASE WHEN p.c2_stok <= 5 THEN 1 ELSE 0 END) AS kritis
    FROM kategori k LEFT JOIN produk p ON p.kategori_id = k.id
    GROUP BY k.id, k.nama ORDER BY k.urutan
")->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<div class="page-header">
  <div>
    <h1>Dashboard</h1>
    <p>Ringkasan sistem pendukung keputusan restok minimarket</p>
  </div>
</div>

<!-- Metrics -->
<div class="grid-4" style="margin-bottom:1.25rem;">
  <div class="metric">
    <div class="metric-label">Total Produk</div>
    <div class="metric-value"><?= $totalProduk ?></div>
    <div class="metric-sub">terdaftar</div>
  </div>
  <div class="metric">
    <div class="metric-label">Kategori Aktif</div>
    <div class="metric-value"><?= $totalKategori ?></div>
    <div class="metric-sub">dengan produk</div>
  </div>
  <div class="metric">
    <div class="metric-label">Stok Kritis</div>
    <div class="metric-value" style="color:var(--danger)"><?= $stokKritis ?></div>
    <div class="metric-sub">stok &le; 5 unit</div>
  </div>
  <div class="metric">
    <div class="metric-label">Skor Teratas</div>
    <div class="metric-value" style="color:var(--amber)"><?= number_format($topScore*100,1) ?>%</div>
    <div class="metric-sub"><?= htmlspecialchars($results[0]['nama'] ?? '-') ?></div>
  </div>
</div>

<div class="grid-2">
  <!-- Top 5 -->
  <div class="card">
    <div class="card-title">Top 5 Prioritas Restok</div>
    <?php
    $colors = ['#2A4D3E','#378ADD','#854F0B','#993C1D','#534AB7'];
    foreach ($top5 as $i => $p):
      $pct = number_format($p['score']*100, 1);
    ?>
    <div class="bar-row">
      <div class="bar-name"><?= $i+1 ?>. <?= htmlspecialchars($p['nama']) ?></div>
      <div class="bar-track"><div class="bar-fill" style="width:<?= $pct ?>%;background:<?= $colors[$i] ?>;"></div></div>
      <div class="bar-val"><?= $pct ?>%</div>
    </div>
    <?php endforeach; ?>
    <?php if (empty($top5)): ?><div class="empty-state">Belum ada data produk</div><?php endif; ?>
  </div>

  <!-- Kritis -->
  <div class="card">
    <div class="card-title">Stok Kritis (&le; 5 unit)</div>
    <?php if ($kritis): ?>
    <table>
      <thead><tr><th>Produk</th><th>Stok</th><th>Penjualan/hr</th></tr></thead>
      <tbody>
        <?php foreach ($kritis as $k): ?>
        <tr>
          <td><?= htmlspecialchars($k['nama']) ?><br><span style="font-size:11px;color:var(--muted)"><?= htmlspecialchars($k['kategori']) ?></span></td>
          <td><span class="badge badge-red"><?= $k['c2_stok'] ?></span></td>
          <td><?= $k['c1_penjualan'] ?> unit</td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <?php else: ?>
    <div class="empty-state">Tidak ada stok kritis 🎉</div>
    <?php endif; ?>
  </div>
</div>

<!-- Ringkasan Kategori -->
<div class="card">
  <div class="card-title">Ringkasan per Kategori</div>
  <table>
    <thead><tr><th>Kategori</th><th>Jml Produk</th><th>Stok Kritis</th><th>Status</th><th>Aksi</th></tr></thead>
    <tbody>
      <?php foreach ($katStats as $ks): ?>
      <tr>
        <td style="font-weight:500"><?= htmlspecialchars($ks['kategori']) ?></td>
        <td><?= $ks['jml'] ?></td>
        <td><?= $ks['kritis'] > 0 ? "<span class='badge badge-red'>{$ks['kritis']}</span>" : '<span class="badge badge-green">0</span>' ?></td>
        <td><span class="badge <?= $ks['kritis']>0?'badge-red':'badge-green' ?>"><?= $ks['kritis']>0?'Perlu Perhatian':'Aman' ?></span></td>
        <td><a href="hasil.php?kat=<?= urlencode($ks['kategori']) ?>" class="btn btn-sm">Lihat SAW →</a></td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
