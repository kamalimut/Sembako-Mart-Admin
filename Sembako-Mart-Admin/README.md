# Sembako Mart — Admin Panel

Panel administrasi Sistem Informasi Persediaan Barang Sembako Mart.

## Cakupan repository
Repository ini berisi antarmuka dan source code panel admin: dashboard, produk, kategori, persediaan, kasir, retur/tukar, pemasok, pesanan, laporan, notifikasi, log, dan pengguna.

Halaman pembeli dan file dump database **tidak disertakan**.

## Teknologi
- PHP
- MySQL melalui PDO
- HTML, CSS, dan JavaScript

## Menjalankan secara lokal
1. Salin folder proyek ke `htdocs` (XAMPP) atau `www` (Laragon).
2. Siapkan database MySQL sendiri dengan skema yang sesuai dengan query pada aplikasi.
3. Atur koneksi pada `config/database.php` (`DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS`).
4. Buka halaman `http://localhost/NAMA_FOLDER/auth/login_admin.php`.

> Catatan: File SQL/database tidak disertakan sesuai permintaan. Karena itu, aplikasi tidak dapat menjalankan data dinamis atau login sampai database yang sesuai disiapkan dan dikonfigurasi.

## Keamanan
- Jangan commit kredensial database, data pelanggan, bukti pembayaran, atau file rahasia.
- Ganti password akun admin bawaan jika menggunakan database yang sudah memiliki akun tersebut.
- Untuk deployment publik, gunakan HTTPS dan konfigurasi server yang aman.
