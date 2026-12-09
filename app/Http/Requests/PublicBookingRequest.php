<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Support\PhoneNumber;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;

/**
 * The public booking form. Messages speak to the customer ("your licence"), not to staff.
 */
class PublicBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(CustomerRequest::normalize($this->all()));
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'start_date' => ['required', 'date', 'after_or_equal:today'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'full_name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'regex:'.PhoneNumber::PATTERN],
            'email' => ['nullable', 'email', 'max:120'],
            'license_number' => ['required', 'string', 'max:20', 'regex:/^[A-Z0-9][A-Z0-9\-]*$/'],
            'license_expiry' => ['required', 'date', 'after_or_equal:today', 'after_or_equal:end_date'],
            // Honeypot: hidden from people, filled in by bots.
            'website' => ['prohibited'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'start_date.required' => 'Choose your pick-up date.',
            'start_date.date' => 'Choose your pick-up date.',
            'start_date.after_or_equal' => 'The pick-up date cannot be in the past.',
            'end_date.required' => 'Choose your return date.',
            'end_date.date' => 'Choose your return date.',
            'end_date.after_or_equal' => 'Choose a return date on or after the pick-up date.',
            'full_name.required' => 'Enter your full name.',
            'phone.required' => 'Enter your mobile number.',
            'phone.regex' => 'Enter a Philippine mobile number, e.g. 0917 123 4567.',
            'email.email' => 'Enter a valid email address, or leave it blank.',
            'license_number.required' => 'Enter your driver\'s licence number.',
            'license_number.regex' => 'Use only letters, numbers and dashes in the licence number.',
            'license_expiry.required' => 'Enter your licence expiry date.',
            'license_expiry.date' => 'Enter your licence expiry date.',
            'license_expiry.after_or_equal' => $this->licenceMessage(),
            'website.prohibited' => 'Your request could not be sent. Please try again.',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function customerData(): array
    {
        return [
            'full_name' => $this->validated('full_name'),
            'phone' => $this->validated('phone'),
            'email' => $this->validated('email'),
            'license_number' => $this->validated('license_number'),
            'license_expiry' => $this->validated('license_expiry'),
        ];
    }

    public function startDate(): Carbon
    {
        return Carbon::parse($this->validated('start_date'));
    }

    public function endDate(): Carbon
    {
        return Carbon::parse($this->validated('end_date'));
    }

    /**
     * Expired already, or expiring before the return date: each gets its own explanation.
     */
    private function licenceMessage(): string
    {
        $expiry = strtotime((string) $this->input('license_expiry')) ?: null;

        return $expiry !== null && $expiry < today()->getTimestamp()
            ? 'Your licence has expired. A valid licence is needed to rent.'
            : 'Your licence expires before the return date. Choose earlier dates or renew your licence first.';
    }
}
