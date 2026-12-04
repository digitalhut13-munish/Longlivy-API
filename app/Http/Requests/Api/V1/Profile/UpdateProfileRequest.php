<?php

namespace App\Http\Requests\Api\V1\Profile;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'first_name' => [
                'sometimes',
                'string',
                'max:100',
            ],

            'last_name' => [
                'sometimes',
                'string',
                'max:100',
            ],

            'date_of_birth' => [
                'sometimes',
                'nullable',
                'date',
            ],

            'gender' => [
                'sometimes',
                'nullable',
                'string',
                'in:female,male,diverse',
            ],

            'height' => [
                'sometimes',
                'nullable',
                'numeric',
                'min:1',
            ],

            'height_unit' => [
                'sometimes',
                'nullable',
                'in:cm,in',
            ],

            'current_weight' => [
                'sometimes',
                'nullable',
                'numeric',
                'min:1',
            ],

            'weight_unit' => [
                'sometimes',
                'nullable',
                'in:kg,lb',
            ],

            'body_fat_percentage' => [
                'sometimes',
                'nullable',
                'numeric',
                'min:1',
                'max:80',
            ],

            'address' => [
                'sometimes',
                'nullable',
                'string',
                'max:1000',
            ],

            'shipping_address' => [
                'sometimes',
                'nullable',
                'array',
            ],

            'shipping_address.street' => [
                'required_with:shipping_address',
                'string',
                'max:120',
            ],

            'shipping_address.house_number' => [
                'required_with:shipping_address',
                'string',
                'max:10',
            ],

            'shipping_address.postal_code' => [
                'required_with:shipping_address',
                'string',
                'max:10',
            ],

            'shipping_address.city' => [
                'required_with:shipping_address',
                'string',
                'max:80',
            ],

            'shipping_address.country' => [
                'nullable',
                'string',
                'size:2',
            ],

            'onboarding_completed_at' => [
                'sometimes',
                'nullable',
                'date',
            ],

            'timezone' => [
                'sometimes',
                'string',
                'max:64',
                'timezone',
            ],

            'activity_level' => [
                'sometimes',
                'string',
                'in:sedentary,light,moderate,high,very_high',
            ],

            'goal' => [
                'sometimes',
                'nullable',
                'string',
                'in:weight_loss,maintenance,general_wellness,muscle_gain',
            ],

            'weight_change_pace_kg_per_week' => [
                'sometimes',
                'nullable',
                'numeric',
                'min:0.1',
                'max:1.0',
            ],

            'training_frequency' => [
                'sometimes',
                'nullable',
                'integer',
                'min:0',
                'max:14',
            ],

            'training_volume' => [
                'sometimes',
                'nullable',
                'string',
                'in:low,moderate,high',
            ],

            'preferred_fasting_method' => [
                'sometimes',
                'nullable',
                'string',
                'max:50',
            ],

            'micronutrient_focus' => [
                'sometimes',
                'nullable',
                'array',
                'max:50',
            ],

            'micronutrient_focus.*' => [
                'string',
                'max:50',
            ],

            'avatar_id' => [
                'sometimes',
                'nullable',
                'string',
                'max:191',
            ],

            'language' => [
                'sometimes',
                'nullable',
                'string',
                'in:en,de',
            ],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $address = $this->input('shipping_address');

            if (! is_array($address)) {
                return;
            }

            $country = strtoupper((string) ($address['country'] ?? 'DE'));
            $postalCode = (string) ($address['postal_code'] ?? '');

            if (! $this->postalCodeMatches($country, $postalCode)) {
                $validator->errors()->add(
                    'shipping_address.postal_code',
                    'The postal code is not valid for the selected country.'
                );
            }
        });
    }

    private function postalCodeMatches(string $country, string $postalCode): bool
    {
        $pattern = match ($country) {
            'DE', 'FR', 'IT', 'ES' => '/^\d{5}$/',
            'AT', 'CH', 'BE' => '/^\d{4}$/',
            'NL' => '/^\d{4}\s?[A-Z]{2}$/i',
            'PL' => '/^\d{2}-\d{3}$/',
            'GB' => '/^[A-Z]{1,2}\d[A-Z\d]?\s?\d[A-Z]{2}$/i',
            'US' => '/^\d{5}(-\d{4})?$/',
            default => '/^[A-Z0-9]{3,10}$/i',
        };

        return preg_match($pattern, $postalCode) === 1;
    }
}
