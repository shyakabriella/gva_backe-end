<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('booking_requests', function (Blueprint $table) {
            $table->id();
            $table->string('booking_number')->unique();

            $table->foreignId('apartment_house_id')
                ->constrained('apartment_houses')
                ->restrictOnDelete();

            $table->enum('booking_type', [
                'full_house',
                'room',
            ]);

            $table->unsignedInteger('rooms_requested')->default(1);
            $table->date('check_in');
            $table->date('check_out');
            $table->unsignedInteger('nights');
            $table->unsignedInteger('adults')->default(1);
            $table->unsignedInteger('children')->default(0);

            $table->string('guest_name');
            $table->string('email');
            $table->string('phone', 50);
            $table->string('country')->nullable();
            $table->time('arrival_time')->nullable();

            $table->enum('meal_plan', [
                'self_catering',
                'restaurant',
                'mixed',
            ])->default('self_catering');

            $table->json('meals')->nullable();
            $table->json('services')->nullable();
            $table->text('special_requests')->nullable();

            $table->enum('status', [
                'pending',
                'confirmed',
                'cancelled',
                'completed',
            ])->default('pending');

            $table->timestamps();

            $table->index(['status', 'check_in']);
            $table->index(['email', 'phone']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_requests');
    }
};