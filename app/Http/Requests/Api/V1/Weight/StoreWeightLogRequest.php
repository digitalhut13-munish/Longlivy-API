<?php

namespace App\Http\Requests\Api\V1\Weight;

use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreWeightLogRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'weight' => [
                'required',
                'numeric',
                'min:1',
                'max:700',
            ],

            'unit' => [
                'nullable',
                'in:kg,lb',
            ],

            'logged_at' => [
                'nullable',
                'date',
            ],

            'source' => [
                'nullable',
                'in:manual,health_platform,wearable',
            ],

            'external_id' => [
                'nullable',
                'string',
                'max:191',
            ],

            'notes' => [
                'nullable',
                'string',
                'max:1000',
            ],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $this->validateNotFuture($validator);
    }

    private function validateNotFuture(Validator $validator): void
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
