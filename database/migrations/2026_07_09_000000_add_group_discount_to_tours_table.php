<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tours', function (Blueprint $table) {
            // Group-size discount tiers (%), configured per tour.
            $table->unsignedTinyInteger('group_discount_2')->default(10)->after('discount_ends_at');
            $table->unsignedTinyInteger('group_discount_3')->default(25)->after('group_discount_2');
            $table->unsignedTinyInteger('group_discount_5')->default(50)->after('group_discount_3');
        });
    }

    public function down(): void
    {
        Schema::table('tours', function (Blueprint $table) {
            $table->dropColumn(['group_discount_2', 'group_discount_3', 'group_discount_5']);
        });
    }
};
