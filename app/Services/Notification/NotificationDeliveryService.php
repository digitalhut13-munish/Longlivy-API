<?php

namespace App\Services\Notification;

use App\Contracts\Integrations\PushNotificationService;
use App\Models\Device;
use App\Models\NotificationDelivery;
use App\Models\User;
use Carbon\Carbon;

/**
 * Handles delivery logging, idempotency and retry semantics for push
 * notifications (§7 of the notification backend requirements).
 *
 * Each logical occurrence gets a deterministic occurrence_id. A
 * per-device occurrence_id suffix ("{base}:{device_id}") lets every
 * device log its own delivery while the user still receives exactly one
 * notification per physical device.
 */
class NotificationDeliveryService
{
    public function __construct(
        private readonly PushNotificationService $push
    ) {
    }

    /**
     * Deliver a push to every device of the user.
     *
     * @param  array<string, mixed>  $fcmData
     * @return array<int, array<string, mixed>>
     */
    public function deliver(
        User $user,
        string $eventType,
        string $routeKey,
        ?string $entityType,
        ?int $entityId,
        string $baseOccurrenceId,
        array $fcmData,
        ?Carbon $expiresAt = null
    ): array {
        $settings = $this->settings($user);
        $masterEnabled = (bool) ($settings[NotificationService::MASTER_KEY] ?? true);
        $typeEnabled = (bool) ($settings[$eventType] ?? false);
        $now = now();

        $results = [];

        foreach ($user->devices as $device) {
            $results[] = $this->deliverToDevice(
                $user,
                $device,
                $eventType,
                $routeKey,
                $entityType,
                $entityId,
                $baseOccurrenceId . ':' . $device->id,
                $fcmData,
                $masterEnabled,
                $typeEnabled,
                $expiresAt,
                $now
            );
        }

        return $results;
    }

    /**
     * @param  array<string, mixed>  $fcmData
     * @return array<string, mixed>
     */
    private function deliverToDevice(
        User $user,
        Device $device,
        string $eventType,
        string $routeKey,
        ?string $entityType,
        ?int $entityId,
        string $occurrenceId,
        array $fcmData,
        bool $masterEnabled,
        bool $typeEnabled,
        ?Carbon $expiresAt,
        Carbon $now
    ): array {
        // Idempotency: an occurrence already logged means this send was
        // already processed (retried/duplicated job run). Skip it.
        $existing = NotificationDelivery::where('occurrence_id', $occurrenceId)->first();

        if ($existing !== null) {
            return [
                'device_id' => $device->id,
                'occurrence_id' => $occurrenceId,
                'status' => NotificationDelivery::STATUS_SKIPPED_DUPLICATE,
                'skipped' => true,
            ];
        }

        // Master switch or per-type disabled: log but do not send.
        if (! $masterEnabled || ! $typeEnabled) {
            $this->log(
                $user, $device, $eventType, $routeKey, $entityType, $entityId,
                $occurrenceId, $fcmData,
                NotificationDelivery::STATUS_SKIPPED_DISABLED,
            );

            return [
                'device_id' => $device->id,
                'occurrence_id' => $occurrenceId,
                'status' => NotificationDelivery::STATUS_SKIPPED_DISABLED,
                'skipped' => true,
            ];
        }

        // Expired occurrence: do not send a confusing late notification.
        if ($expiresAt !== null && $now->after($expiresAt)) {
            $this->log(
                $user, $device, $eventType, $routeKey, $entityType, $entityId,
                $occurrenceId, $fcmData,
                NotificationDelivery::STATUS_SKIPPED_EXPIRED,
            );

            return [
                'device_id' => $device->id,
                'occurrence_id' => $occurrenceId,
                'status' => NotificationDelivery::STATUS_SKIPPED_EXPIRED,
                'skipped' => true,
            ];
        }

        $result = $this->push->sendToDevice($device, $eventType, $fcmData);

        $status = $result['sent']
            ? NotificationDelivery::STATUS_SENT
            : NotificationDelivery::STATUS_FAILED;

        $this->log(
            $user, $device, $eventType, $routeKey, $entityType, $entityId,
            $occurrenceId, $fcmData,
            $status,
            $result['message_id'] ?? null,
            $result['error'] ?? null,
        );

        // Invalid/unregistered token: remove so it is never retried.
        if ($result['unregistered'] === true) {
            $device->delete();
        }

        return [
            'device_id' => $device->id,
            'occurrence_id' => $occurrenceId,
            'status' => $status,
            'skipped' => false,
        ];
    }

    /**
     * @param  array<string, mixed>  $fcmData
     * @return NotificationDelivery
     */
    private function log(
        User $user,
        Device $device,
        string $eventType,
        string $routeKey,
        ?string $entityType,
        ?int $entityId,
        string $occurrenceId,
        array $fcmData,
        string $status,
        ?string $fcmMessageId = null,
        ?string $error = null
    ): NotificationDelivery {
        return NotificationDelivery::create([
            'user_id' => $user->id,
            'device_id' => $device->id,
            'event_type' => $eventType,
            'occurrence_id' => $occurrenceId,
            'route_key' => $routeKey,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'status' => $status,
            'fcm_message_id' => $fcmMessageId,
            'error' => $error,
        ]);
    }

    private function settings(User $user): array
    {
        return $user->notificationSettings()
            ->pluck('enabled', 'event')
            ->map(fn ($enabled) => (bool) $enabled)
            ->all();
    }
}
