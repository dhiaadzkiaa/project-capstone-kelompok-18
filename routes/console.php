<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('circlest:account {role}', function () {
    $role = $this->argument('role');
    if (!in_array($role, ['Admin','Bendahara','Ketua'], true)) { $this->error('Role tidak valid.'); return 1; }
    $name = $this->ask('Nama'); $email = $this->ask('Email'); $password = $this->secret('Kata sandi (minimal 12 karakter)');
    $v = \Illuminate\Support\Facades\Validator::make(compact('name','email','password'), ['name'=>'required|string|max:100','email'=>'required|email|max:150|unique:users,email','password'=>'required|string|min:12']);
    if ($v->fails()) { $this->error($v->errors()->first()); return 1; }
    \Illuminate\Support\Facades\DB::table('users')->insert(['name'=>$name,'email'=>$email,'password'=>\Illuminate\Support\Facades\Hash::make($password),'role'=>$role,'active'=>true,'created_at'=>now(),'updated_at'=>now()]);
    $this->info('Akun dibuat.'); return 0;
});
