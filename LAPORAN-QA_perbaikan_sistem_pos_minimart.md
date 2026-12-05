# Laporan QA & Perbaikan Aplikasi Sistem POS Minimart (`pos_minimartprak`)

> **Dokumentasi Quality Assurance & Pemeliharaan Sistem**

| Informasi Pengujian | Keterangan |
| :--- | :--- |
| **Aplikasi yang Diuji** | Sistem POS Minimart (`pos_minimartprak`) |
| **Lingkungan Pengujian** | Laragon (Apache + MySQL lokal, URL `http://localhost/pos_minimartprak/`, Database `pos_minimartprak`) |
| **Tanggal Pengujian** | 5 Desember 2026 |
| **Metode Uji** | Pemeriksaan kode & sintaks PHP (`php -l`), pengujian query model ke MySQL lokal, dan pengujian endpoint HTTP dengan session login. |

---

## 1. Tujuan Pengujian

Pengujian ini dilakukan untuk memastikan fitur-fitur utama pada aplikasi POS Minimart berjalan sesuai alur dan hak akses masing-masing role (`admin`, `kasir`, `gudang`), mencatat bug atau kekurangan yang ditemukan, lalu melakukan perbaikan langsung pada fitur yang bermasalah/kurang sesuai kebutuhan (khususnya pada halaman **Data Barang** dan **Laporan Penjualan**).

---

## 2. Penyusunan Test Case & Hasil Pengujian

| ID | Modul / Halaman | Skenario Pengujian | Langkah / Input | Hasil yang Diharapkan | Hasil Aktual | Status |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| **TC-01** | Syntax Check (All PHP) | Cek validitas sintaks seluruh file PHP di project | Jalankan `php -l` ke seluruh 30 file `.php` | Semua file bebas dari syntax error | Semua 30 file `.php` lolos (`No syntax errors detected`) | **Pass** |
| **TC-02** | Koneksi Database | Cek koneksi PDO ke database `pos_minimartprak` | Jalankan koneksi `Database::getConnection()` dan `SHOW TABLES` | Koneksi berhasil dan seluruh tabel tersedia | Terhubung (`DB_OK`), terdapat 10 tabel (`barang`, `customer`, `detail_pembelian`, `detail_penjualan`, `kategori_barang`, `pembelian`, `pengaturan`, `penjualan`, `users`, `vendor`) | **Pass** |
| **TC-03** | Login (`login.php`) | Login dengan akun valid `admin` | POST `username=admin`, `password=password` ke `login.php` | Login berhasil (HTTP 200 / redirect ke dashboard) | Login berhasil, session aktif (HTTP 200 saat akses halaman terproteksi) | **Pass** |
| **TC-04** | Login (`login.php`) | Login dengan password salah | Panggil `User::login('admin', 'salah')` | Login ditolak (`false`) | Login ditolak sesuai ekspektasi | **Pass** |
| **TC-05** | Hak Akses Role | User `kasir1` mencoba membuka halaman gudang/admin (`barang.php`) | Login sebagai `kasir1`, lalu GET `barang.php` | Akses ditolak dan diarahkan ke `unauthorized.php` | Mendapat HTTP `302` dengan header `Location: unauthorized.php` | **Pass** |
| **TC-06** | Hak Akses Role (`kasir1`) | User `kasir1` membuka halaman yang diizinkan (`penjualan.php` & `laporan_penjualan.php`) | Login sebagai `kasir1`, lalu GET kedua halaman | Halaman terbuka normal (HTTP 200) | Keduanya mengembalikan HTTP `200` | **Pass** |
| **TC-07** | Data Barang (`barang.php`) - *sebelum perbaikan* | Cek tampilan form tambah barang | Buka halaman `barang.php` | Form tambah barang ringkas dalam pop-up modal agar tidak memakan ruang halaman tabel | Form tambah barang masih tampil satu halaman penuh di atas tabel | **Fail (Diperbaiki)** |
| **TC-08** | Generate Kode Barang (`barang.php`) | Generate kode barang otomatis sesuai kategori | GET `barang.php?action=generate_kode&kategori_id=4` (Alat Kesehatan) & cek seluruh kategori lewat model | Kode barang ter-generate otomatis sesuai prefix kategori dan nomor urut berikutnya | Endpoint mengembalikan `{"kode":"AK-0002"}`. Hasil cek semua kategori: Alat Kesehatan=`AK-0002`, barang Bebas=`BB-0001`, barang Herbal=`BH-0002`, barang Keras=`BK-0001`, Vitamin & Suplemen=`VS-0001` | **Pass** |
| **TC-09** | Data Barang (`barang.php`) - *setelah perbaikan* | Cek tombol `+ Tambah Barang` & elemen pop-up modal | Login `admin`, GET `barang.php` | Terdapat tombol `openAddModal()` dan elemen `#addModal` berisi form tambah barang | `openAddModal` dan `id="addModal"` terdeteksi di HTML output | **Pass** |
| **TC-10** | Laporan Penjualan (`laporan_penjualan.php`) - *sebelum perbaikan* | Cek kelengkapan statistik visual pada halaman laporan | Buka `laporan_penjualan.php` | Tersedia grafik statistik penjualan untuk membaca tren dan produk terlaris | Hanya menampilkan 4 kartu ringkasan angka dan tabel transaksi, belum ada grafik | **Fail (Diperbaiki)** |
| **TC-11** | Laporan Penjualan (`laporan_penjualan.php`) - *setelah perbaikan* | Cek render canvas grafik & query top produk | Login `admin`, GET `laporan_penjualan.php` + cek `getLaporanPenjualan()` dan `getTopBarangTerjual()` | Elemen canvas grafik tren tersedia dan query berjalan tanpa error; kondisi tabel `penjualan` kosong ditangani rapi | `id="salesTrendChart"` tampil dengan HTTP `200`. Di database saat ini data `penjualan` masih 0 baris, sehingga grafik top produk menampilkan empty state *"Belum ada data barang terjual pada periode ini."* tanpa error | **Pass (dengan catatan DB kosong)** |
| **TC-12** | Konsistensi Tema CSS (`customer.php`) | Cek apakah halaman `customer.php` memuat stylesheet dinamis | Login `admin`, GET `customer.php` lalu cek tag `dynamic.php` | Halaman memuat `assets/css/dynamic.php` seperti halaman lain | Tidak ditemukan pemanggilan `dynamic.php` pada `customer.php` | **Bug Tercatat** |

