<?php

namespace App\Http\Requests\Api\V1\BodyFat;

use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreBodyFatLogRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'percentage' => [
                'required',
                'numeric',
                'min:2.0',
                'max:70.0',
            ],
            'logged_at' => [
                'nullable',
                'date',
            ],
            'method' => [
                'nullable',
                'string',
                'in:visual_estimate,scale,caliper,dexa,other',
            ],
            'source' => [
                'nullable',
                'string',
                'in:manual,health_platform,wearable',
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
