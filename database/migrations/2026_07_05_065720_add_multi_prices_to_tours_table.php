<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tours', function (Blueprint $table) {
            $table->unsignedBigInteger('price_adult_vnd')->default(0)->after('price');
            $table->unsignedBigInteger('price_child_vnd')->default(0)->after('price_adult_vnd');
            $table->unsignedInteger('price_adult_usd')->default(0)->after('price_child_vnd');
            $table->unsignedInteger('price_child_usd')->default(0)->after('price_adult_usd');
        });

        // Backfill from the legacy single price column.
        DB::table('tours')->update([
            'price_adult_vnd' => DB::raw('price'),
            'price_child_vnd' => DB::raw('FLOOR(price * 0.6)'),
            'price_adult_usd' => DB::raw('GREATEST(1, ROUND(price / 24000))'),
            'price_child_usd' => DB::raw('GREATEST(1, ROUND(price / 24000 * 0.6))'),
        ]);
    }

    public function down(): void
    {
        Schema::table('tours', function (Blueprint $table) {
            $table->dropColumn(['price_adult_vnd', 'price_child_vnd', 'price_adult_usd', 'price_child_usd']);
        });
    }
};
