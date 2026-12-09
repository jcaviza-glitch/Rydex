<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\Customer;
use App\Support\PhoneNumber;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Customer details. The rules, messages and clean-up are also used for the "new customer" part of the booking form.
 */
class CustomerRequest extends FormRequest
{
    public function authorize(): bool
    {
        $customer = $this->customer();

        return $customer
            ? $this->user()->can('update', $customer)
            : $this->user()->can('create', Customer::class);
    }

    protected function prepareForValidation(): void
    {
        $this->merge(self::normalize($this->all()));
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return self::fieldRules($this->customer());
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return self::fieldMessages();
    }

    /**
     * Tidy what people type: one space in names, PH mobiles as 09XXXXXXXXX, licence numbers in capitals.
     *
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public static function normalize(array $input): array
    {
        $clean = fn (string $key) => is_string($input[$key] ?? null) ? trim($input[$key]) : null;

        return array_filter([
            'full_name' => filled($clean('full_name')) ? preg_replace('/\s+/', ' ', $clean('full_name')) : null,
            'phone' => filled($clean('phone')) ? PhoneNumber::normalize($clean('phone')) : null,
            'license_number' => filled($clean('license_number')) ? strtoupper($clean('license_number')) : null,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public static function fieldRules(?Customer $ignore = null): array
    {
        return [
            'full_name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'regex:'.PhoneNumber::PATTERN],
            'email' => ['nullable', 'email', 'max:120'],
            'address' => ['required', 'string', 'max:255'],
            'license_number' => ['required', 'string', 'max:20', 'regex:/^[A-Z0-9][A-Z0-9\-]*$/', Rule::unique('customers', 'license_number')->ignore($ignore)],
            'license_expiry' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function fieldMessages(): array
    {
        return [
            'full_name.required' => 'Enter the customer\'s full name.',
            'phone.required' => 'Enter a mobile number.',
            'phone.regex' => 'Enter a Philippine mobile number, e.g. 0917 123 4567.',
            'email.email' => 'Enter a valid email address, or leave it blank.',
            'address.required' => 'Enter the customer\'s address.',
            'license_number.required' => 'Enter the driver\'s licence number.',
            'license_number.regex' => 'Use only letters, numbers and dashes in the licence number.',
            'license_number.unique' => 'Another customer already has licence :input.',
            'license_expiry.required' => 'Enter the licence expiry date.',
            'license_expiry.date' => 'Enter the licence expiry as a date.',
        ];
    }

    private function customer(): ?Customer
    {
        $customer = $this->route('customer');

        return $customer instanceof Customer ? $customer : null;
    }
}
