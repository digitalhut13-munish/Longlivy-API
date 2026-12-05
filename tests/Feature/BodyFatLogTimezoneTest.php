<?php

namespace Tests\Feature;

use App\Models\BodyFatLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class BodyFatLogTimezoneTest extends TestCase
{
    use RefreshDatabase;

    private function makeUserWithTimezone(string $timezone): User
    {
        $user = User::factory()->create();

        $user->profile()->create([
            'first_name' => 'Test',
            'last_name' => 'User',
            'timezone' => $timezone,
        ]);

        return $user;
    }

    public function test_store_converts_logged_at_to_utc(): void
    {
        Sanctum::actingAs($user = $this->makeUserWithTimezone('Asia/Kolkata'));

        $this->postJson('/api/v1/body-fat-logs', [
            'percentage' => 22.5,
            'logged_at' => '2026-12-05T10:03:53+05:30',
        ])
            ->assertStatus(201)
            ->assertJsonPath('data.body_fat_log.percentage', '22.5')
            ->assertJsonPath('data.body_fat_log.logged_at', '2026-12-05T04:33:53+00:00');

        $stored = BodyFatLog::where('user_id', $user->id)->first();

        $this->assertSame('2026-12-05 04:33:53', $stored->logged_at->format('Y-m-d H:i:s'));
    }

    public function test_update_converts_logged_at_to_utc(): void
    {
        Sanctum::actingAs($user = $this->makeUserWithTimezone('Asia/Kolkata'));

        $log = BodyFatLog::create([
            'user_id' => $user->id,
            'percentage' => 20.0,
            'logged_at' => '2026-12-05T04:33:53+00:00',
        ]);

        $this->putJson("/api/v1/body-fat-logs/{$log->id}", [
            'logged_at' => '2026-12-05T10:03:53+05:30',
        ])
            ->assertStatus(200)
            ->assertJsonPath('data.body_fat_log.logged_at', '2026-12-05T04:33:53+00:00');

        $this->assertSame(
            '2026-12-05 04:33:53',
            BodyFatLog::find($log->id)->logged_at->format('Y-m-d H:i:s')
        );
    }

    public function test_store_without_logged_at_uses_current_time_in_utc(): void
    {
        Sanctum::actingAs($user = $this->makeUserWithTimezone('Pacific/Auckland'));

        $response = $this->postJson('/api/v1/body-fat-logs', [
            'percentage' => 22.5,
        ])->assertStatus(201);

        $stored = BodyFatLog::where('user_id', $user->id)->first();

        $this->assertNotNull($stored->logged_at);
        $this->assertSame('+00:00', $stored->logged_at->format('P'));
    }
}
