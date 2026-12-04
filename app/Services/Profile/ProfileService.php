<?php

namespace App\Services\Profile;

use App\Events\ProfileUpdated;
use App\Models\User;
use App\Models\UserProfile;

class ProfileService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function update(User $user, array $data): UserProfile
    {
        $profile = $user->profile;

        if ($profile === null) {
            $nameParts = explode(' ', trim((string) $user->name), 2);

            $profile = new UserProfile([
                'user_id' => $user->id,
                'first_name' => $data['first_name']
                    ?? ($nameParts[0] !== '' ? $nameParts[0] : 'user'),
                'last_name' => $data['last_name']
                    ?? ($nameParts[1] ?? ''),
            ]);
        }

        $data = $this->applyShippingAddress($data);

        $profile->fill($data);
        $profile->save();

        $user->setRelation('profile', $profile);

        ProfileUpdated::dispatch($user);

        return $profile;
    }

    public function timezoneFor(User $user): string
    {
        return $user->profile?->timezone() ?? 'UTC';
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function applyShippingAddress(array $data): array
    {
        if (! array_key_exists('shipping_address', $data)) {
            return $data;
        }

        $address = $data['shipping_address'];

        unset($data['shipping_address']);

        if ($address === null) {
            $data['street'] = null;
            $data['house_number'] = null;
            $data['postal_code'] = null;
            $data['city'] = null;
            $data['country'] = null;
            $data['address'] = null;

            return $data;
        }

        $data['street'] = $address['street'];
        $data['house_number'] = $address['house_number'];
        $data['postal_code'] = $address['postal_code'];
        $data['city'] = $address['city'];
        $data['country'] = strtoupper($address['country'] ?? 'DE');
        $data['address'] = $this->formatAddress($data);

        return $data;
    }

    /**
     * @param  array<string, mixed>  $address
     */
    private function formatAddress(array $address): string
    {
        return trim(implode(', ', array_filter([
            trim(($address['street'] ?? '').' '.($address['house_number'] ?? '')),
            trim(($address['postal_code'] ?? '').' '.($address['city'] ?? '')),
            $address['country'] ?? null,
        ])));
    }
}
