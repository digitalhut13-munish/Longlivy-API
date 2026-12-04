<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('food_units', function (Blueprint $table) {
            $table->id();

            $table->foreignId('food_id')
                ->constrained('foods')
                ->cascadeOnDelete();

            $table->string('unit', 20);

            $table->string('label_en', 100)->nullable();

            $table->string('label_de', 100)->nullable();

            $table->decimal('grams', 10, 2)->nullable();

            $table->decimal('milliliters', 10, 2)->nullable();

            $table->boolean('is_default')->default(false);

            $table->timestamps();

            $table->index(['food_id', 'unit']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('food_units');
    }
};
