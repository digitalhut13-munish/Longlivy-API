<?php

namespace App\Http\Requests\Api\V1\Weight;

use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateWeightLogRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'weight' => [
                'sometimes',
                'numeric',
                'min:1',
                'max:700',
            ],

            'unit' => [
                'sometimes',
                'in:kg,lb',
            ],

            'logged_at' => [
                'sometimes',
                'date',
            ],

            'notes' => [
                'sometimes',
                'nullable',
                'string',
                'max:1000',
            ],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if ($this->input('logged_at') === null) {
                return;
            }

            if (Carbon::parse($this->input('logged_at'))
                ->greaterThan(now()->addMinutes(5))) {
                $validator->errors()->add(
                    'logged_at',
                    'The logged_at field cannot be in the future.'
                );
            }
        });
    }
}
