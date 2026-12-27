<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->string('title', 8)->nullable()->after('reference'); // Mr / Ms
            $table->string('hotel')->nullable()->after('nationality');  // hotel name / pick-up address
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn(['title', 'hotel']);
        });
    }
};
