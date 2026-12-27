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
            $table->unsignedTinyInteger('discount_percent')->default(0)->after('price_child_usd');
            $table->string('discount_label')->nullable()->after('discount_percent');
            $table->date('discount_starts_at')->nullable()->after('discount_label');
            $table->date('discount_ends_at')->nullable()->after('discount_starts_at');
        });

        // Seed a demo promotion so the discount program has sample data.
        $first = DB::table('tours')->orderBy('id')->value('id');
        if ($first) {
            DB::table('tours')->where('id', $first)->update([
                'discount_percent' => 15,
                'discount_label' => 'Grand Opening',
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('tours', function (Blueprint $table) {
            $table->dropColumn(['discount_percent', 'discount_label', 'discount_starts_at', 'discount_ends_at']);
        });
    }
};
