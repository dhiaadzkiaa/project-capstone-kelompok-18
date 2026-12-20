<?php
// Local installation only; never overwrite existing environment or data.
chdir(__DIR__);
foreach (['bootstrap/cache','storage/framework/cache/data','storage/framework/sessions','storage/framework/views','storage/logs','database'] as $dir) { if (!is_dir($dir) && !mkdir($dir,0775,true)) { fwrite(STDERR, 'Gagal membuat '.$dir.PHP_EOL); exit(1); } }
function fail(string $message): never { fwrite(STDERR, $message.PHP_EOL); exit(1); }
if (PHP_VERSION_ID < 80200) fail('Gunakan PHP 8.2 atau lebih baru.');
$required=['ctype','curl','dom','fileinfo','filter','hash','mbstring','openssl','pcre','PDO','session','tokenizer','xml'];
$missing=array_filter($required,fn($ext)=>!extension_loaded($ext));
if ($missing) fail('Aktifkan ekstensi PHP: '.implode(', ',$missing).' | php.ini: '.(php_ini_loaded_file()?:'tidak ditemukan'));
if (!is_file('vendor/autoload.php')) fail('Vendor belum tersedia. Jalankan composer install --no-dev terlebih dahulu.');
if (!is_file('.env') && !copy('.env.example','.env')) fail('Gagal membuat .env');
if (is_file('bootstrap/cache/config.php')) unlink('bootstrap/cache/config.php');
require 'vendor/autoload.php';
$app=require 'bootstrap/app.php';
$kernel=$app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();
if (!$app->environment('local')) fail('Setup demo hanya untuk APP_ENV=local.');
$driver=config('database.default');
if (!in_array($driver,PDO::getAvailableDrivers(),true) && $driver!=='mariadb') fail('Aktifkan driver PDO untuk '.$driver.' pada php.ini.');
if ($driver==='sqlite') {
 $path=config('database.connections.sqlite.database');
 if ($path!==':memory:' && !is_file($path) && !touch($path)) fail('Gagal membuat database SQLite.');
}
function artisan(array $args): void { global $kernel; $command=array_shift($args); $options=[]; foreach($args as $arg) $options[$arg]=true; $code=$kernel->call($command,$options); echo $kernel->output(); if($code!==0) exit($code); }
artisan(['config:clear']);
if (!config('app.key')) artisan(['key:generate']);
artisan(['migrate','--seed']);
echo "Setup selesai. Jalankan php artisan serve.\n";
