<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\MotorcycleType;
use App\Models\Motorcycle;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Create and update a motorcycle. On update, the daily rate is only accepted from users allowed to change it.
 */
class MotorcycleRequest extends FormRequest
{
    public function authorize(): bool
    {
        $motorcycle = $this->motorcycle();

        return $motorcycle
            ? $this->user()->can('update', $motorcycle)
            : $this->user()->can('create', Motorcycle::class);
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('plate_number')) {
            $this->merge([
                'plate_number' => strtoupper(preg_replace('/\s+/', ' ', trim($this->string('plate_number')->toString()))),
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $rules = [
            'plate_number' => ['required', 'string', 'max:12', 'regex:/^[A-Z0-9][A-Z0-9 \-]*$/', Rule::unique('motorcycles')->ignore($this->motorcycle())],
            'brand' => ['required', 'string', 'max:50'],
            'model' => ['required', 'string', 'max:80'],
            'year' => ['required', 'integer', 'between:1990,'.(now()->year + 1)],
            'type' => ['required', Rule::enum(MotorcycleType::class)],
            'color' => ['required', 'string', 'max:30'],
            'engine_cc' => ['required', 'integer', 'between:50,2500'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'remove_photo' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];

        if ($this->canSetRate()) {
            $rules['daily_rate'] = ['required', 'numeric', 'decimal:0,2', 'min:1', 'max:99999999.99'];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'plate_number.required' => 'Enter the plate number.',
            'plate_number.regex' => 'Use only letters, numbers, spaces and dashes in the plate number.',
            'plate_number.unique' => 'Another motorcycle already has plate :input.',
            'brand.required' => 'Enter the brand.',
            'model.required' => 'Enter the model.',
            'year.required' => 'Enter the model year.',
            'year.between' => 'Enter a model year between 1990 and :max.',
            'type.required' => 'Choose a type.',
            'type.enum' => 'Choose a type from the list.',
            'color.required' => 'Enter the colour.',
            'engine_cc.required' => 'Enter the engine size in cc.',
            'engine_cc.between' => 'Enter an engine size between 50 and 2,500 cc.',
            'daily_rate.required' => 'Enter the daily rate.',
            'daily_rate.numeric' => 'Enter the daily rate as a number, e.g. 550.',
            'daily_rate.decimal' => 'Use at most two decimal places for the daily rate.',
            'daily_rate.min' => 'The daily rate must be at least ₱1.00.',
            'photo.image' => 'The photo must be a JPG, PNG or WebP image.',
            'photo.mimes' => 'The photo must be a JPG, PNG or WebP image.',
            'photo.max' => 'The photo must be 4 MB or smaller.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['engine_cc' => 'engine size', 'daily_rate' => 'daily rate'];
    }

    /**
     * Validated fields for the model (photo handled separately).
     *
     * @return array<string, mixed>
     */
    public function motorcycleData(): array
    {
        return collect($this->validated())->except(['photo', 'remove_photo'])->all();
    }

    public function canSetRate(): bool
    {
        $motorcycle = $this->motorcycle();

        return $motorcycle === null || $this->user()->can('updateRate', $motorcycle);
    }

    private function motorcycle(): ?Motorcycle
    {
        $motorcycle = $this->route('motorcycle');

        return $motorcycle instanceof Motorcycle ? $motorcycle : null;
    }
}
