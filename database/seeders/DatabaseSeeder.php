<?php
namespace Database\Seeders;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
class DatabaseSeeder extends Seeder {
 public function run(): void {
 foreach(['Admin'=>'admin','Bendahara'=>'bendahara'] as $role=>$name){if(!DB::table('users')->where('email',"$name@circlest.test")->exists()) DB::table('users')->insert(['name'=>"$role CIRCLEST",'email'=>"$name@circlest.test",'role'=>$role,'active'=>true,'password'=>Hash::make('Circlest123!'),'created_at'=>now(),'updated_at'=>now()]);}
 }
}
