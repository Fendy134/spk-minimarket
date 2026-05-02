<?php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'spk_minimarket');# SPK Restok Minimarket — Panduan Instalasi XAMPP

## Persyaratan
- XAMPP versi 7.4 atau lebih baru (PHP 7.4+ & MySQL 5.7+)
- Browser modern (Chrome, Firefox, Edge)

---

## Langkah Instalasi

### 1. Salin folder proyek
Salin seluruh folder `spk_minimarket` ke dalam:
```
C:\xampp\htdocs\spk_minimarket\
```

### 2. Buka XAMPP Control Panel
- Jalankan **Apache** dan **MySQL** dengan klik tombol **Start**.

### 3. Import database
**Cara 1 — via phpMyAdmin (Direkomendasikan):**
1. Buka browser, pergi ke `http://localhost/phpmyadmin`
2. Klik tab **SQL** di sebelah kiri
3. Klik **Import** → pilih file `database.sql` → klik **Go**

**Cara 2 — via MySQL CLI:**
```bash
mysql -u root -p < C:\xampp\htdocs\spk_minimarket\database.sql
```

### 4. Konfigurasi koneksi database
Edit file `config/db.php`:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');    // username MySQL kamu
define('DB_PASS', '');        // password MySQL (kosong jika default XAMPP)
define('DB_NAME', 'spk_minimarket');
```

### 5. Update password admin
Password default adalah `password` (hash bcrypt). Untuk menggantinya:
1. Login dulu di sistem
2. Atau jalankan query ini di phpMyAdmin:
```sql
USE spk_minimarket;
UPDATE admin
SET password = '$2y$10$...'  -- ganti dengan hash dari password_hash('passwordbaru', PASSWORD_BCRYPT)
WHERE username = 'admin';
```

Untuk membuat hash baru, buat file `hash.php` sementara:
```php
<?php echo password_hash('admin123', PASSWORD_BCRYPT); ?>
```
Akses `http://localhost/spk_minimarket/hash.php`, copy hasilnya, lalu update ke database.

### 6. Akses aplikasi
Buka browser dan pergi ke:
```
http://localhost/spk_minimarket/login.php
```

**Akun default:**
| Field    | Value      |
|----------|------------|
| Username | `admin`    |
| Password | `password` |

---

## Struktur Folder
```
spk_minimarket/
├── config/
│   └── db.php              ← Konfigurasi database
├── includes/
│   ├── auth.php            ← Session & autentikasi
│   ├── header.php          ← Template header + sidebar
│   └── footer.php          ← Template footer
├── login.php               ← Halaman login
├── logout.php              ← Handler logout
├── index.php               ← Dashboard
├── produk.php              ← CRUD data produk
├── kategori.php            ← CRUD kategori
├── bobot.php               ← Pengaturan bobot kriteria
├── hasil.php               ← Hasil perhitungan SAW
├── log.php                 ← Log aktivitas admin
└── database.sql            ← Script SQL database
```

---

## Fitur Sistem
- **Login admin** dengan session PHP + password bcrypt
- **Dashboard** — metrik, top 5 prioritas restok, stok kritis
- **Data Produk** — CRUD produk dengan 5 nilai kriteria (C1–C5)
- **Kategori** — kelola kategori produk
- **Bobot Kriteria** — atur bobot C1–C5 dengan slider (total harus 100%)
- **Hasil SAW** — matriks normalisasi + skor + ranking + rekomendasi
- **Log Aktivitas** — rekam jejak semua aksi admin

## Metode SAW
- **C1 Tingkat Penjualan** — Benefit (makin tinggi makin baik)
- **C2 Stok Tersisa** — Cost (makin sedikit makin butuh restok)
- **C3 Margin Keuntungan** — Benefit
- **C4 Lead Time Supplier** — Cost
- **C5 Frekuensi Stockout** — Benefit

Formula normalisasi:
- Benefit: r_ij = x_ij / max(x_ij)
- Cost: r_ij = min(x_ij) / x_ij
- Skor akhir: V_i = Σ(w_j × r_ij)
