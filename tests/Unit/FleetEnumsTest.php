<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Enums\LicenceStatus;
use App\Enums\MotorcycleStatus;
use App\Enums\MotorcycleType;
use PHPUnit\Framework\TestCase;

class FleetEnumsTest extends TestCase
{
    public function test_motorcycle_types_have_labels(): void
    {
        $this->assertSame(
            ['scooter' => 'Scooter', 'underbone' => 'Underbone', 'manual' => 'Manual', 'big_bike' => 'Big bike'],
            MotorcycleType::options(),
        );
    }

    public function test_motorcycle_statuses_have_labels_and_tones(): void
    {
        $this->assertSame('Available', MotorcycleStatus::Available->label());
        $this->assertSame('In maintenance', MotorcycleStatus::Maintenance->label());
        $this->assertSame('Retired', MotorcycleStatus::Retired->label());

        $this->assertSame('green', MotorcycleStatus::Available->tone());
        $this->assertSame('amber', MotorcycleStatus::Maintenance->tone());
        $this->assertSame('grey', MotorcycleStatus::Retired->tone());
    }

    public function test_licence_statuses_have_labels_and_tones(): void
    {
        $this->assertSame('Valid', LicenceStatus::Valid->label());
        $this->assertSame('Expiring soon', LicenceStatus::Expiring->label());
        $this->assertSame('Expired', LicenceStatus::Expired->label());
        $this->assertSame('red', LicenceStatus::Expired->tone());
    }
}
