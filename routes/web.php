<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\CirclestController as C;
Route::get('/login',fn()=>view('signin'))->name('login');
Route::post('/login',[C::class,'login'])->middleware('throttle:6,1');
Route::middleware('auth')->group(function(){
 Route::get('/',[C::class,'home'])->name('home');
 Route::post('/logout',[C::class,'logout']);
 Route::get('/data',[C::class,'data']);
 Route::post('/action',[C::class,'action']);
});
