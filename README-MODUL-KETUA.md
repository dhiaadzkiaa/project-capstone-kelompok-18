# CIRCLEST — Modul Ketua

## Menjalankan di Windows / XAMPP
PHP 8.2+ dengan pdo_mysql, mbstring, openssl, fileinfo, curl, xml/DOM dan ekstensi Laravel lainnya. Composer 2 dan MySQL/MariaDB diperlukan. Vendor bawaan dipertahankan; composer install dapat menyelaraskan dependensi. Tidak perlu npm untuk tampilan Ketua.

1. Ekstrak ZIP, buka folder project di VS Code. Nyalakan MySQL di XAMPP.
2. Buat database `circlest` melalui phpMyAdmin (atau gunakan database lama setelah backup).
3. Jalankan PowerShell di folder project:

```powershell
composer install
Copy-Item .env.example .env
php artisan key:generate
php artisan config:clear
php artisan migrate
php artisan db:seed
php artisan serve
```

Jika sudah punya .env, jangan timpa dan jangan mengganti APP_KEY lama. Sesuaikan DB_HOST, DB_PORT, DB_DATABASE, DB_USERNAME, DB_PASSWORD di .env. Jangan gunakan migrate:fresh pada database lama.
Buka http://127.0.0.1:8000. Akun demo lokal: ketua@circlest.test, admin@circlest.test, bendahara@circlest.test; password ketiganya `Circlest123!`. Seeder hanya untuk lokal/testing. Data pengajuan awal kosong.

## Alur pengujian manual
1. Login Bendahara, buat pengajuan pendapatan/pengeluaran dengan dokumen PDF/JPG/PNG opsional.
2. Login Admin, verifikasi dan teruskan ke Ketua. Status menjadi Menunggu Keputusan. Admin masih dapat menolak atau meminta revisi.
3. Login Ketua, buka daftar/detail, lihat dokumen, setujui atau tolak (catatan wajib untuk penolakan).
4. Periksa status pada akun Bendahara dan laporan Ketua pada bulan keputusan. Laporan adalah rekap pengajuan finansial yang disetujui, bukan bukti pencairan kas. CSV dapat dibuka di Excel. Data lama berstatus Disetujui tetap dipertahankan.
5. Coba akses /ketua sebagai Admin/Bendahara: harus 403. Pengajuan yang sudah diputuskan tidak dapat diputuskan lagi.

## Akses jaringan / publik
Untuk demo LAN: `php artisan serve --host=0.0.0.0 --port=8000`, buka IP LAN komputer:8000 dari perangkat satu jaringan; izinkan firewall hanya pada jaringan tepercaya. Jangan membuka server development ke internet.
Untuk internet, deploy ke hosting Laravel/PHP dengan HTTPS, document root ke `public/`, database produksi, APP_ENV=production, APP_DEBUG=false, APP_URL=https://domain-anda, SESSION_SECURE_COOKIE=true. Jalankan composer install --no-dev --optimize-autoloader, key:generate hanya untuk instalasi baru, migrate --force, config:cache. Pastikan storage dan bootstrap/cache writable. Jangan menjalankan seeder demo di produksi. Buat akun unik dengan `php artisan circlest:account Admin` dan `php artisan circlest:account Ketua` (password dimasukkan secara tersembunyi). Akses publik berarti halaman login dapat dibuka umum; keputusan dan data keuangan tetap dilindungi autentikasi. Hosting/domain belum disediakan.

## Perubahan dan batasan
- Halaman Ketua menggunakan Blade/CSS/JS terpisah. Data berasal dari database, bukan angka contoh mockup. Grafik per minggu, filter periode, CSV, pencarian, filter status/jenis, pagination, dokumen dan keputusan tersedia. Pengaturan akun menyediakan ganti password. Tidak ada sistem notifikasi baru.
- Migrasi budget_accounts ditambahkan karena controller lama mengakses tabel yang tidak dibuat oleh migrasi asal. Tidak menghapus data anggaran lama.
- Alur dua tahap adalah asumsi implementasi: persetujuan Admin meneruskan ke Ketua; Ketua menetapkan keputusan final. Data lama tidak dimigrasi ulang.
- Pemeriksaan: PHP lint, JavaScript syntax, daftar route, kompilasi Blade. Pengujian database dan browser end-to-end belum dapat dilakukan di lingkungan pembuatan karena ekstensi PDO database, mbstring dan DOM tidak tersedia. Uji manual sebelum deployment.
- .env asli, log, sesi, cache runtime dan dokumen transaksi lama tidak disertakan demi privasi. Gunakan backup dokumen sendiri bila menghubungkan database lama.
