<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * "How to Pay" choice, separate from the payment method:
 *   deposit = pay a deposit online, cash balance on the tour day
 *   full    = fully prepay online
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->string('pay_option', 16)->nullable()->after('total'); // deposit | full
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn('pay_option');
        });
    }
};
