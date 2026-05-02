<?php
require_once __DIR__ . '/config/db.php';

// Hash password "operator"
$operator_pass = password_hash('operator', PASSWORD_BCRYPT);

echo "Hash untuk password 'operator': " . $operator_pass . "\n";
echo "Updating database...\n";

// Update password operator di database
$stmt = $pdo->prepare("UPDATE admin SET password = ? WHERE username = 'operator'");
$stmt->execute([$operator_pass]);

echo "✓ Password operator sudah di-update!\n";
echo "Silahkan login dengan:\n";
echo "  Username: operator\n";
echo "  Password: operator\n";
?>
