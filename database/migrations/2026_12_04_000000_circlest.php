<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
 Schema::table('users', function(Blueprint $t){$t->string('role')->default('Bendahara');$t->boolean('active')->default(true);$t->json('profile')->nullable();});
 Schema::create('submissions',function(Blueprint $t){$t->id();$t->foreignId('user_id')->constrained()->restrictOnDelete();$t->string('title');$t->string('program');$t->string('type');$t->unsignedBigInteger('amount');$t->string('status')->default('Menunggu Verifikasi');$t->text('note')->nullable();$t->json('history');$t->timestamps();});
 Schema::create('organization_settings',function(Blueprint $t){$t->id();$t->json('data');});
 }
 public function down(): void {Schema::dropIfExists('organization_settings');Schema::dropIfExists('submissions');Schema::table('users',fn(Blueprint $t)=>$t->dropColumn(['role','active','profile']));}
};
