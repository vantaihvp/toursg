<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Replace the fixed 3-tier group discount (group_discount_2/3/5) with a
 * flexible list of tiers stored as JSON: [{min, percent}, ...]. This lets the
 * CMS add any number of "from N guests → X%" tiers.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tours', function (Blueprint $table) {
            $table->json('group_discounts')->nullable()->after('group_discount_5');
        });

        // Backfill from the old fixed columns.
        foreach (DB::table('tours')->get() as $t) {
            $tiers = [];
            foreach ([2 => $t->group_discount_2, 3 => $t->group_discount_3, 5 => $t->group_discount_5] as $min => $pct) {
                $tiers[] = ['min' => $min, 'percent' => (int) $pct];
            }
            DB::table('tours')->where('id', $t->id)->update(['group_discounts' => json_encode($tiers)]);
        }

        Schema::table('tours', function (Blueprint $table) {
            $table->dropColumn(['group_discount_2', 'group_discount_3', 'group_discount_5']);
        });
    }

    public function down(): void
    {
        Schema::table('tours', function (Blueprint $table) {
            $table->unsignedTinyInteger('group_discount_2')->default(10)->after('discount_ends_at');
            $table->unsignedTinyInteger('group_discount_3')->default(25)->after('group_discount_2');
            $table->unsignedTinyInteger('group_discount_5')->default(50)->after('group_discount_3');
        });

        foreach (DB::table('tours')->get() as $t) {
            $tiers = collect(json_decode($t->group_discounts ?? '[]', true) ?: [])->keyBy('min');
            DB::table('tours')->where('id', $t->id)->update([
                'group_discount_2' => (int) ($tiers[2]['percent'] ?? 10),
                'group_discount_3' => (int) ($tiers[3]['percent'] ?? 25),
                'group_discount_5' => (int) ($tiers[5]['percent'] ?? 50),
            ]);
        }

        Schema::table('tours', function (Blueprint $table) {
            $table->dropColumn('group_discounts');
        });
    }
};
