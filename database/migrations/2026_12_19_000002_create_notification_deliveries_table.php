<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notification_deliveries', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->foreignId('device_id')
                ->nullable()
                ->constrained('devices')
                ->cascadeOnDelete();

            $table->string('event_type', 60);

            $table->string('occurrence_id', 255)->unique();

            $table->string('route_key', 60)->nullable();

            $table->string('entity_type', 60)->nullable();

            $table->unsignedBigInteger('entity_id')->nullable();

            $table->enum('status', [
                'sent',
                'skipped_disabled',
                'skipped_duplicate',
                'skipped_expired',
                'failed',
            ])->default('failed');

            $table->string('fcm_message_id', 255)->nullable();

            $table->text('error')->nullable();

            $table->timestamps();

            $table->index(['user_id', 'status', 'created_at']);
            $table->index('occurrence_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_deliveries');
    }
};