---

## 3. Catatan Bug & Temuan Selama Pengujian

Berikut daftar masalah yang ditemukan selama inspeksi kode dan pengujian aplikasi:

1. **UX Form Tambah Barang Kurang Efisien (`barang.php`)**
   - Sebelumnya form "Tambah barang Baru" diletakkan langsung di atas tabel daftar barang dalam satu halaman. Saat isi tabel bertambah, pengguna harus scroll ke bawah untuk melihat data barang.

2. **Belum Ada Visualisasi Grafik pada Laporan Penjualan (`laporan_penjualan.php`)**
   - Halaman laporan penjualan baru menampilkan total angka di summary card dan daftar transaksi di tabel, sehingga tren kenaikan/penurunan omzet per hari dan produk paling laris belum bisa dilihat secara visual.

3. **`customer.php` Belum Memuat `assets/css/dynamic.php`**
   - Berbeda dengan `dashboard.php`, `barang.php`, dan `laporan_penjualan.php`, file `customer.php` (baris 74) hanya memanggil `assets/css/style.css`. Akibatnya, kalau warna tema diubah di menu Pengaturan, halaman Customer tidak ikut berubah. Selain itu penulisan judul dan pesan notifikasi di `customer.php` masih memakai huruf kecil (`customer`).

4. **`BASE_URL` di `config/config.php` Masih Mengarah ke Folder Lama**
   - Pada `config/config.php` baris 3, `BASE_URL` masih tertulis `http://localhost/pos_minimart/`, padahal nama folder project aktif adalah `pos_minimartprak`.

5. **Sisa Referensi "Apotek" pada Dokumentasi & Data Awal**
   - File `README.md` masih berjudul "Sistem POS Apotek" dan memakai referensi obat/apotek.
   - File `database/schema.sql` masih berisi contoh data awal apotek (misalnya email `admin@apotek.com`, kategori `barang Bebas`, `barang Keras`, dan vendor `PT. Farmasi Sehat`).

6. **Ketidaksinkronan Dua File SQL di Folder `database/`**
   - Di folder `database/` ada dua file SQL: `schema.sql` dan `pos_minimart.sql`. File `pos_minimart.sql` belum memiliki kolom `diskon` di tabel `barang` maupun `detail_penjualan`, sedangkan file PHP (`barang.php`, `penjualan.php`) sudah memakai kolom `diskon`. Di database aktif `pos_minimartprak`, tabel `kategori_barang` juga tidak memiliki kolom `kode_prefix` (kolomnya: `id, nama_kategori, deskripsi, created_at`), untungnya model `KategoriBarang.php` sudah punya pengecekan `hasKodePrefixColumn()` dan fallback `derivePrefix()`.

> **Catatan:** Temuan nomor 1 dan 2 langsung diperbaiki sesuai fokus pengerjaan saat ini; temuan nomor 3 sampai 6 dicatat sebagai bahan perbaikan lanjutan.

---

## 4. Detail Perbaikan yang Dilakukan

### A. Perubahan pada Menu Data Barang (`barang.php`)

1. **Memindahkan Form Tambah Barang ke Pop-Up Modal (`#addModal`)**
   - Menghapus blok `<div class="form-container">` yang sebelumnya menempel langsung di atas tabel.
   - Menambahkan tombol **`+ Tambah Barang`** di bagian header tabel (`.table-header`) yang memanggil fungsi JavaScript `openAddModal()`.
   - Membuat elemen pop-up `#addModal` (dengan `z-index: 1050`) yang berisi form tambah barang lengkap (`#addForm`), tombol **Simpan Barang**, dan tombol **Batal**.
   - Saat `openAddModal()` dipanggil, form otomatis di-reset (`addForm.reset()`) dan input `kode_barang` dikosongkan supaya tidak ada sisa input sebelumnya. Modal juga bisa ditutup dengan klik area luar pop-up atau menekan tombol `Escape`.

