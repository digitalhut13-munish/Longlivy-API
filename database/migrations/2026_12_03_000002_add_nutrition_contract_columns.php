<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('foods', function (Blueprint $table) {
            $table->string('name_en', 191)->nullable();
            $table->string('name_de', 191)->nullable();
            $table->string('search_text', 255)->nullable();
            $table->decimal('salt', 10, 2)->nullable();
            $table->boolean('salt_derived')->default(false);
            $table->string('sodium_unit', 5)->nullable();
        });

        Schema::table('foods', function (Blueprint $table) {
            $table->decimal('calories', 10, 2)->nullable()->change();
            $table->decimal('protein', 10, 2)->nullable()->change();
            $table->decimal('carbohydrates', 10, 2)->nullable()->change();
            $table->decimal('fat', 10, 2)->nullable()->change();
        });

        Schema::table('meals', function (Blueprint $table) {
            $table->decimal('total_sugar', 10, 2)->nullable();
            $table->decimal('total_salt', 10, 2)->nullable();
        });

        Schema::table('meals', function (Blueprint $table) {
            $table->decimal('total_calories', 10, 2)->nullable()->change();
            $table->decimal('total_protein', 10, 2)->nullable()->change();
            $table->decimal('total_carbohydrates', 10, 2)->nullable()->change();
            $table->decimal('total_fat', 10, 2)->nullable()->change();
            $table->decimal('total_fiber', 10, 2)->nullable()->change();
            $table->decimal('total_sodium', 10, 2)->nullable()->change();
        });

        Schema::table('meal_items', function (Blueprint $table) {
            if (DB::getDriverName() === 'sqlite') {
                $table->unsignedBigInteger('food_unit_id')->nullable();
                $table->unsignedBigInteger('recipe_id')->nullable();
            } else {
                $table->foreignId('food_unit_id')
                    ->nullable()
                    ->after('food_id')
                    ->constrained('food_units')
                    ->nullOnDelete();
                $table->foreignId('recipe_id')
                    ->nullable()
                    ->after('food_unit_id')
                    ->constrained('recipes')
                    ->nullOnDelete();
            }

            $table->decimal('salt', 10, 2)->nullable();
            $table->boolean('salt_derived')->default(false);
            $table->string('sodium_unit', 5)->nullable();
        });

        Schema::table('meal_items', function (Blueprint $table) {
            $table->decimal('calories', 10, 2)->nullable()->change();
            $table->decimal('protein', 10, 2)->nullable()->change();
            $table->decimal('carbohydrates', 10, 2)->nullable()->change();
            $table->decimal('fat', 10, 2)->nullable()->change();
        });

        Schema::table('recipes', function (Blueprint $table) {
            $table->decimal('total_sugar', 10, 2)->nullable();
            $table->decimal('total_salt', 10, 2)->nullable();
            $table->decimal('total_sodium', 10, 2)->nullable();
            $table->decimal('total_weight_g', 10, 2)->nullable();
            $table->decimal('cooked_weight_g', 10, 2)->nullable();
        });

        Schema::table('recipes', function (Blueprint $table) {
            $table->decimal('servings', 6, 2)->default(1)->change();
            $table->decimal('total_calories', 10, 2)->nullable()->change();
            $table->decimal('total_protein', 10, 2)->nullable()->change();
            $table->decimal('total_carbohydrates', 10, 2)->nullable()->change();
            $table->decimal('total_fat', 10, 2)->nullable()->change();
            $table->decimal('total_fiber', 10, 2)->nullable()->change();
        });

        Schema::table('recipe_items', function (Blueprint $table) {
            if (DB::getDriverName() === 'sqlite') {
                $table->unsignedBigInteger('food_unit_id')->nullable();
            } else {
                $table->foreignId('food_unit_id')
                    ->nullable()
                    ->after('food_id')
                    ->constrained('food_units')
                    ->nullOnDelete();
            }

            $table->decimal('sugar', 10, 2)->nullable();
            $table->decimal('salt', 10, 2)->nullable();
            $table->decimal('saturated_fat', 10, 2)->nullable();
            $table->decimal('sodium', 10, 2)->nullable();
            $table->boolean('salt_derived')->default(false);
            $table->string('sodium_unit', 5)->nullable();
            $table->decimal('weight_g', 10, 2)->nullable();
        });

        Schema::table('recipe_items', function (Blueprint $table) {
            $table->decimal('calories', 10, 2)->nullable()->change();
            $table->decimal('protein', 10, 2)->nullable()->change();
            $table->decimal('carbohydrates', 10, 2)->nullable()->change();
            $table->decimal('fat', 10, 2)->nullable()->change();
            $table->decimal('fiber', 10, 2)->nullable()->change();
        });

        Schema::table('foods', function (Blueprint $table) {
            $table->index('search_text');
        });
    }

    public function down(): void
    {
        Schema::table('foods', function (Blueprint $table) {
            $table->dropIndex(['search_text']);
            $table->dropColumn([
                'name_en',
                'name_de',
                'search_text',
                'salt',
                'salt_derived',
                'sodium_unit',
            ]);
        });

        Schema::table('meal_items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('food_unit_id');
            $table->dropConstrainedForeignId('recipe_id');
            $table->dropColumn([
                'salt',
                'salt_derived',
                'sodium_unit',
            ]);
        });

        Schema::table('recipe_items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('food_unit_id');
            $table->dropColumn([
                'sugar',
                'salt',
                'saturated_fat',
                'sodium',
                'salt_derived',
                'sodium_unit',
                'weight_g',
            ]);
        });

        Schema::table('meals', function (Blueprint $table) {
            $table->dropColumn(['total_sugar', 'total_salt']);
        });

        Schema::table('recipes', function (Blueprint $table) {
            $table->dropColumn([
                'total_sugar',
                'total_salt',
                'total_sodium',
                'total_weight_g',
                'cooked_weight_g',
            ]);
        });
    }
};
