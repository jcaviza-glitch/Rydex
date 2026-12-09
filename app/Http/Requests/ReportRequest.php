<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Validator;

/**
 * Report date range: defaults to this month so far, at most one year so a printout stays manageable.
 */
class ReportRequest extends FormRequest
{
    public const MAX_DAYS = 366;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'report' => ['nullable', 'in:revenue,rentals'],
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
            'from.date' => 'Enter the start date as a date.',
            'to.date' => 'Enter the end date as a date.',
            'to.after_or_equal' => 'The end date must be on or after the start date.',
        ];
    }

    /**
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            if ($this->from()->diffInDays($this->to()) + 1 > self::MAX_DAYS) {
                $validator->errors()->add('to', 'Choose a range of one year or less.');
            }
        }];
    }

    public function report(): string
    {
        return $this->input('report') === 'rentals' ? 'rentals' : 'revenue';
    }

    public function from(): Carbon
    {
        return filled($this->input('from')) ? Carbon::parse($this->input('from'))->startOfDay() : today()->startOfMonth();
    }

    public function to(): Carbon
    {
        return filled($this->input('to')) ? Carbon::parse($this->input('to'))->startOfDay() : today();
    }
}
