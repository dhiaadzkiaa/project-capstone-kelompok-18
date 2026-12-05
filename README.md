# CIRCLEST Full Stack — Laravel 12 + MySQL
Versi pengembangan lokal. Desain CSS dan logo asli dipertahankan. Data dimulai kosong, bukan data simulasi. Admin mengelola akun dan verifikasi; Bendahara mengajukan, melihat, mengubah dan menghapus pengajuan miliknya selama belum final. Kedua akun dapat mengubah profil dan password sendiri. Laporan CSV berdasarkan data yang diizinkan. Preferensi disimpan, tetapi notifikasi email, terjemahan UI dan unggah dokumen belum diimplementasikan.

## Windows / VS Code
1. Ekstrak folder CIRCLEST ke D:\CIRCLEST-FullStack (path pendek, jangan timpa versi lama).
2. Jalankan MySQL pada XAMPP. Buka phpMyAdmin dan buat database `circlest` (atau jalankan SQL di database/create_database.sql). Gunakan database baru/kosong.
3. Buka folder yang berisi artisan dan composer.json di VS Code. PHP CLI minimal 8.2 (versi sesuai composer.lock), Composer, ekstensi pdo_mysql dan zip diperlukan. Cek `php -v`, `php -m`, `composer --version`.
4. Jalankan PowerShell berikut satu per satu:

```powershell
$env:COMPOSER_MAX_PARALLEL_HTTP = '1'
$env:COMPOSER_MAX_PARALLEL_PROCESSES = '1'
composer install --prefer-dist --no-dev
Copy-Item .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan serve
```

Jika .env sudah ada, jangan timpa; sesuaikan DB_HOST, DB_PORT, DB_DATABASE, DB_USERNAME, DB_PASSWORD. Jangan generate ulang APP_KEY jika sudah ada. Default MySQL root tanpa password hanya untuk lokal. Jika port MySQL bukan 3306, sesuaikan. Jika Composer gagal karena file terkunci, restart Windows, pastikan folder pendek, hapus hanya vendor yang gagal, ulangi instalasi. Alternatif jika Git tersedia: composer install --prefer-source --no-dev (lebih lambat). Jangan lanjut sebelum Composer berhasil.

Buka http://127.0.0.1:8000. Jangan gunakan Live Server untuk versi ini. Tidak perlu npm.

## Akun awal (lokal)
- admin@circlest.test / Circlest123!
- bendahara@circlest.test / Circlest123!
Ganti password segera melalui profil. Jangan gunakan akun default pada server publik.

## Uji manual
Login Bendahara, buka Antrean, buat pengajuan, logout. Login Admin, buka Verifikasi, setujui pengajuan. Buka Laporan dan ekspor CSV. Logout dan login Bendahara untuk melihat status. Uji pengelolaan akun dan perubahan profil. Restart server dan pastikan data tetap ada.

## Status pengujian
Sintaks PHP dan JavaScript diperiksa. Instalasi Composer, migrasi MySQL, dan pengujian browser end-to-end belum dapat dilakukan di lingkungan pembuat. Tidak ada vendor dalam ZIP. Ini versi pengembangan lokal, bukan aplikasi siap produksi.
