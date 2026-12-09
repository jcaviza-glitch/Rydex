<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\ViewErrorBag;

/**
 * Builds the id, error and aria attributes shared by the form field components.
 */
final class FieldState
{
    private const CONTROL = 'block w-full rounded-md border bg-surface-2 px-3 text-[15px] text-text placeholder:text-muted/70 transition-colors duration-150 focus:border-red/70 focus:outline-none focus:ring-2 focus:ring-red/25 disabled:opacity-60';

    public readonly string $id;

    public readonly ?string $error;

    /** Dot-notation key for old() and the error bag: new_customer[phone] → new_customer.phone */
    public readonly string $key;

    public function __construct(string $name, ?string $id, ?ViewErrorBag $errors, public readonly ?string $hint)
    {
        $this->id = $id ?? trim(str_replace(['[', ']', '.'], '-', $name), '-');
        $this->key = str_replace(['[', ']'], ['.', ''], $name);
        $this->error = $errors?->first($this->key) ?: null;
    }

    /**
     * @return array<string, string>
     */
    public function aria(): array
    {
        $describedBy = array_filter([
            $this->hint ? $this->id.'-hint' : null,
            $this->error ? $this->id.'-error' : null,
        ]);

        return array_filter([
            'aria-invalid' => $this->error ? 'true' : null,
            'aria-describedby' => $describedBy ? implode(' ', $describedBy) : null,
        ]);
    }

    public function controlClasses(): string
    {
        return self::CONTROL.' '.($this->error ? 'border-red' : 'border-line hover:border-muted/40');
    }
}
