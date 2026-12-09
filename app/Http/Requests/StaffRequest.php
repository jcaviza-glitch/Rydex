<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Create or edit a staff account. A password is set on create only; later changes use SetPasswordRequest.
 * Access is limited to admins by the route middleware.
 */
class StaffRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->isAdmin();
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('email')) {
            $this->merge(['email' => Str::lower(trim($this->string('email')->toString()))]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $rules = [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:120', Rule::unique('users', 'email')->ignore($this->staffMember())],
            'role' => ['required', Rule::enum(UserRole::class)],
        ];

        if ($this->staffMember() === null) {
            $rules['password'] = ['required', 'confirmed', Password::min(8)];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Enter the person\'s name.',
            'email.required' => 'Enter an email address. It is used to sign in.',
            'email.email' => 'Enter a valid email address.',
            'email.unique' => 'Another account already uses this email.',
            'role.required' => 'Choose a role.',
            'role.enum' => 'Choose a role.',
            'password.required' => 'Set a password of at least 8 characters.',
            'password.confirmed' => 'The two passwords do not match.',
            'password.min' => 'The password must be at least 8 characters.',
        ];
    }

    private function staffMember(): ?User
    {
        $user = $this->route('user');

        return $user instanceof User ? $user : null;
    }
}