2. **Memastikan Kode Barang Ter-generate Otomatis Sesuai Kategori**
   - Posisi field **Kategori** ditempatkan di awal form sebelum **Kode Barang** agar alur pengisian lebih jelas.
   - Saat user memilih kategori (`onchange="loadKodeBarang()"`), fungsi JS `loadKodeBarang()` menampilkan teks sementara `"Memuat kode..."` lalu memanggil endpoint AJAX `barang.php?action=generate_kode&kategori_id=...`.
   - Di sisi backend (`barang.php`), endpoint tersebut mengambil kategori lewat `KategoriBarang::readOne()`, menentukan prefix dari `kode_prefix` (jika ada) atau `KategoriBarang::derivePrefix($nama_kategori)` (contoh: *Alat Kesehatan* $\rightarrow$ `AK`, *Vitamin & Suplemen* $\rightarrow$ `VS`), lalu memanggil `Barang::generateKodeBarang($prefix)` untuk menghasilkan kode berurutan 4 digit seperti `AK-0002`, `BB-0001`, dan mengisinya ke input `#kode_barang` yang bersifat `readonly`.
   - Pada proses `POST` (`case 'create'`), server tetap melakukan generate ulang `kode_barang` berdasarkan `kategori_id` yang dikirim, supaya tetap aman dan unik jika ada dua input yang hampir bersamaan.
   - Mengoptimalkan pengambilan daftar kategori menjadi satu kali query (`$kategori_list`) yang dipakai ulang di `#addModal` dan `#editModal`.

### B. Penambahan Statistik Grafik pada Laporan Penjualan (`models/Penjualan.php` & `laporan_penjualan.php`)

1. **Penambahan Method Query di Model (`models/Penjualan.php`)**
   - Menambahkan method `getTopBarangTerjual($start_date, $end_date, $limit = 5)` untuk menghitung 5 barang terlaris berdasarkan jumlah terjual (`SUM(dp.jumlah)`) dan omzet (`SUM(dp.subtotal)`) pada rentang tanggal filter laporan.

2. **Pengolahan Data Tren & Produk Terlaris (`laporan_penjualan.php`)**
   - Mengagregasi data `$laporan_data` per tanggal untuk menghitung omzet dan jumlah transaksi harian.
   - Jika rentang tanggal filter $\le 62$ hari, grafik otomatis menampilkan data **Harian** (termasuk tanggal yang transaksinya 0 agar grafik tren tetap akurat). Jika rentang filter $> 62$ hari, data otomatis dikelompokkan per **Bulan** agar sumbu X tidak terlalu padat.
   - Mengambil data 5 barang terlaris dari `$penjualan->getTopBarangTerjual($start_date, $end_date, 5)`.

3. **Tampilan Grafik Interaktif Tanpa Library Eksternal (`laporan_penjualan.php`)**
   - Menambahkan dua kartu grafik dalam layout grid responsif (`.charts-grid`):
     - **Grafik Tren Penjualan (Harian / Bulanan):** mendukung tombol switch metrik (**Omzet (Rp)** / **Transaksi**) dan switch jenis grafik (**Batang** / **Garis**).
     - **Grafik Top 5 Barang Terlaris:** grafik batang horizontal dengan tombol switch metrik (**Qty** / **Omzet**), serta menampilkan pesan empty state yang rapi jika belum ada transaksi pada periode tersebut.
   - Grafik digambar langsung memakai **HTML5 Canvas** dengan penyesuaian `devicePixelRatio` supaya tajam, responsif saat ukuran layar berubah (`resize`), mengikuti variabel warna tema dari `assets/css/dynamic.php` (`--color-primary`, `--color-secondary`, dll.), serta dilengkapi tooltip interaktif saat mouse diarahkan ke batang/titik grafik (sudah memakai `escapeHtml` untuk mencegah XSS).

---

## 5. Verifikasi Ulang & Catatan Penutup

- Setelah perbaikan pada `barang.php`, `models/Penjualan.php`, dan `laporan_penjualan.php`, dilakukan pengecekan ulang menggunakan `php -l` pada seluruh file PHP dan hasilnya bersih tanpa syntax error.
- Pengujian HTTP dengan login `admin` memastikan tombol `+ Tambah Barang`, modal `#addModal`, endpoint `generate_kode` (`{"kode":"AK-0002"}`), serta halaman `laporan_penjualan.php` (`#salesTrendChart`) berjalan normal dengan status HTTP `200`.
- **Catatan pengujian:** Karena tabel `penjualan` di database `pos_minimartprak` saat pengujian masih kosong (0 transaksi), grafik pada `laporan_penjualan.php` baru terverifikasi pada kondisi data kosong (baseline 0 & pesan empty state). Untuk pengujian lanjutan, disarankan menginput beberapa transaksi dummy lewat halaman `penjualan.php` lalu mengecek kembali grafik tren dan grafik Top 5 Barang Terlaris.
