<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ReturnReservationRequest extends FormRequest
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
        return [
            'odometer_in' => ['required', 'integer', 'min:0', 'max:9999999'],
            'damage_fee' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:99999999.99'],
            'return_condition' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'odometer_in.required' => 'Enter the odometer reading.',
            'odometer_in.integer' => 'Enter the odometer reading in whole kilometres.',
            'odometer_in.min' => 'The odometer reading cannot be negative.',
            'damage_fee.numeric' => 'Enter the damage fee as a number, e.g. 500.',
            'damage_fee.min' => 'The damage fee cannot be negative.',
            'damage_fee.decimal' => 'Use at most two decimal places for the damage fee.',
        ];
    }
}
