# Sistem POS Minimart (`pos_minimartprak`)

Aplikasi Point of Sale (POS) dan manajemen stok minimart berbasis PHP native (PDO + MySQL) dengan sistem hak akses multi-role, tema warna dinamis, dan statistik laporan penjualan.

## Fitur Utama

### Autentikasi & Hak Akses
- Login menggunakan username dan password (hash `password_hash()` / `password_verify()`).
- 3 level akses: **Admin**, **Kasir**, dan **Gudang** yang diatur lewat session (`requireLogin()` & `requireRole()`).

### Admin
- Dashboard ringkasan penjualan, pembelian, stok minimum, dan barang expired.
- Manajemen user (`users.php`), kategori barang (`kategori.php`), vendor (`vendor.php`), dan customer (`customer.php`).
- Pengaturan aplikasi (`pengaturan.php`): nama/alamat/kontak toko, persentase PPN dinamis, footer struk, serta kustomisasi 8 warna tema UI (`assets/css/dynamic.php`).
- Akses penuh ke seluruh modul kasir, gudang, dan laporan.

### Kasir
- Transaksi Point of Sale (`penjualan.php`) dengan pencarian barang AJAX, pilihan customer (opsional), diskon per item maupun diskon transaksi, perhitungan PPN otomatis sesuai pengaturan, dan catatan transaksi.
- Pengurangan stok barang otomatis dalam transaksi database (`PDO::beginTransaction()`).
- Cetak struk transaksi (`struk.php`).
- Laporan penjualan (`laporan_penjualan.php`) dengan filter tanggal, kartu ringkasan, tabel detail transaksi, serta **statistik grafik interaktif** (Tren Penjualan Harian/Bulanan & Top 5 Barang Terlaris).

### Gudang
- Manajemen data barang (`barang.php`) dengan form tambah barang berbasis **pop-up modal (`+ Tambah Barang`)** dan **generate kode barang otomatis** sesuai prefix kategori (misalnya `AK-0001`, `BB-0001`).
- Sistem pembelian dari vendor (`pembelian.php`) dengan status `pending` / `completed` yang otomatis menambah stok saat pembelian diselesaikan.
- Laporan pembelian (`laporan_pembelian.php`) dengan filter tanggal dan ringkasan status.
- Manajemen stok (`stok.php`) untuk memantau stok menipis (`low_stock`) dan penyesuaian stok manual.

## Instalasi

### 1. Persyaratan Sistem
- PHP 7.4 atau lebih baru (dengan ekstensi `pdo_mysql`)
- MySQL / MariaDB (misalnya via Laragon / XAMPP)
- Web server (Apache / Nginx)

### 2. Setup Database
1. Pastikan MySQL berjalan, lalu letakkan project di folder web root (contoh Laragon: `c:\laragon\www\pos_minimartprak`).
2. Anda bisa langsung membuka `http://localhost/pos_minimartprak/install.php` untuk membuat database `pos_minimartprak` dan mengimpor skema dari `database/schema.sql` secara otomatis, **atau**
3. Buat database `pos_minimartprak` secara manual di phpMyAdmin lalu import `database/schema.sql` (sesuaikan konfigurasi di `config/database.php` jika host/username/password berbeda).

```php
// config/database.php
private $host = 'localhost';
private $db_name = 'pos_minimartprak';
private $username = 'root';
private $password = '';
```

### 3. Akses Aplikasi
- URL lokal: `http://localhost/pos_minimartprak/`
- Halaman landing (`index.php`) menyediakan akses menuju halaman login (`login.php`).

## Akun Default

| Username | Password | Role   | Hak Akses |
|----------|----------|--------|-----------|
| `admin`  | `password` | Admin  | Semua fitur & pengaturan |
| `kasir1` | `password` | Kasir  | Dashboard, POS Penjualan, Struk, Laporan Penjualan |
| `gudang1`| `password` | Gudang | Dashboard, Data Barang, Pembelian, Laporan Pembelian, Stok |

## Struktur Project

```text
pos_minimartprak/
├── assets/
│   └── css/
│       ├── style.css                          # Stylesheet utama
│       └── dynamic.php                        # CSS dinamis dari tabel pengaturan
├── config/
│   ├── config.php                             # Konfigurasi umum, session, helper & autoloader
│   └── database.php                           # Koneksi PDO MySQL
├── database/
│   ├── schema.sql                             # Skema database utama (v2.0)
│   └── pos_minimart.sql                       # Dump SQL versi sebelumnya
├── models/
│   ├── Barang.php                             # Model barang & generateKodeBarang()
│   ├── Customer.php                           # Model customer
│   ├── KategoriBarang.php                     # Model kategori & prefix kode barang
│   ├── Pembelian.php                          # Model pembelian dari vendor
│   ├── Pengaturan.php                         # Model pengaturan toko & tema
│   ├── Penjualan.php                          # Model penjualan, laporan & top produk
│   ├── User.php                               # Model autentikasi & user
│   └── Vendor.php                             # Model vendor
├── barang.php                                 # CRUD barang (pop-up tambah & edit modal)
├── customer.php                               # CRUD customer
├── dashboard.php                              # Dashboard statistik per role
├── index.php                                  # Halaman utama / landing page
├── install.php                                # Installer otomatis database
├── kategori.php                               # CRUD kategori barang
├── laporan_pembelian.php                      # Laporan pembelian
├── laporan_penjualan.php                      # Laporan penjualan + grafik tren & top produk
├── LAPORAN-QA_perbaikan_sistem_pos_minimart.md # Dokumentasi QA, test case, bug & perbaikan
├── login.php                                  # Halaman login
├── logout.php                                 # Proses logout
├── pembelian.php                              # Transaksi pembelian gudang
├── pengaturan.php                             # Pengaturan toko, PPN, dan warna tema
├── penjualan.php                              # Halaman kasir (POS)
├── sidebar.php                                # Navigasi sidebar berbasis role
├── stok.php                                   # Monitoring & penyesuaian stok
├── struk.php                                  # Cetak struk transaksi
├── unauthorized.php                           # Halaman akses ditolak
├── users.php                                  # Manajemen user
└── vendor.php                                 # CRUD vendor
```

## Dokumentasi QA & Pembaruan Terbaru
Catatan hasil pengujian, test case, temuan bug, serta detail perbaikan (pop-up modal tambah barang dengan auto-generate kode per kategori dan statistik grafik laporan penjualan) terdokumentasi di [`LAPORAN-QA_perbaikan_sistem_pos_minimart.md`](LAPORAN-QA_perbaikan_sistem_pos_minimart.md).
