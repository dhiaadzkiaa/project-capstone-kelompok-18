# Menjalankan CIRCLEST di VS Code (Windows)
1. Ekstrak ZIP sepenuhnya, buka folder yang berisi artisan.
2. Instal XAMPP dengan PHP 8.2+ atau PHP Windows 8.2+. Script memprioritaskan C:\xampp\php\php.exe; jika tidak ada memakai PHP di PATH.
3. Di terminal PowerShell VS Code jalankan `cmd /c JALANKAN-LARAVEL.bat`.
4. Buka http://127.0.0.1:8000. SQLite tidak membutuhkan MySQL atau Apache.
5. Login ketua@circlest.test / Circlest123! (akun lokal demo). Admin dan Bendahara menggunakan admin@circlest.test dan bendahara@circlest.test.

Script mengaktifkan DLL yang tersedia untuk proses lokal tanpa mengubah php.ini global. Jika ekstensi masih hilang, cek pesan setup dan php.ini yang disebutkan; pastikan PHP lengkap. DOM dan XML biasanya bawaan PHP Windows. Jika port 8000 dipakai, ubah port pada run-vscode.ps1. Jangan menjalankan migrate:fresh pada database berisi data.

Alternatif jika PHP CLI sudah benar: `php setup-local.php`, lalu `php artisan serve`.

Pengujian: route:list dan kompilasi Blade berhasil pada PHP 8.4. Runtime database belum dapat diuji karena lingkungan pemeriksaan tidak memiliki PDO SQLite, DOM, mbstring. Gambar review memakai template Blade asli dengan data contoh, bukan sesi login/database nyata. Tidak untuk deployment publik dengan akun demo.
