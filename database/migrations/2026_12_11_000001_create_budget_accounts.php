<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void {if(!Schema::hasTable('budget_accounts')) Schema::create('budget_accounts',function(Blueprint $t){$t->id();$t->integer('year');$t->string('account_code');$t->string('account_name');$t->string('drk_code')->nullable();foreach(['budget_total','actual_ytd','budget_q1','budget_q2','budget_q3','budget_q4','actual_q1','actual_q2','actual_q3','actual_q4'] as $c)$t->unsignedBigInteger($c)->default(0);});}
 public function down():void { /* Preserve existing budget data. */ }
};
