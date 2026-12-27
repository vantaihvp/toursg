<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Optional per-tour add-ons the customer can pick at booking time
 * (e.g. massage, private tour, tour video). Stored as [{name, price}] JSON.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tours', function (Blueprint $table) {
            $table->json('add_ons')->nullable()->after('group_discounts');
        });
    }

    public function down(): void
    {
        Schema::table('tours', function (Blueprint $table) {
            $table->dropColumn('add_ons');
        });
    }
};
