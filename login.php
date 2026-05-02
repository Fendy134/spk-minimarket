<?php
// ============================================================
//  login.php
// ============================================================
define('BASE_URL', '');
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

if (isLoggedIn()) {
    header('Location: index.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username && $password) {
        $stmt = $pdo->prepare("SELECT * FROM admin WHERE username = ? LIMIT 1");
        $stmt->execute([$username]);
        $admin = $stmt->fetch();

        if ($admin && password_verify($password, $admin['password'])) {
            session_regenerate_id(true);
            $_SESSION['admin_id'] = $admin['id'];
            $_SESSION['username'] = $admin['username'];
            $_SESSION['nama']     = $admin['nama_lengkap'];
            $_SESSION['role']     = $admin['role'];
            logActivity($pdo, 'LOGIN', 'Login berhasil');
            header('Location: index.php');
            exit;
        } else {
            $error = 'Username atau password salah.';
        }
    } else {
        $error = 'Username dan password wajib diisi.';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login — SPK Restok Minimarket</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=DM+Serif+Display&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
<style>
  *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

  :root {
    --bg:        #F5F3EE;
    --panel:     #FFFFFF;
    --text:      #1A1A18;
    --muted:     #7A7870;
    --border:    #E0DDD5;
    --accent:    #2A4D3E;
    --accent-lt: #EAF3DE;
    --danger:    #993C1D;
    --danger-lt: #FAECE7;
    --radius:    12px;
  }

  body {
    font-family: 'DM Sans', sans-serif;
    background: var(--bg);
    min-height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 1rem;
  }

  .login-wrapper {
    display: grid;
    grid-template-columns: 1fr 1fr;
    max-width: 860px;
    width: 100%;
    background: var(--panel);
    border-radius: 20px;
    overflow: hidden;
    box-shadow: 0 8px 48px rgba(0,0,0,0.10);
  }

  .login-brand {
    background: var(--accent);
    padding: 3rem 2.5rem;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    color: #fff;
  }

  .brand-icon {
    width: 52px; height: 52px;
    background: rgba(255,255,255,0.15);
    border-radius: 14px;
    display: flex; align-items: center; justify-content: center;
    font-size: 24px;
    margin-bottom: 2rem;
  }

  .brand-title {
    font-family: 'DM Serif Display', serif;
    font-size: 28px;
    line-height: 1.25;
    margin-bottom: 0.75rem;
  }

  .brand-sub {
    font-size: 13px;
    opacity: 0.7;
    line-height: 1.6;
  }

  .brand-footer {
    font-size: 11px;
    opacity: 0.45;
    border-top: 1px solid rgba(255,255,255,0.15);
    padding-top: 1rem;
  }

  .login-form-area {
    padding: 3rem 2.5rem;
    display: flex;
    flex-direction: column;
    justify-content: center;
  }

  .form-heading {
    font-family: 'DM Serif Display', serif;
    font-size: 22px;
    margin-bottom: 0.35rem;
  }
  .form-sub { font-size: 13px; color: var(--muted); margin-bottom: 2rem; }

  .alert {
    background: var(--danger-lt);
    color: var(--danger);
    border: 1px solid #F5C4B3;
    border-radius: 8px;
    padding: 10px 14px;
    font-size: 13px;
    margin-bottom: 1.25rem;
  }

  .form-group { margin-bottom: 1.1rem; }
  label { display: block; font-size: 12px; font-weight: 500; color: var(--muted); margin-bottom: 5px; letter-spacing: 0.04em; text-transform: uppercase; }

  input[type="text"], input[type="password"] {
    width: 100%;
    padding: 11px 14px;
    font-size: 14px;
    font-family: 'DM Sans', sans-serif;
    border: 1.5px solid var(--border);
    border-radius: 8px;
    background: var(--bg);
    color: var(--text);
    transition: border-color 0.2s;
    outline: none;
  }
  input:focus { border-color: var(--accent); background: #fff; }

  .btn-login {
    width: 100%;
    padding: 12px;
    font-size: 14px;
    font-weight: 500;
    font-family: 'DM Sans', sans-serif;
    background: var(--accent);
    color: #fff;
    border: none;
    border-radius: 8px;
    cursor: pointer;
    margin-top: 0.5rem;
    transition: opacity 0.2s, transform 0.1s;
    letter-spacing: 0.02em;
  }
  .btn-login:hover { opacity: 0.88; }
  .btn-login:active { transform: scale(0.99); }

  .hint { font-size: 11.5px; color: var(--muted); margin-top: 1.25rem; text-align: center; }
  .hint code { background: var(--bg); padding: 2px 6px; border-radius: 4px; font-size: 11px; border: 1px solid var(--border); }

  @media (max-width: 600px) {
    .login-wrapper { grid-template-columns: 1fr; }
    .login-brand { padding: 2rem; }
    .login-form-area { padding: 2rem; }
  }

  @keyframes fadeUp { from { opacity:0; transform:translateY(12px);} to { opacity:1; transform:translateY(0);} }
  .login-form-area { animation: fadeUp 0.4s ease both; }
</style>
</head>
<body>
<div class="login-wrapper">
  <div class="login-brand">
    <div>
      <div class="brand-icon">🛒</div>
      <div class="brand-title">SPK Restok<br>Minimarket</div>
      <div class="brand-sub">Sistem Pendukung Keputusan berbasis metode Simple Additive Weighting (SAW) untuk penentuan produk prioritas restok.</div>
    </div>
    <div class="brand-footer">Tugas 1 K3 &middot; Metode SAW &middot; <?= date('Y') ?></div>
  </div>

  <div class="login-form-area">
    <div class="form-heading">Selamat Datang</div>
    <div class="form-sub">Masuk ke panel administrator</div>

    <!-- Tab Navigation -->
    <div style="display: flex; gap: 10px; margin-bottom: 1.5rem; border-bottom: 2px solid var(--border);">
      <button type="button" id="tab-admin" class="tab-btn active" onclick="switchTab('admin')" style="flex: 1; padding: 12px; border: none; background: none; font-size: 14px; font-weight: 500; color: var(--muted); cursor: pointer; border-bottom: 3px solid transparent; transition: all 0.2s;">
        Admin
      </button>
      <button type="button" id="tab-operator" class="tab-btn" onclick="switchTab('operator')" style="flex: 1; padding: 12px; border: none; background: none; font-size: 14px; font-weight: 500; color: var(--muted); cursor: pointer; border-bottom: 3px solid transparent; transition: all 0.2s;">
        Operator
      </button>
    </div>

    <?php if ($error): ?>
      <div class="alert"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <!-- Admin Form -->
    <form method="POST" action="login.php" autocomplete="off" id="form-admin" class="login-form active">
      <input type="hidden" name="role_type" value="admin">
      <div class="form-group">
        <label for="username-admin">Username</label>
        <input type="text" id="username-admin" name="username" value="admin" placeholder="Masukkan username" autofocus required>
      </div>
      <div class="form-group">
        <label for="password-admin">Password</label>
        <input type="password" id="password-admin" name="password" placeholder="Masukkan password" required>
      </div>
      <button type="submit" class="btn-login">Masuk &rarr;</button>
    </form>

    <!-- Operator Form -->
    <form method="POST" action="login.php" autocomplete="off" id="form-operator" class="login-form" style="display: none;">
      <input type="hidden" name="role_type" value="operator">
      <div class="form-group">
        <label for="username-operator">Username</label>
        <input type="text" id="username-operator" name="username" value="operator" placeholder="Masukkan username" required>
      </div>
      <div class="form-group">
        <label for="password-operator">Password</label>
        <input type="password" id="password-operator" name="password" placeholder="Masukkan password" required>
      </div>
      <button type="submit" class="btn-login">Masuk &rarr;</button>
    </form>

    <div class="hint">
      Admin: <code>admin</code> / <code>password</code><br>
      Operator: <code>operator</code> / <code>operator</code><br>
      Ganti password setelah login pertama.
    </div>

    <script>
      function switchTab(tab) {
        // Hide all forms
        document.getElementById('form-admin').style.display = 'none';
        document.getElementById('form-operator').style.display = 'none';
        
        // Remove active class from all buttons
        document.getElementById('tab-admin').classList.remove('active');
        document.getElementById('tab-operator').classList.remove('active');
        
        // Show selected form and activate button
        if (tab === 'admin') {
          document.getElementById('form-admin').style.display = 'block';
          document.getElementById('tab-admin').classList.add('active');
          document.getElementById('username-admin').focus();
        } else if (tab === 'operator') {
          document.getElementById('form-operator').style.display = 'block';
          document.getElementById('tab-operator').classList.add('active');
          document.getElementById('username-operator').focus();
        }
      }
    </script>

    <style>
      .tab-btn { position: relative; }
      .tab-btn.active { color: var(--accent); }
      .tab-btn.active::after { 
        content: ''; 
        position: absolute; 
        bottom: -2px; 
        left: 0; 
        right: 0; 
        height: 3px; 
        background: var(--accent); 
      }
    </style>
  </div>
</div>
</body>
</html>
