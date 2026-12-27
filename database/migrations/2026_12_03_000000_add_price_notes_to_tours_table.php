<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * price_notes = short lines shown under the price table on the tour page,
 * e.g. ["Prices are in USD, per person.", ...]. Existing tours get the
 * lines that used to be hard-coded so the public page looks unchanged.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tours', function (Blueprint $table) {
            $table->json('price_notes')->nullable()->after('good_to_know');
        });

        DB::table('tours')->update(['price_notes' => json_encode([
            'Prices are in USD, per person.',
            'Free hotel pick-up & drop-off in District 1.',
            'Instant confirmation by email.',
        ])]);
    }

    public function down(): void
    {
        Schema::table('tours', function (Blueprint $table) {
            $table->dropColumn('price_notes');
        });
    }
};
