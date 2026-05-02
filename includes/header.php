<?php
// includes/header.php
$admin = getCurrentAdmin();
$currentPage = basename($_SERVER['PHP_SELF'], '.php');
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= htmlspecialchars($pageTitle ?? 'Dashboard') ?> — SPK Minimarket</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=DM+Serif+Display&family=DM+Sans:ital,wght@0,300;0,400;0,500;1,400&display=swap" rel="stylesheet">
<style>
  *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
  :root {
    --bg:         #F5F3EE;
    --panel:      #FFFFFF;
    --sidebar:    #2A4D3E;
    --sidebar-lt: #3B6D56;
    --text:       #1A1A18;
    --muted:      #7A7870;
    --border:     #E0DDD5;
    --accent:     #2A4D3E;
    --accent-lt:  #EAF3DE;
    --danger:     #993C1D;
    --danger-lt:  #FAECE7;
    --amber:      #854F0B;
    --amber-lt:   #FAEEDA;
    --blue:       #185FA5;
    --blue-lt:    #E6F1FB;
    --radius:     10px;
    --sidebar-w:  230px;
  }
  body { font-family: 'DM Sans', sans-serif; background: var(--bg); color: var(--text); min-height: 100vh; display: flex; }

  /* SIDEBAR */
  .sidebar {
    width: var(--sidebar-w); min-height: 100vh; background: var(--sidebar);
    display: flex; flex-direction: column; position: fixed; top: 0; left: 0; z-index: 100;
  }
  .sidebar-brand {
    padding: 1.5rem 1.25rem 1rem;
    border-bottom: 1px solid rgba(255,255,255,0.1);
  }
  .sidebar-brand-icon { font-size: 22px; margin-bottom: 4px; }
  .sidebar-brand-name { font-family: 'DM Serif Display', serif; font-size: 16px; color: #fff; line-height: 1.2; }
  .sidebar-brand-sub  { font-size: 10px; color: rgba(255,255,255,0.45); margin-top: 2px; }

  .sidebar-nav { padding: 1rem 0.75rem; flex: 1; }
  .nav-section-label { font-size: 10px; color: rgba(255,255,255,0.35); letter-spacing: 0.08em; text-transform: uppercase; padding: 0.5rem 0.5rem 0.25rem; }
  .nav-item {
    display: flex; align-items: center; gap: 10px;
    padding: 9px 12px; border-radius: 8px;
    font-size: 13px; color: rgba(255,255,255,0.7);
    text-decoration: none; margin-bottom: 2px;
    transition: background 0.15s, color 0.15s;
  }
  .nav-item:hover { background: rgba(255,255,255,0.1); color: #fff; }
  .nav-item.active { background: rgba(255,255,255,0.18); color: #fff; font-weight: 500; }
  .nav-icon { width: 18px; text-align: center; font-size: 15px; }

  .sidebar-footer {
    padding: 1rem;
    border-top: 1px solid rgba(255,255,255,0.1);
  }
  .admin-chip {
    display: flex; align-items: center; gap: 10px;
    padding: 8px 10px; border-radius: 8px;
    background: rgba(255,255,255,0.08);
  }
  .admin-avatar {
    width: 32px; height: 32px; border-radius: 50%;
    background: rgba(255,255,255,0.2);
    display: flex; align-items: center; justify-content: center;
    font-size: 13px; font-weight: 500; color: #fff; flex-shrink: 0;
  }
  .admin-name  { font-size: 12px; color: #fff; font-weight: 500; }
  .admin-role  { font-size: 10px; color: rgba(255,255,255,0.45); }
  .logout-btn  {
    display: flex; align-items: center; gap: 6px;
    padding: 7px 10px; border-radius: 6px; margin-top: 6px;
    font-size: 12px; color: rgba(255,255,255,0.55);
    text-decoration: none; transition: all 0.15s;
  }
  .logout-btn:hover { background: rgba(255,255,255,0.08); color: #fff; }

  /* MAIN */
  .main { margin-left: var(--sidebar-w); flex: 1; min-height: 100vh; }
  .topbar {
    background: var(--panel); border-bottom: 1px solid var(--border);
    padding: 0 2rem; height: 56px;
    display: flex; align-items: center; justify-content: space-between;
    position: sticky; top: 0; z-index: 50;
  }
  .topbar-title { font-size: 15px; font-weight: 500; }
  .topbar-right  { display: flex; align-items: center; gap: 12px; font-size: 12px; color: var(--muted); }
  .topbar-date   { font-size: 12px; color: var(--muted); }

  .content { padding: 1.75rem 2rem; }

  /* COMPONENTS */
  .card {
    background: var(--panel); border: 1px solid var(--border);
    border-radius: var(--radius); padding: 1.25rem 1.5rem; margin-bottom: 1.25rem;
  }
  .card-title { font-size: 12px; font-weight: 500; color: var(--muted); text-transform: uppercase; letter-spacing: 0.05em; margin-bottom: 1rem; }

  .grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 1.25rem; }
  .grid-3 { display: grid; grid-template-columns: repeat(3, 1fr); gap: 1rem; }
  .grid-4 { display: grid; grid-template-columns: repeat(4, 1fr); gap: 1rem; }

  .metric {
    background: var(--panel); border: 1px solid var(--border);
    border-radius: var(--radius); padding: 1.1rem 1.25rem;
  }
  .metric-label { font-size: 11px; color: var(--muted); font-weight: 500; text-transform: uppercase; letter-spacing: 0.04em; margin-bottom: 6px; }
  .metric-value { font-size: 28px; font-weight: 300; }
  .metric-sub   { font-size: 12px; color: var(--muted); margin-top: 4px; }

  table { width: 100%; border-collapse: collapse; font-size: 13px; }
  th { text-align: left; padding: 9px 12px; font-size: 11px; font-weight: 500; color: var(--muted); text-transform: uppercase; letter-spacing: 0.04em; border-bottom: 1px solid var(--border); background: var(--bg); }
  td { padding: 10px 12px; border-bottom: 1px solid var(--border); vertical-align: middle; }
  tr:last-child td { border-bottom: none; }
  tbody tr:hover td { background: var(--bg); }

  .badge { display: inline-block; padding: 3px 9px; border-radius: 20px; font-size: 11px; font-weight: 500; }
  .badge-green  { background: var(--accent-lt);  color: var(--accent); }
  .badge-red    { background: var(--danger-lt);  color: var(--danger); }
  .badge-amber  { background: var(--amber-lt);   color: var(--amber); }
  .badge-blue   { background: var(--blue-lt);    color: var(--blue); }
  .badge-gray   { background: #F1EFE8; color: #5F5E5A; }
  .badge-primary{ background: var(--accent-lt);  color: var(--accent); }

  .btn { display: inline-flex; align-items: center; gap: 6px; padding: 8px 14px; font-size: 13px; border-radius: 7px; border: 1px solid var(--border); background: var(--panel); color: var(--text); cursor: pointer; font-family: 'DM Sans', sans-serif; transition: all 0.15s; text-decoration: none; }
  .btn:hover { background: var(--bg); }
  .btn:active { transform: scale(0.98); }
  .btn-primary { background: var(--accent); color: #fff; border-color: var(--accent); }
  .btn-primary:hover { opacity: 0.88; background: var(--accent); }
  .btn-danger  { color: var(--danger); border-color: #F5C4B3; }
  .btn-danger:hover { background: var(--danger-lt); }
  .btn-sm      { padding: 5px 11px; font-size: 12px; }

  .form-group  { margin-bottom: 1rem; }
  .form-label  { display: block; font-size: 12px; font-weight: 500; color: var(--muted); margin-bottom: 5px; text-transform: uppercase; letter-spacing: 0.03em; }
  .form-control {
    width: 100%; padding: 9px 12px; font-size: 13px; font-family: 'DM Sans', sans-serif;
    border: 1px solid var(--border); border-radius: 7px;
    background: var(--bg); color: var(--text); outline: none; transition: border-color 0.2s;
  }
  .form-control:focus { border-color: var(--accent); background: #fff; }
  select.form-control { cursor: pointer; }

  .alert { padding: 10px 14px; border-radius: 7px; font-size: 13px; margin-bottom: 1rem; }
  .alert-success { background: var(--accent-lt); color: var(--accent); border: 1px solid #C0DD97; }
  .alert-danger  { background: var(--danger-lt);  color: var(--danger);  border: 1px solid #F5C4B3; }
  .alert-info    { background: var(--blue-lt);    color: var(--blue);    border: 1px solid #B5D4F4; }

  .bar-row { display: flex; align-items: center; gap: 10px; margin-bottom: 8px; }
  .bar-name  { font-size: 12px; width: 160px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; color: var(--muted); }
  .bar-track { flex: 1; height: 16px; background: var(--bg); border-radius: 4px; overflow: hidden; border: 1px solid var(--border); }
  .bar-fill  { height: 100%; background: var(--accent); border-radius: 4px; }
  .bar-val   { font-size: 12px; font-weight: 500; min-width: 40px; text-align: right; }

  .page-header { margin-bottom: 1.5rem; display: flex; justify-content: space-between; align-items: flex-start; }
  .page-header h1 { font-family: 'DM Serif Display', serif; font-size: 24px; }
  .page-header p  { font-size: 13px; color: var(--muted); margin-top: 2px; }

  .empty-state { text-align: center; padding: 2.5rem; color: var(--muted); font-size: 13px; }
  .divider { border: none; border-top: 1px solid var(--border); margin: 1.25rem 0; }

  @media (max-width: 768px) {
    .sidebar { transform: translateX(-100%); }
    .main { margin-left: 0; }
    .grid-4, .grid-3, .grid-2 { grid-template-columns: 1fr; }
  }
</style>
</head>
<body>

<aside class="sidebar">
  <div class="sidebar-brand">
    <div class="sidebar-brand-icon">🛒</div>
    <div class="sidebar-brand-name">SPK Restok<br>Minimarket</div>
    <div class="sidebar-brand-sub">Metode SAW</div>
  </div>

  <nav class="sidebar-nav">
    <div class="nav-section-label">Menu</div>
    <a href="index.php"    class="nav-item <?= $currentPage==='index'?'active':'' ?>"><span class="nav-icon">◼</span> Dashboard</a>
    <a href="produk.php"   class="nav-item <?= $currentPage==='produk'?'active':'' ?>"><span class="nav-icon">▦</span> Data Produk</a>
    <a href="kategori.php" class="nav-item <?= $currentPage==='kategori'?'active':'' ?>"><span class="nav-icon">▤</span> Kategori</a>
    <?php if (isAdmin()): ?>
    <a href="bobot.php"    class="nav-item <?= $currentPage==='bobot'?'active':'' ?>"><span class="nav-icon">◈</span> Bobot Kriteria</a>
    <a href="users.php"    class="nav-item <?= $currentPage==='users'?'active':'' ?>"><span class="nav-icon">👥</span> Kelola User</a>
    <?php endif; ?>
    <div class="nav-section-label" style="margin-top:0.75rem;">Analisis</div>
    <a href="hasil.php"    class="nav-item <?= $currentPage==='hasil'?'active':'' ?>"><span class="nav-icon">◎</span> Hasil SAW</a>
    <?php if (isAdmin()): ?>
    <a href="log.php"      class="nav-item <?= $currentPage==='log'?'active':'' ?>"><span class="nav-icon">≡</span> Log Aktivitas</a>
    <?php endif; ?>
  </nav>

  <div class="sidebar-footer">
    <div class="admin-chip">
      <div class="admin-avatar"><?= strtoupper(substr($admin['nama'],0,1)) ?></div>
      <div>
        <div class="admin-name"><?= htmlspecialchars($admin['nama']) ?></div>
        <div class="admin-role"><?= ucfirst($admin['role']) ?></div>
      </div>
    </div>
    <a href="logout.php" class="logout-btn">⇠ Keluar</a>
  </div>
</aside>

<main class="main">
  <div class="topbar">
    <span class="topbar-title"><?= htmlspecialchars($pageTitle ?? 'Dashboard') ?></span>
    <span class="topbar-date"><?= date('l, d F Y') ?></span>
  </div>
  <div class="content">
