$ErrorActionPreference = 'Stop'
Set-Location $PSScriptRoot
$php = if (Test-Path 'C:\xampp\php\php.exe') { 'C:\xampp\php\php.exe' } else { (Get-Command php -ErrorAction Stop).Source }
# Enable only missing extensions for this process; never modify global php.ini.
$extDir = Join-Path (Split-Path $php) 'ext'
$flags = @()
if (Test-Path $extDir) {
  $flags += @('-d', "extension_dir=$extDir")
  $loaded = & $php -m
  foreach ($ext in @('curl','fileinfo','mbstring','openssl','pdo_sqlite','sqlite3','pdo_mysql')) {
    if ($loaded -notcontains $ext -and (Test-Path (Join-Path $extDir "php_$ext.dll"))) { $flags += @('-d', "extension=$ext") }
  }
}
& $php @flags setup-local.php
if ($LASTEXITCODE -ne 0) { throw 'Setup gagal. Salin pesan error di atas.' }
# Use PHP built-in server with Laravel router; flags remain active in server process.
& $php @flags -S 127.0.0.1:8000 -t public router-local.php
