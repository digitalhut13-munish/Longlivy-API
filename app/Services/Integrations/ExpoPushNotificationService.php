<?php

namespace App\Services\Integrations;

use App\Contracts\Integrations\PushNotificationService;
use App\Models\Device;
use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Delivers device pushes through the Expo Push API. Expo accepts
 * ExponentPushToken addresses without any extra credentials; APNs and
 * FCM tokens can only be delivered once the platform credentials are
 * configured on the Expo push service, so they are skipped with a log
 * line until then.
 *
 * @param  array<string, mixed>  $data
 */
class ExpoPushNotificationService implements PushNotificationService
{
    public function send(User $user, string $event, array $data = []): void
    {
        $tokens = $user->devices()
            ->where('provider', 'expo')
            ->get();

        if ($tokens->isEmpty()) {
            return;
        }

        foreach ($tokens as $device) {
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
        $user = $device->user;
        $token = $device->token;

        if (str_starts_with($token, 'ExponentPushToken') === false) {
            Log::warning('push.notification.expo_non_expo_token', [
                'user_id' => $user->id,
                'device_id' => $device->id,
                'event' => $event,
            ]);

            return [
                'sent' => false,
                'message_id' => null,
                'error' => 'not an expo push token',
                'unregistered' => false,
            ];
        }

        $title = (string) ($data['title'] ?? 'Longlivy');
        $body = (string) ($data['body'] ?? 'You have a new notification.');
        $payload = array_diff_key($data, array_flip(['title', 'body']));

        try {
            $response = Http::post(
                (string) config('longlivy.push.expo_endpoint'),
                [
                    'to' => $token,
                    'sound' => 'default',
                    'title' => $title,
                    'body' => $body,
                    'data' => $payload + ['event' => $event],
                ]
            );

            if ($response->failed()) {
                Log::warning('push.notification.expo_failed', [
                    'user_id' => $user->id,
                    'device_id' => $device->id,
                    'event' => $event,
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);

                return [
                    'sent' => false,
                    'message_id' => null,
                    'error' => 'HTTP ' . $response->status(),
                    'unregistered' => false,
                ];
            }

            Log::info('push.notification.expo_sent', [
                'user_id' => $user->id,
                'device_id' => $device->id,
                'event' => $event,
            ]);

            return [
                'sent' => true,
                'message_id' => null,
                'error' => null,
                'unregistered' => false,
            ];
        } catch (ConnectionException $exception) {
            Log::warning('push.notification.expo_unreachable', [
                'user_id' => $user->id,
                'device_id' => $device->id,
                'event' => $event,
                'error' => $exception->getMessage(),
            ]);

            return [
                'sent' => false,
                'message_id' => null,
                'error' => $exception->getMessage(),
                'unregistered' => false,
            ];
        }
    }

    public function configured(): bool
    {
        return true;
    }
}
