<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\Customer;
use App\Models\Reservation;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;

/**
 * New reservation or walk-in rental. Shapes and required fields only; the booking rules run in ReservationService.
 */
class StoreReservationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Reservation::class);
    }

    protected function prepareForValidation(): void
    {
        if ($this->input('customer_mode') === 'new' && is_array($this->input('new_customer'))) {
            $this->merge([
                'new_customer' => array_merge($this->input('new_customer'), CustomerRequest::normalize($this->input('new_customer'))),
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $rules = [
            'walk_in' => ['nullable', 'boolean'],
            'customer_mode' => ['required', 'in:existing,new'],
            'customer_id' => ['exclude_unless:customer_mode,existing', 'required', 'integer', 'exists:customers,id'],
            'motorcycle_id' => ['required', 'integer', 'exists:motorcycles,id'],
            'start_date' => ['exclude_if:walk_in,1', 'required', 'date'],
            'end_date' => ['required', 'date'],
            'odometer_out' => ['exclude_unless:walk_in,1', 'required', 'integer', 'min:0', 'max:9999999'],
        ];

        foreach (CustomerRequest::fieldRules() as $field => $fieldRules) {
            $rules["new_customer.{$field}"] = ['exclude_unless:customer_mode,new', ...$fieldRules];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $messages = [
            'customer_mode.required' => 'Choose an existing customer or add a new one.',
            'customer_id.required' => 'Choose a customer.',
            'customer_id.exists' => 'Choose a customer from the list.',
            'motorcycle_id.required' => 'Choose a motorcycle.',
            'motorcycle_id.exists' => 'Choose a motorcycle from the list.',
            'start_date.required' => 'Choose the start date.',
            'start_date.date' => 'Enter the start date as a date.',
            'end_date.required' => 'Choose the return date.',
            'end_date.date' => 'Enter the return date as a date.',
            'odometer_out.required' => 'Enter the odometer reading.',
            'odometer_out.integer' => 'Enter the odometer reading in whole kilometres.',
            'odometer_out.min' => 'The odometer reading cannot be negative.',
        ];

        foreach (CustomerRequest::fieldMessages() as $key => $message) {
            $messages["new_customer.{$key}"] = $message;
        }

        return $messages;
    }

    public function isWalkIn(): bool
    {
        return $this->boolean('walk_in');
    }

    /**
     * @return Customer|array<string, mixed>
     */
    public function customerInput(): Customer|array
    {
        return $this->validated('customer_mode') === 'existing'
            ? Customer::findOrFail($this->validated('customer_id'))
            : $this->validated('new_customer');
    }

    public function startDate(): Carbon
    {
        return Carbon::parse($this->validated('start_date'));
    }

    public function endDate(): Carbon
    {
        return Carbon::parse($this->validated('end_date'));
    }
}
