<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notification_reminders', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->string('reminder_type', 40);

            $table->time('time');

            $table->json('days_of_week');

            $table->boolean('enabled')->default(true);

            $table->timestamps();

            $table->index(['user_id', 'enabled']);
            $table->index(['user_id', 'reminder_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_reminders');
    }
};
