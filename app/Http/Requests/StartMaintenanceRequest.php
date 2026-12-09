<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\MaintenanceLog;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;

class StartMaintenanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', MaintenanceLog::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'description' => ['required', 'string', 'max:1000'],
            'started_on' => ['nullable', 'date', 'before_or_equal:today'],
            'cost' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:99999999.99'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'description.required' => 'Describe the work, e.g. oil change and new brake pads.',
            'description.max' => 'Keep the description under 1,000 characters.',
            'started_on.date' => 'Enter the start date as a date.',
            'started_on.before_or_equal' => 'The start date cannot be in the future.',
            'cost.numeric' => 'Enter the cost as a number, e.g. 850.',
            'cost.min' => 'The cost cannot be negative.',
            'cost.decimal' => 'Use at most two decimal places for the cost.',
        ];
    }

    public function startedOn(): ?Carbon
    {
        return filled($this->validated('started_on')) ? Carbon::parse($this->validated('started_on')) : null;
    }
}
