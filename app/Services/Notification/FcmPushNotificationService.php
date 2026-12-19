<?php

namespace App\Services\Notification;

use App\Contracts\Integrations\PushNotificationService;
use App\Models\Device;
use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Delivers data-only FCM pushes through the Firebase Cloud Messaging
 * HTTP v1 API using a service-account JWT for authentication.
 *
 * All data values are strings, as required by FCM. No top-level FCM
 * "notification" object is sent: the device renders the banner from the
 * event_type + locale using its own translated strings.
 */
class FcmPushNotificationService implements PushNotificationService
{
    public const FCM_SCOPE = 'https://www.googleapis.com/auth/firebase.messaging';
    public const TOKEN_ENDPOINT = 'https://oauth2.googleapis.com/token';
    public const SEND_ENDPOINT = 'https://fcm.googleapis.com/v1/projects/{project}/messages:send';

    /**
     * @param  array<string, mixed>  $data
     */
    public function send(User $user, string $event, array $data = []): void
    {
        if (! $this->configured()) {
            return;
        }

        $devices = $user->devices()
            ->where('provider', 'fcm')
            ->get();

        if ($devices->isEmpty()) {
            return;
        }

        foreach ($devices as $device) {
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
        if (! $this->configured()) {
            return [
                'sent' => false,
                'message_id' => null,
                'error' => 'FCM not configured',
                'unregistered' => false,
            ];
        }

        $payload = array_diff_key($data, array_flip(['title', 'body']));
        $title = (string) ($data['title'] ?? 'Longlivy');
        $body = (string) ($data['body'] ?? 'You have a new notification.');

        $message = [
            'message' => [
                'token' => $device->token,
                'data' => $payload + ['event' => $event],
                'android' => [
                    'priority' => 'normal',
                    'data' => $payload + ['event' => $event],
                ],
                'notification' => [
                    'title' => $title,
                    'body' => $body,
                ],
            ],
        ];

        $user = $device->user;

        try {
            $response = $this->post(
                str_replace('{project}', $this->projectId(), self::SEND_ENDPOINT),
                $message
            );

            if ($response->failed()) {
                $this->handleErrorResponse($device, $response, $event);

                return [
                    'sent' => false,
                    'message_id' => null,
                    'error' => $this->errorMessage($response),
                    'unregistered' => $this->isUnregistered($response),
                ];
            }

            Log::info('push.notification.fcm_sent', [
                'user_id' => $user->id,
                'device_id' => $device->id,
                'event' => $event,
            ]);

            return [
                'sent' => true,
                'message_id' => $response->json('name'),
                'error' => null,
                'unregistered' => false,
            ];
        } catch (ConnectionException $exception) {
            Log::warning('push.notification.fcm_unreachable', [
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
        return (bool) config('longlivy.fcm.enabled')
            && $this->projectId() !== ''
            && $this->credentialsPath() !== '';
    }

    private function projectId(): string
    {
        return (string) config('longlivy.fcm.project_id');
    }

    private function credentialsPath(): string
    {
        return (string) config('longlivy.fcm.credentials');
    }

    /**
     * @return array<string, mixed>
     */
    private function post(string $url, array $body): \Illuminate\Http\Client\Response
    {
        return Http::withToken($this->accessToken())
            ->timeout(30)
            ->post($url, $body);
    }

    private function accessToken(): string
    {
        $cacheKey = 'fcm.access_token.' . $this->projectId();

        return Cache::get($cacheKey, function () {
            $credentials = json_decode(
                (string) file_get_contents($this->credentialsPath()),
                true
            );

            $now = time();
            $payload = [
                'iss' => $credentials['client_email'],
                'scope' => self::FCM_SCOPE,
                'aud' => self::TOKEN_ENDPOINT,
                'exp' => $now + 3600,
                'iat' => $now,
            ];

            $jwt = $this->signJwt(
                ['alg' => 'RS256', 'typ' => 'JWT'],
                $payload,
                $credentials['private_key']
            );

            $response = Http::asForm()->post(self::TOKEN_ENDPOINT, [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion' => $jwt,
            ]);

            if ($response->failed()) {
                Log::error('push.notification.fcm_token_error', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);

                throw new \RuntimeException('Unable to obtain FCM access token.');
            }

            $accessToken = $response->json('access_token');
            $ttl = (int) $response->json('expires_in', 3600);

            Cache::put(
                $cacheKey,
                $accessToken,
                now()->addSeconds(max($ttl - 60, 60))
            );

            return $accessToken;
        });
    }

    /**
     * Sign a JWT with RS256 using OpenSSL.
     *
     * @param  array<string, mixed>  $header
     * @param  array<string, mixed>  $payload
     */
    private function signJwt(array $header, array $payload, string $privateKey): string
    {
        $segments = [
            $this->base64UrlEncode(json_encode($header)),
            $this->base64UrlEncode(json_encode($payload)),
        ];

        $signingInput = implode('.', $segments);
        $signature = '';

        $success = openssl_sign(
            $signingInput,
            $signature,
            $privateKey,
            OPENSSL_ALGO_SHA256
        );

        if (! $success) {
            throw new \RuntimeException('Unable to sign FCM JWT assertion.');
        }

        $segments[] = $this->base64UrlEncode($signature);

        return implode('.', $segments);
    }

    private function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    private function handleErrorResponse(
        Device $device,
        \Illuminate\Http\Client\Response $response,
        string $event
    ): void {
        $user = $device->user;
        $statusCode = (string) ($response->json('error.status') ?? $response->status());

        Log::warning('push.notification.fcm_failed', [
            'user_id' => $user->id,
            'device_id' => $device->id,
            'event' => $event,
            'status' => $response->status(),
            'error' => $this->errorMessage($response),
        ]);

        if ($this->isUnregistered($response)) {
            $device->delete();

            Log::info('push.notification.fcm_token_removed', [
                'user_id' => $user->id,
                'device_id' => $device->id,
                'token' => $device->token,
                'reason' => $statusCode,
            ]);
        }
    }

    private function errorMessage(\Illuminate\Http\Client\Response $response): string
    {
        $body = $response->json('error', []);

        return (string) ($body['message'] ?? $body['status'] ?? $response->status());
    }

    private function isUnregistered(\Illuminate\Http\Client\Response $response): bool
    {
        return in_array(
            $response->json('error.status'),
            ['UNREGISTERED', 'INVALID_ARGUMENT'],
            true
        );
    }
}
