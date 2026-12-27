<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * infants   = free guest count (babies)
 * backup_date = alternative tour date if the preferred one is full
 * Per-tour date + selected add-ons live inside the existing `tours` JSON.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->unsignedInteger('infants')->default(0)->after('children');
            $table->date('backup_date')->nullable()->after('tour_date');
            $table->decimal('add_ons_total', 10, 2)->default(0)->after('discount');
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn(['infants', 'backup_date']);
        });
    }
};
