<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('tours', function (Blueprint $table) {
            // Featured image (relative path on the "public" disk).
            $table->string('image')->nullable()->after('description');

            // SEO / Yoast-like metadata.
            $table->string('meta_title')->nullable()->after('image');
            $table->string('meta_description', 320)->nullable()->after('meta_title');
            $table->string('focus_keyword')->nullable()->after('meta_description');
            $table->boolean('noindex')->default(false)->after('focus_keyword');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tours', function (Blueprint $table) {
            $table->dropColumn(['image', 'meta_title', 'meta_description', 'focus_keyword', 'noindex']);
        });
    }
};
