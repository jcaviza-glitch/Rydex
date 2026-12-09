<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\PaymentMethod;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GiveRefundRequest extends FormRequest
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
            'amount' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:99999999.99'],
            'method' => ['required', Rule::enum(PaymentMethod::class)],
            'reference' => ['nullable', 'string', 'max:60'],
            'reason' => ['required', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'amount.required' => 'Enter the amount refunded.',
            'amount.numeric' => 'Enter the amount as a number, e.g. 500.',
            'amount.decimal' => 'Use at most two decimal places for the amount.',
            'amount.min' => 'Enter an amount greater than ₱0.00.',
            'method.required' => 'Choose how the money was returned.',
            'method.enum' => 'Choose how the money was returned.',
            'reference.max' => 'Keep the reference under 60 characters.',
            'reason.required' => 'Give a reason for the refund.',
            'reason.max' => 'Keep the reason under 500 characters.',
        ];
    }

    public function paymentMethod(): PaymentMethod
    {
        return PaymentMethod::from($this->validated('method'));
    }
}
