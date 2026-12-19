<?php

namespace App\Services\Integrations;

use App\Contracts\Integrations\PushNotificationService;
use App\Models\Device;
use App\Models\User;
use Illuminate\Support\Facades\Log;

/**
 * @param  array<string, mixed>  $data
 * @return array{
 *     sent: bool,
 *     message_id: string|null,
 *     error: string|null,
 *     unregistered: bool,
 * }
 */
class StubPushNotificationService implements PushNotificationService
{
    public function send(User $user, string $event, array $data = []): void
    {
        foreach ($user->devices()->where('provider', 'expo')->get() as $device) {
            $this->sendToDevice($device, $event, $data);
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{
     *     sent: bool,
     *     message_id: string|null,
     *     error: string|null,
     *     unregistered: bool,
     * }
     */
    public function sendToDevice(Device $device, string $event, array $data = []): array
    {
        Log::info('push.notification.stub', [
            'user_id' => $device->user_id,
            'device_id' => $device->id,
            'event' => $event,
            'data' => $data,
        ]);

        return [
            'sent' => true,
            'message_id' => null,
            'error' => null,
            'unregistered' => false,
        ];
    }

    public function configured(): bool
    {
        return false;
    }
}
