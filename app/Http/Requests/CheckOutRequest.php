<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CheckOutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('reservation'));
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return ['odometer_out' => ['required', 'integer', 'min:0', 'max:9999999']];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'odometer_out.required' => 'Enter the odometer reading.',
            'odometer_out.integer' => 'Enter the odometer reading in whole kilometres.',
            'odometer_out.min' => 'The odometer reading cannot be negative.',
        ];
    }
}
