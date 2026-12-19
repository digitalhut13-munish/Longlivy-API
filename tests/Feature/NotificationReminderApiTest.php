<?php

namespace Tests\Feature;

use App\Models\NotificationReminder;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class NotificationReminderApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_returns_empty_when_no_reminders(): void
    {
        Sanctum::actingAs($user = User::factory()->create());

        $this->getJson('/api/v1/notification-reminders')
            ->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonCount(0, 'data.reminders');
    }

    public function test_store_creates_a_reminder(): void
    {
        Sanctum::actingAs($user = User::factory()->create());

        $this->postJson('/api/v1/notification-reminders', [
            'reminder_type' => 'weight_reminder',
            'time' => '08:00',
            'days_of_week' => [1, 3, 5],
            'enabled' => true,
        ])
            ->assertStatus(201)
            ->assertJsonPath('data.reminder.reminder_type', 'weight_reminder')
            ->assertJsonPath('data.reminder.time', '08:00')
            ->assertJsonPath('data.reminder.days_of_week', [1, 3, 5])
            ->assertJsonPath('data.reminder.enabled', true);

        $this->assertDatabaseHas('notification_reminders', [
            'user_id' => $user->id,
            'reminder_type' => 'weight_reminder',
            'time' => '08:00',
            'enabled' => true,
        ]);
    }

    public function test_store_defaults_enabled_and_days(): void
    {
        Sanctum::actingAs($user = User::factory()->create());

        $this->postJson('/api/v1/notification-reminders', [
            'reminder_type' => 'activity_reminder',
            'time' => '17:30',
        ])
            ->assertStatus(201)
            ->assertJsonPath('data.reminder.enabled', true)
            ->assertJsonPath(
                'data.reminder.days_of_week',
                [0, 1, 2, 3, 4, 5, 6]
            );
    }

    public function test_store_rejects_invalid_payload(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/v1/notification-reminders', [
            'reminder_type' => 'not_a_type',
            'time' => '25:00',
            'days_of_week' => [],
            'enabled' => 'yes',
        ])->assertStatus(422)
            ->assertJsonValidationErrors([
                'reminder_type',
                'time',
                'days_of_week',
                'enabled',
            ]);
    }

    public function test_days_of_week_must_be_between_zero_and_six(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/v1/notification-reminders', [
            'reminder_type' => 'weight_reminder',
            'time' => '08:00',
            'days_of_week' => [7],
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['days_of_week.0']);
    }

    public function test_update_reminder(): void
    {
        Sanctum::actingAs($user = User::factory()->create());

        $reminder = $user->notificationReminders()->create([
            'reminder_type' => 'weight_reminder',
            'time' => '08:00',
            'days_of_week' => [1, 3, 5],
            'enabled' => true,
        ]);

        $this->putJson("/api/v1/notification-reminders/{$reminder->id}", [
            'time' => '09:00',
            'enabled' => false,
        ])
            ->assertStatus(200)
            ->assertJsonPath('data.reminder.time', '09:00')
            ->assertJsonPath('data.reminder.enabled', false);

        $this->assertDatabaseHas('notification_reminders', [
            'id' => $reminder->id,
            'time' => '09:00',
            'enabled' => false,
        ]);
    }

    public function test_update_partial_payload_allowed(): void
    {
        Sanctum::actingAs($user = User::factory()->create());

        $reminder = $user->notificationReminders()->create([
            'reminder_type' => 'activity_reminder',
            'time' => '17:30',
            'days_of_week' => [1],
            'enabled' => true,
        ]);

        $this->putJson("/api/v1/notification-reminders/{$reminder->id}", [
            'enabled' => false,
        ])->assertStatus(200);
    }

    public function test_delete_reminder(): void
    {
        Sanctum::actingAs($user = User::factory()->create());

        $reminder = $user->notificationReminders()->create([
            'reminder_type' => 'weight_reminder',
            'time' => '08:00',
            'days_of_week' => [1],
            'enabled' => true,
        ]);

        $this->deleteJson("/api/v1/notification-reminders/{$reminder->id}")
            ->assertStatus(200)
            ->assertJsonPath('message', 'Notification reminder deleted.');

        $this->assertDatabaseMissing('notification_reminders', [
            'id' => $reminder->id,
        ]);
    }

    public function test_cannot_touch_another_users_reminder(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $other = User::factory()->create();
        $reminder = $other->notificationReminders()->create([
            'reminder_type' => 'weight_reminder',
            'time' => '08:00',
            'days_of_week' => [1],
            'enabled' => true,
        ]);

        $this->putJson("/api/v1/notification-reminders/{$reminder->id}", [
            'enabled' => false,
        ])->assertStatus(403);

        $this->deleteJson("/api/v1/notification-reminders/{$reminder->id}")
            ->assertStatus(403);
    }
}
