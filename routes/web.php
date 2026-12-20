<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\CirclestController as C;

Route::get('/login', fn() => view('signin'))
    ->name('login');

Route::post('/login', [C::class, 'login'])
    ->middleware('throttle:6,1');

Route::middleware('auth')->group(function(){

    Route::get('/', [C::class, 'home'])
        ->name('home');

    Route::post('/logout', [C::class, 'logout']);

    Route::get('/data', [C::class, 'data']);

    Route::get(
        '/transaction-proof/{id}',
        [C::class, 'transactionProof']
    )->whereNumber('id');

    Route::post('/action', [C::class, 'action']);

});

Route::middleware('auth')->prefix('ketua')->name('ketua.')->group(function () {
    Route::get('/', [\App\Http\Controllers\KetuaController::class,'dashboard'])->name('dashboard');
    Route::get('/keuangan', [\App\Http\Controllers\KetuaController::class,'finance'])->name('finance');
    Route::get('/laporan', [\App\Http\Controllers\KetuaController::class,'export'])->name('export');
    Route::get('/pengajuan', [\App\Http\Controllers\KetuaController::class,'queue'])->name('queue');
    Route::get('/pengajuan/{id}', [\App\Http\Controllers\KetuaController::class,'detail'])->whereNumber('id')->name('detail');
    Route::post('/pengajuan/{id}', [\App\Http\Controllers\KetuaController::class,'decision'])->whereNumber('id')->name('decision');
    Route::get('/pengaturan', [\App\Http\Controllers\KetuaController::class,'settings'])->name('settings');
    Route::post('/pengaturan', [\App\Http\Controllers\KetuaController::class,'password'])->name('password');
});
