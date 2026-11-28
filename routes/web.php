<?php

use Illuminate\Support\Facades\Route;

Route::view('/', 'auth.login')->name('login');
Route::redirect('/login', '/');
Route::view('/dashboard', 'dashboard')->name('dashboard');
Route::view('/transaksi', 'placeholder', ['title' => 'Transaksi', 'description' => 'Catat dan pantau pemasukan serta pengeluaran.'])->name('transactions');
Route::view('/laporan', 'placeholder', ['title' => 'Laporan', 'description' => 'Ringkasan laporan keuangan akan ditampilkan di sini.'])->name('reports');
Route::view('/pengaturan', 'placeholder', ['title' => 'Pengaturan', 'description' => 'Kelola preferensi akun dan aplikasi.'])->name('settings');
