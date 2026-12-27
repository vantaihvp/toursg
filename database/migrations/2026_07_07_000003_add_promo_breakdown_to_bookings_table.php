<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->decimal('original_subtotal', 10, 2)->default(0)->after('discount_rate');
            $table->decimal('tour_promo', 10, 2)->default(0)->after('original_subtotal');
        });

        // Backfill existing rows: no per-tour promo recorded before, so the
        // original subtotal equals the stored (already-effective) subtotal.
        DB::table('bookings')->update([
            'original_subtotal' => DB::raw('subtotal'),
            'tour_promo' => 0,
        ]);
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn(['original_subtotal', 'tour_promo']);
        });
    }
};
