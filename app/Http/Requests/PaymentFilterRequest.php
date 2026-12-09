<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\PaymentMethod;
use App\Models\Payment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PaymentFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('viewAny', Payment::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'method' => ['nullable', Rule::enum(PaymentMethod::class)],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'method.enum' => 'Choose a payment method from the list.',
            'from.date' => 'Enter the start date as a date.',
            'to.date' => 'Enter the end date as a date.',
            'to.after_or_equal' => 'The end date must be on or after the start date.',
        ];
    }

    /**
     * @return array{q?: string, method?: string, from?: string, to?: string}
     */
    public function filters(): array
    {
        return array_filter($this->safe()->only(['q', 'method', 'from', 'to']), fn ($value) => filled($value));
    }
}
