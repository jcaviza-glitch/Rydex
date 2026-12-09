<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;

class CompleteMaintenanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('maintenanceLog'));
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'completed_on' => ['nullable', 'date', 'before_or_equal:today'],
            'cost' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:99999999.99'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'completed_on.date' => 'Enter the completion date as a date.',
            'completed_on.before_or_equal' => 'The completion date cannot be in the future.',
            'cost.numeric' => 'Enter the cost as a number, e.g. 850.',
            'cost.min' => 'The cost cannot be negative.',
            'cost.decimal' => 'Use at most two decimal places for the cost.',
        ];
    }

    public function completedOn(): ?Carbon
    {
        return filled($this->validated('completed_on')) ? Carbon::parse($this->validated('completed_on')) : null;
    }
}
