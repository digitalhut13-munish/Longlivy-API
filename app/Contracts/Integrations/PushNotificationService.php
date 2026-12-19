<?php

namespace App\Contracts\Integrations;

use App\Models\Device;
use App\Models\User;

/**
 * @param  array<string, mixed>  $data
 * @return array{
 *     sent: bool,
 *     message_id: string|null,
 *     error: string|null,
 *     unregistered: bool,
 * }
 */
interface PushNotificationService
{
    /**
     * Deliver a device push notification for an enabled event, fanning
     * out to every registered device of the user.
     *
     * In-app delivery always happens through the database notification
     * channel; this contract only covers the device push hop.
     */
    public function send(User $user, string $event, array $data = []): void;

    /**
     * Deliver a push to a single device. Returns the per-device result
     * so callers can log deliveries and clean up dead tokens.
     */
    public function sendToDevice(Device $device, string $event, array $data = []): array;

    /**
     * Whether a real push transport is configured for this environment.
     */
    public function configured(): bool;
}
