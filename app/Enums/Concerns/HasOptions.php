<?php

declare(strict_types=1);

namespace App\Enums\Concerns;

trait HasOptions
{
    /**
     * Value => label pairs for select fields.
     *
     * @return array<string, string>
     */
    public static function options(): array
    {
        $options = [];

        foreach (self::cases() as $case) {
            $options[$case->value] = $case->label();
        }

        return $options;
    }
}
