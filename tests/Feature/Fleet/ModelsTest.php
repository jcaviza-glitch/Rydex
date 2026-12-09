<?php

declare(strict_types=1);

namespace Tests\Feature\Fleet;

use App\Enums\LicenceStatus;
use App\Enums\MotorcycleStatus;
use App\Enums\MotorcycleType;
use App\Models\Customer;
use App\Models\Motorcycle;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ModelsTest extends TestCase
{
    use RefreshDatabase;

    public function test_motorcycle_casts_enums_and_money(): void
    {
        $bike = Motorcycle::factory()->create([
            'type' => MotorcycleType::Scooter,
            'daily_rate' => 650,
        ])->fresh();

        $this->assertSame(MotorcycleType::Scooter, $bike->type);
        $this->assertSame(MotorcycleStatus::Available, $bike->status);
        $this->assertSame('650.00', $bike->daily_rate);
    }

    public function test_plate_numbers_are_unique(): void
    {
        Motorcycle::factory()->create(['plate_number' => 'NAB 1234']);

        $this->expectException(UniqueConstraintViolationException::class);
        Motorcycle::factory()->create(['plate_number' => 'NAB 1234']);
    }

    public function test_licence_numbers_are_unique(): void
    {
        Customer::factory()->create(['license_number' => 'N01-23-456789']);

        $this->expectException(UniqueConstraintViolationException::class);
        Customer::factory()->create(['license_number' => 'N01-23-456789']);
    }

    public function test_licence_status_boundaries(): void
    {
        Carbon::setTestNow('2026-12-04 10:00:00');

        $status = fn (string $expiry) => Customer::factory()->make(['license_expiry' => $expiry])->licenceStatus();

        $this->assertSame(LicenceStatus::Expired, $status('2026-12-03'));
        $this->assertSame(LicenceStatus::Expiring, $status('2026-12-04'), 'expires today: still valid today, but expiring');
        $this->assertSame(LicenceStatus::Expiring, $status('2027-01-03'), 'exactly 30 days away');
        $this->assertSame(LicenceStatus::Valid, $status('2027-01-04'), '31 days away');
    }

    public function test_motorcycle_scopes_search_and_filter(): void
    {
        $click = Motorcycle::factory()->create(['plate_number' => 'NAB 1234', 'brand' => 'Honda', 'model' => 'Click 125i', 'type' => MotorcycleType::Scooter]);
        $raider = Motorcycle::factory()->create(['plate_number' => 'XYZ 9876', 'brand' => 'Suzuki', 'model' => 'Raider R150', 'type' => MotorcycleType::Underbone]);
        $retired = Motorcycle::factory()->retired()->create(['brand' => 'Yamaha', 'model' => 'Mio i 125', 'type' => MotorcycleType::Scooter]);

        $this->assertEquals([$click->id], Motorcycle::search('nab')->pluck('id')->all());
        $this->assertEquals([$raider->id], Motorcycle::search('suzuki')->pluck('id')->all());
        $this->assertEquals([$raider->id], Motorcycle::search('raider')->pluck('id')->all());
        $this->assertEqualsCanonicalizing([$click->id, $retired->id], Motorcycle::ofType('scooter')->pluck('id')->all());
        $this->assertEquals([$retired->id], Motorcycle::withStatus('retired')->pluck('id')->all());
        $this->assertCount(3, Motorcycle::search(null)->ofType(null)->withStatus(null)->get());
    }

    public function test_customer_scopes_search_by_name_phone_and_licence(): void
    {
        $ana = Customer::factory()->create(['full_name' => 'Ana Reyes', 'phone' => '09171234567', 'license_number' => 'N01-23-456789']);
        $ben = Customer::factory()->create(['full_name' => 'Benjie Cruz', 'phone' => '09998887777', 'license_number' => 'D12-34-000001']);

        $this->assertEquals([$ana->id], Customer::search('reyes')->pluck('id')->all());
        $this->assertEquals([$ben->id], Customer::search('0999 888')->pluck('id')->all(), 'spaces in a phone search are ignored');
        $this->assertEquals([$ben->id], Customer::search('d12-34')->pluck('id')->all());
    }

    public function test_customer_scope_filters_by_licence_status(): void
    {
        Carbon::setTestNow('2026-12-04 10:00:00');

        $expired = Customer::factory()->create(['license_expiry' => '2026-11-30']);
        $expiring = Customer::factory()->create(['license_expiry' => '2026-12-20']);
        $valid = Customer::factory()->create(['license_expiry' => '2028-05-01']);

        $this->assertEquals([$expired->id], Customer::licence('expired')->pluck('id')->all());
        $this->assertEquals([$expiring->id], Customer::licence('expiring')->pluck('id')->all());
        $this->assertEquals([$valid->id], Customer::licence('valid')->pluck('id')->all());
    }
}
