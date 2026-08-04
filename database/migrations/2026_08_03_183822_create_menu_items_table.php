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
        Schema::create('menu_items', function (Blueprint $table) {
            $table->id();

            /*
            |--------------------------------------------------------------------------
            | Category relationship
            |--------------------------------------------------------------------------
            |
            | Every menu item belongs to one menu category.
            | Example:
            | Category: Main Dishes
            | Group: Beef Dishes
            | Item: Beef Steak
            |
            */
            $table->foreignId('menu_category_id')
                ->constrained('menu_categories')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();

            /*
            |--------------------------------------------------------------------------
            | Menu item information
            |--------------------------------------------------------------------------
            */
            $table->string('name', 180);
            $table->string('slug', 220)->unique();

            // Optional smaller grouping inside a category.
            // Examples: Beef Dishes, Chicken Dishes, Fish Dishes.
            $table->string('group_name', 150)->nullable();

            $table->text('description')->nullable();

            /*
            |--------------------------------------------------------------------------
            | Price information
            |--------------------------------------------------------------------------
            */
            $table->decimal('price', 12, 2)->default(0);
            $table->string('currency', 10)->default('RWF');

            /*
            |--------------------------------------------------------------------------
            | Image and presentation
            |--------------------------------------------------------------------------
            */
            $table->string('image')->nullable();

            // Examples: Popular, Premium, Traditional, Chef's Choice.
            $table->string('badge', 100)->nullable();

            /*
            |--------------------------------------------------------------------------
            | Food attributes
            |--------------------------------------------------------------------------
            */
            $table->boolean('is_featured')->default(false);
            $table->boolean('is_vegetarian')->default(false);
            $table->boolean('is_spicy')->default(false);

            /*
            |--------------------------------------------------------------------------
            | Availability and display order
            |--------------------------------------------------------------------------
            */
            $table->boolean('is_available')->default(true);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);

            $table->timestamps();
            $table->softDeletes();

            /*
            |--------------------------------------------------------------------------
            | Database indexes
            |--------------------------------------------------------------------------
            */
            $table->index('menu_category_id');
            $table->index('group_name');
            $table->index('is_available');
            $table->index('is_active');
            $table->index('is_featured');
            $table->index('sort_order');

            $table->index(
                [
                    'menu_category_id',
                    'is_active',
                    'is_available',
                    'sort_order',
                ],
                'menu_items_category_status_order_index'
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('menu_items');
    }
};