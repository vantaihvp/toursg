<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * time_slots = available tour-time options a customer can pick per tour,
 * e.g. [{label: "Morning", time: "08:00 – 12:00", icon: "morning"}].
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tours', function (Blueprint $table) {
            $table->json('time_slots')->nullable()->after('add_ons');
        });
    }

    public function down(): void
    {
        Schema::table('tours', function (Blueprint $table) {
            $table->dropColumn('time_slots');
        });
    }
};
