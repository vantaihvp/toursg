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
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->string('reference')->unique();

            // Customer
            $table->string('customer_name');
            $table->string('customer_email');
            $table->string('phone_code', 8)->default('+84');
            $table->string('customer_phone');
            $table->string('nationality')->nullable();

            // Trip
            $table->date('tour_date');
            $table->string('tour_time')->default('6:30 PM – 10:00 PM');
            $table->unsignedInteger('adults')->default(1);
            $table->unsignedInteger('children')->default(0);
            $table->json('tours'); // snapshot: [{key, name}]

            // Pricing (USD, server-computed)
            $table->decimal('price_per_person', 10, 2)->default(0);
            $table->unsignedSmallInteger('discount_rate')->default(0); // %
            $table->decimal('subtotal', 10, 2)->default(0);
            $table->decimal('discount', 10, 2)->default(0);
            $table->decimal('total', 10, 2)->default(0);

            $table->string('payment_method')->default('cash'); // cash | bank
            $table->text('notes')->nullable();
            $table->string('status')->default('pending')->index(); // pending|confirmed|completed|cancelled

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};
