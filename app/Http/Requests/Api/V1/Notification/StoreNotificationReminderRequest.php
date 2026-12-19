<?php

namespace App\Http\Requests\Api\V1\Notification;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreNotificationReminderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    public function rules(): array
    {
        return [
            'reminder_type' => [
                'required',
                'string',
                Rule::in([
                    'weight_reminder',
                    'activity_reminder',
                    'fasting_begins',
                    'fasting_ends',
                ]),
            ],

            'time' => [
                'required',
                'string',
                'regex:/^([01]\d|2[0-3]):[0-5]\d$/',
            ],

            'days_of_week' => [
                'sometimes',
                'array',
                'min:1',
            ],

            'days_of_week.*' => [
                'integer',
                'between:0,6',
            ],

            'enabled' => [
                'sometimes',
                'boolean',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'reminder_type.required' => 'Reminder type is required.',
            'reminder_type.in' => 'Reminder type must be one of: weight_reminder, activity_reminder, fasting_begins, fasting_ends.',
            'time.required' => 'Reminder time is required.',
            'time.regex' => 'Reminder time must be in HH:MM format.',
            'days_of_week.required' => 'Days of week are required.',
            'days_of_week.array' => 'Days of week must be an array.',
            'days_of_week.min' => 'At least one day of week is required.',
            'days_of_week.*.between' => 'Each day of week must be between 0 (Sunday) and 6 (Saturday).',
            'enabled.boolean' => 'Enabled must be true or false.',
        ];
    }
}
