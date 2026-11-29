<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (! Schema::hasColumn('books', 'format')) {
            Schema::table('books', function (Blueprint $table) {
                $table->string('format')->default('pdf')->after('price');
                $table->unsignedInteger('stock')->nullable()->after('format');
                $table->decimal('shipping_fee', 10, 2)->default(0)->after('stock');
                $table->string('pdf_path')->nullable()->change();
            });
        }

        // The original composite unique index is also MySQL's only index for book_id.
        // Add a dedicated FK-supporting index before removing that unique constraint.
        if (! Schema::hasIndex('purchases', 'purchases_book_id_index')) {
            Schema::table('purchases', fn (Blueprint $table) => $table->index('book_id', 'purchases_book_id_index'));
        }

        if (! Schema::hasIndex('purchases', 'purchases_user_id_index')) {
            Schema::table('purchases', fn (Blueprint $table) => $table->index('user_id', 'purchases_user_id_index'));
        }

        Schema::table('purchases', function (Blueprint $table) {
            $table->dropUnique(['user_id', 'book_id']);
            $table->string('delivery_status')->default('not_applicable')->after('status');
            $table->string('shipping_name')->nullable()->after('delivery_status');
            $table->string('shipping_phone', 30)->nullable()->after('shipping_name');
            $table->text('shipping_address')->nullable()->after('shipping_phone');
            $table->string('tracking_number')->nullable()->after('shipping_address');
        });
    }

    public function down(): void
    {
        Schema::table('purchases', function (Blueprint $table) {
            $table->dropColumn(['delivery_status', 'shipping_name', 'shipping_phone', 'shipping_address', 'tracking_number']);
            $table->unique(['user_id', 'book_id']);
            $table->dropIndex('purchases_book_id_index');
            $table->dropIndex('purchases_user_id_index');
        });

        Schema::table('books', function (Blueprint $table) {
            $table->dropColumn(['format', 'stock', 'shipping_fee']);
            $table->string('pdf_path')->nullable(false)->change();
        });
    }
};
