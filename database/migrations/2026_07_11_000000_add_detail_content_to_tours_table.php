<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Rich tour-detail content. Stored as JSON on the tour row because each block
 * is an ordered list edited together with the tour and never queried alone.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tours', function (Blueprint $table) {
            $table->string('tagline')->nullable()->after('description');
            $table->string('badge', 100)->nullable()->after('tagline');
            // [{icon,label,value}] — quick facts strip (Duration / Stops / Dishes / Group).
            $table->json('facts')->nullable()->after('badge');
            // [{icon,title,text}] — tour highlights.
            $table->json('highlights')->nullable()->after('facts');
            // [{time,icon,title,text}] — itinerary timeline.
            $table->json('itinerary')->nullable()->after('highlights');
            // [{icon,title,text}] — what's included.
            $table->json('inclusions')->nullable()->after('itinerary');
            // ["string", ...] — good-to-know checklist.
            $table->json('good_to_know')->nullable()->after('inclusions');
        });
    }

    public function down(): void
    {
        Schema::table('tours', function (Blueprint $table) {
            $table->dropColumn(['tagline', 'badge', 'facts', 'highlights', 'itinerary', 'inclusions', 'good_to_know']);
        });
    }
};
