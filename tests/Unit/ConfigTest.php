<?php

declare(strict_types=1);

namespace Tests\Unit;

use Tests\TestCase;

class ConfigTest extends TestCase
{
    public function test_app_uses_manila_timezone(): void
    {
        $this->assertSame('Asia/Manila', config('app.timezone'));
        $this->assertSame('Asia/Manila', now()->getTimezone()->getName());
    }

    public function test_rental_rules_are_configured(): void
    {
        $this->assertSame(30, config('rental.max_days'));
        $this->assertSame(1.0, config('rental.late_fee_multiplier'));
    }
}
