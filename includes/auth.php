<?php
// ============================================================
//  includes/auth.php — Session & Auth Helper
// ============================================================

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function isLoggedIn(): bool {
    return isset($_SESSION['admin_id']) && !empty($_SESSION['admin_id']);
}

function requireLogin(): void {
    if (!isLoggedIn()) {
        header('Location: ' . BASE_URL . '/login.php');
        exit;
    }
}

function getCurrentAdmin(): array {
    return [
        'id'          => $_SESSION['admin_id']    ?? 0,
        'username'    => $_SESSION['username']    ?? '',
        'nama'        => $_SESSION['nama']        ?? 'Admin',
        'role'        => $_SESSION['role']        ?? 'admin',
    ];
}

function logActivity(PDO $pdo, string $aksi, string $keterangan = ''): void {
    $admin = getCurrentAdmin();
    $ip    = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    $stmt  = $pdo->prepare("INSERT INTO log_aktivitas (admin_id, aksi, keterangan, ip_address) VALUES (?,?,?,?)");
    $stmt->execute([$admin['id'] ?: null, $aksi, $keterangan, $ip]);
}

function jsonResponse(array $data, int $code = 200): void {
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

// ============================================================
// Role & Permission Functions
// ============================================================

function isAdmin(): bool {
    return getCurrentAdmin()['role'] === 'admin';
}

function isOperator(): bool {
    return getCurrentAdmin()['role'] === 'operator';
}

function requireAdmin(): void {
    if (!isAdmin()) {
        http_response_code(403);
        header('Content-Type: application/json');
        echo json_encode(['error' => 'Akses ditolak. Hanya admin yang dapat mengakses fitur ini.']);
        exit;
    }
}

function canViewLogs(): bool {
    return isAdmin();
}

function canEditBobot(): bool {
    return isAdmin();
}

function canDeleteProduk(): bool {
    return isAdmin();
}

function canManageUsers(): bool {
    return isAdmin();
}

function canEditProduk(): bool {
    return isAdmin() || isOperator();
}
