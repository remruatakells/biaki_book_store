<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::create('categories', function (Blueprint $table) { $table->id(); $table->string('name')->unique(); $table->timestamps(); });
  Schema::create('books', function (Blueprint $table) { $table->id(); $table->foreignId('seller_id')->constrained('users')->cascadeOnDelete(); $table->foreignId('category_id')->nullable()->constrained()->nullOnDelete(); $table->string('title'); $table->string('author')->nullable(); $table->text('description')->nullable(); $table->decimal('price',10,2); $table->string('cover_path')->nullable(); $table->string('pdf_path'); $table->enum('status',['pending','approved','rejected'])->default('pending'); $table->timestamps(); });
  Schema::create('purchases', function (Blueprint $table) { $table->id(); $table->foreignId('user_id')->constrained()->cascadeOnDelete(); $table->foreignId('book_id')->constrained()->cascadeOnDelete(); $table->decimal('amount',10,2); $table->enum('status',['paid','refunded'])->default('paid'); $table->timestamps(); $table->unique(['user_id','book_id']); });
 }
 public function down(): void { Schema::dropIfExists('purchases'); Schema::dropIfExists('books'); Schema::dropIfExists('categories'); }
};
