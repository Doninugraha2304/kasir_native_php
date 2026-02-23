# 🍽️ Sistem Kasir Restoran

Sistem kasir (Point of Sale) untuk restoran berbasis **PHP Native** + **Bootstrap 5**, lengkap dengan manajemen menu, pesanan, pembayaran, stok, karyawan, dan laporan penjualan.

![Dashboard](https://img.shields.io/badge/PHP-8%2B-blue?logo=php) ![Bootstrap](https://img.shields.io/badge/Bootstrap-5.3-purple?logo=bootstrap) ![MySQL](https://img.shields.io/badge/MySQL-8%2B-orange?logo=mysql) ![License](https://img.shields.io/badge/License-MIT-green)

---

## ✨ Fitur

| Modul | Fitur |
|---|---|
| 🔐 **Autentikasi** | Login/logout berbasis sesi, enkripsi password bcrypt |
| 📊 **Dashboard** | Statistik harian: pesanan, pendapatan, meja terisi |
| 🛒 **POS Kasir** | Grid menu per kategori, keranjang real-time (JS), dine in/take away, catatan per item |
| 💳 **Pembayaran** | Tunai/QRIS, hitung kembalian otomatis, tombol nominal cepat |
| 🧾 **Struk** | Halaman cetak struk (print-friendly) |
| 🍜 **Menu & Kategori** | CRUD lengkap dengan filter dan pencarian |
| 🪑 **Meja** | Visual grid status meja (terisi/kosong), CRUD |
| 📦 **Stok** | Pantau & update stok, sinkronisasi status menu |
| 👥 **Karyawan** | CRUD karyawan (manager only), ubah password |
| 📈 **Laporan** | Filter tanggal, rekap harian, menu terlaris, export cetak |
| 🔐 **Role-Based Access** | Manager / Kasir / Pramusaji |

---

## 🗄️ Struktur Database

```
db_resto
├── menu           (id, nama_menu, harga, status, id_kategori, deskripsi)
├── kategori       (id, nama_kategori)
├── stok_menu      (id, id_menu, id_karyawan, jumlah_stok, tgl_update)
├── meja           (id, no_meja, status: terisi/kosong)
├── pesanan        (id, id_meja, status, nama_pemesan, total, tgl_transaksi, id_karyawan)
├── detail_pesanan (id, id_pesanan, id_menu, jumlah, sub_total, status, catatan)
├── pembayaran     (id, id_pesanan, metode_pembayaran, status_pembayaran)
└── karyawan       (id, nama_karyawan, password, jabatan, no_hp, alamat)
```

---

## 🚀 Setup & Instalasi

### Prasyarat
- PHP 8.0+
- MySQL 5.7+ / MariaDB 10.3+
- Web server: XAMPP, Laravel Herd, atau PHP built-in server

---

### Langkah 1 — Clone Repositori

```bash
git clone https://github.com/Doninugraha2304/kasir_native_php.git
cd kasir_native_php
```

---

### Langkah 2 — Import Database

**Opsi A — via Terminal:**
```bash
mysql -u root -p < database.sql
```

**Opsi B — via phpMyAdmin / TablePlus:**
1. Buat database baru bernama `db_resto`
2. Import file `database.sql`

---

### Langkah 3 — Konfigurasi

Edit file `config/database.php`:

```php
define('DB_HOST', '127.0.0.1'); // host MySQL
define('DB_USER', 'root');      // username MySQL
define('DB_PASS', '');          // password MySQL (kosongkan jika tidak ada)
define('DB_NAME', 'db_resto');  // nama database
```

Sesuaikan `BASE_URL` sesuai cara menjalankan:
```php
// PHP built-in server dari folder PARENT:
define('BASE_URL', '/kasir_native_php');

// XAMPP (simpan di htdocs/kasir_native_php):
define('BASE_URL', '/kasir_native_php');

// Herd / folder ini sebagai root:
// define('BASE_URL', '');
```

---

### Langkah 4 — Jalankan Aplikasi

**Opsi A — PHP Built-in Server (termudah):**
```bash
# Jalankan dari FOLDER PARENT (satu level di atas project)
cd ..
php -S localhost:8000
```
Buka: `http://localhost:8000/kasir_native_php/login.php`

**Opsi B — XAMPP:**
1. Salin folder project ke `C:/xampp/htdocs/` (Windows) atau `/Applications/XAMPP/htdocs/` (Mac)
2. Jalankan Apache & MySQL dari XAMPP Control Panel
3. Buka: `http://localhost/kasir_native_php/login.php`

**Opsi C — Laravel Herd:**
```bash
cd kasir_native_php
herd link
```
Ubah `BASE_URL` menjadi `''`, lalu buka: `http://kasir_native_php.test/login.php`

---

### Langkah 5 — Login

| Nama Karyawan | Jabatan | Password |
|---|---|---|
| `Admin Manager` | Manager (akses penuh) | `password` |
| `Budi Kasir` | Kasir | `password` |
| `Sari Pramusaji` | Pramusaji | `password` |

---

## 📁 Struktur Folder

```
kasir_native_php/
├── 📄 database.sql          ← Import ke MySQL
├── config/
│   ├── database.php          ← Konfigurasi DB & konstanta
│   └── auth.php              ← Helper session, role, flash message
├── includes/
│   ├── header.php            ← HTML head + Bootstrap + layout open
│   ├── sidebar.php           ← Navigasi sidebar (role-based)
│   └── footer.php            ← Closing HTML + Bootstrap JS
├── assets/
│   └── css/style.css         ← Custom styles (flat, no gradient)
├── login.php / logout.php
├── index.php                 ← Dashboard
├── menu/                     ← CRUD menu
├── kategori/                 ← CRUD kategori
├── meja/                     ← CRUD + visual grid meja
├── pesanan/
│   ├── create.php            ← Interface POS kasir
│   ├── index.php             ← Daftar pesanan
│   ├── detail.php            ← Detail + update status
│   └── update_status.php
├── pembayaran/
│   ├── process.php           ← Form pembayaran
│   └── receipt.php           ← Struk cetak
├── stok/                     ← Manajemen stok menu
├── karyawan/                 ← CRUD karyawan (manager only)
└── laporan/
    └── index.php             ← Laporan penjualan + rekap harian
```

---

## 🎨 Stack Teknologi

- **Backend**: PHP 8+ Native (PDO, Session)
- **Frontend**: Bootstrap 5.3, Bootstrap Icons 1.11, Google Fonts (Inter)
- **Database**: MySQL / MariaDB
- **Design**: Flat UI, konsisten, tanpa gradien

---

## 🔐 Role & Akses

| Fitur | Manager | Kasir | Pramusaji |
|---|:---:|:---:|:---:|
| Dashboard | ✅ | ✅ | ✅ |
| Pesanan Baru | ✅ | ✅ | ✅ |
| Daftar Pesanan | ✅ | ✅ | ✅ |
| Menu & Kategori | ✅ | ✅ | ✅ |
| Meja & Stok | ✅ | ✅ | ✅ |
| Pembayaran | ✅ | ✅ | ❌ |
| Karyawan | ✅ | ❌ | ❌ |
| Laporan Penjualan | ✅ | ✅ | ❌ |

---

## 📝 Lisensi

MIT License — bebas digunakan dan dimodifikasi.
