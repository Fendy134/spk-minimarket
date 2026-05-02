<?php
// Generate password hash untuk password "operator"
$password = 'operator';
$hash = password_hash($password, PASSWORD_BCRYPT);

echo "Password: " . $password . "<br>";
echo "Hash: " . $hash . "<br><br>";

// Tampilkan SQL untuk di-update
echo "<strong>Jalankan SQL ini di phpMyAdmin:</strong><br>";
echo "<pre>";
echo "UPDATE admin SET password = '" . $hash . "' WHERE username = 'operator';\n";
echo "\nAtau jika belum ada akun operator, gunakan:\n";
echo "INSERT INTO admin (username, password, nama_lengkap, role) VALUES (\n";
echo "    'operator',\n";
echo "    '" . $hash . "',\n";
echo "    'Operator',\n";
echo "    'operator'\n";
echo ");\n";
echo "</pre>";

// Verifikasi
echo "<strong>Verifikasi Hash:</strong><br>";
if (password_verify($password, $hash)) {
    echo "✅ Hash valid untuk password: " . $password;
} else {
    echo "❌ Hash tidak valid";
}
?>
