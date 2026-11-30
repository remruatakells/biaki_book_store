<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

return new class extends Migration {
    public function up(): void
    {
        DB::table('purchases')
            ->whereIn('book_id', DB::table('books')->select('id')->where('format', 'physical'))
            ->where(fn ($query) => $query->whereNull('tracking_number')->orWhere('tracking_number', ''))
            ->orderBy('id')
            ->chunkById(200, function ($purchases) {
                foreach ($purchases as $purchase) {
                    DB::table('purchases')->where('id', $purchase->id)
                        ->where(fn ($query) => $query->whereNull('tracking_number')->orWhere('tracking_number', ''))
                        ->update(['tracking_number' => 'MB-'.Str::ulid()]);
                }
            });
    }

    public function down(): void
    {
        // Keep assigned tracking numbers so existing order references remain valid.
    }
};
