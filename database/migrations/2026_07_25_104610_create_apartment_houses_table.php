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
        Schema::create('apartment_houses', function (Blueprint $table) {
            $table->id();

            $table->string('number', 20)->unique();

            $table->string('name');

            $table->string('slug')->unique();

            $table->string('type');

            $table->unsignedTinyInteger('rooms')->default(1);

            $table->unsignedTinyInteger('bathrooms')->default(1);

            $table->unsignedSmallInteger('guests')->default(2);

            $table->string('image')->nullable();

            /*
             * Example:
             * [
             *   "One private bedroom",
             *   "One private bathroom",
             *   "Comfortable living space"
             * ]
             */
            $table->json('features')->nullable();

            $table->enum('status', [
                'active',
                'inactive',
            ])->default('active')->index();

            $table->unsignedInteger('sort_order')->default(0);

            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->foreignId('updated_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('apartment_houses');
    }
};