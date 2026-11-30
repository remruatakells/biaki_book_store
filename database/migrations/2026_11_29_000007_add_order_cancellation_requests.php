<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('purchases', function (Blueprint $table) {
            $table->string('cancellation_status')->nullable()->index();
            $table->text('cancellation_reason')->nullable();
            $table->text('cancellation_response')->nullable();
            $table->timestamp('cancellation_requested_at')->nullable();
            $table->timestamp('cancellation_reviewed_at')->nullable();
            $table->foreignId('cancellation_reviewed_by')->nullable()->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('purchases', function (Blueprint $table) {
            $table->dropConstrainedForeignId('cancellation_reviewed_by');
            $table->dropIndex(['cancellation_status']);
            $table->dropColumn(['cancellation_status', 'cancellation_reason', 'cancellation_response', 'cancellation_requested_at', 'cancellation_reviewed_at']);
        });
    }
};
