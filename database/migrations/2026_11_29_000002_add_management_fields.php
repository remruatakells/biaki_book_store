<?php
use Illuminate\Database\Migrations\Migration; use Illuminate\Database\Schema\Blueprint; use Illuminate\Support\Facades\Schema;
return new class extends Migration { public function up(): void { Schema::table('users',fn(Blueprint $t)=>$t->boolean('is_active')->default(true)->after('role')); Schema::table('purchases',fn(Blueprint $t)=>$t->string('reference')->nullable()->after('status')); } public function down(): void { Schema::table('purchases',fn(Blueprint $t)=>$t->dropColumn('reference')); Schema::table('users',fn(Blueprint $t)=>$t->dropColumn('is_active')); } };
