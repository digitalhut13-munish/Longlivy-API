<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('external_foods', function (Blueprint $table) {
            $table->id();

            $table->string('source', 40);

            $table->string('source_id', 191);

            $table->string('barcode', 64)->nullable();

            $table->string('name', 191);

            $table->string('name_de', 191)->nullable();

            $table->string('brand', 191)->nullable();

            $table->string('category', 191)->nullable();

            $table->string('image_url', 500)->nullable();

            $table->decimal('base_amount', 10, 2)->default(100);

            $table->string('base_unit', 10)->default('g');

            $table->json('nutrients')->nullable();

            $table->json('units')->nullable();

            $table->json('payload')->nullable();

            $table->json('normalized')->nullable();

            $table->string('attribution', 191)->nullable();

            $table->string('search_text', 255)->nullable();

            $table->timestamp('retrieved_at')->nullable();

            $table->timestamps();

            $table->unique(['source', 'source_id'], 'external_foods_source_id_unique');

            $table->index('barcode');
            $table->index('search_text');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('external_foods');
    }
};
