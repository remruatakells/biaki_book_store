<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('books', function (Blueprint $table) {
            $table->decimal('gst_rate', 5, 2)->default(0);
            $table->string('gstin', 15)->nullable();
        });
        Schema::table('purchases', function (Blueprint $table) {
            $table->decimal('subtotal', 10, 2)->nullable();
            $table->decimal('gst_rate', 5, 2)->nullable();
            $table->decimal('gst_amount', 10, 2)->nullable();
            $table->decimal('shipping_fee', 10, 2)->nullable();
            $table->string('seller_gstin', 15)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('purchases', fn (Blueprint $table) => $table->dropColumn(['subtotal', 'gst_rate', 'gst_amount', 'shipping_fee', 'seller_gstin']));
        Schema::table('books', fn (Blueprint $table) => $table->dropColumn(['gst_rate', 'gstin']));
    }
};
