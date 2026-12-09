<?php

declare(strict_types=1);

namespace Tests\Feature\Maintenance;

use App\Enums\MotorcycleStatus;
use App\Exceptions\BusinessRuleException;
use App\Exceptions\MaintenanceException;
use App\Models\MaintenanceLog;
use App\Models\Motorcycle;
use App\Models\Reservation;
use App\Models\User;
use App\Services\MaintenanceService;
use App\Services\MotorcycleService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class MaintenanceServiceTest extends TestCase
{
    use RefreshDatabase;

    private MaintenanceService $maintenance;

    private User $staff;

    private Motorcycle $bike;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-04 10:00:00');
        $this->maintenance = app(MaintenanceService::class);
        $this->staff = User::factory()->create();
        $this->bike = Motorcycle::factory()->create(['plate_number' => 'NAB 1234']);
    }

    private function open(?string $startedOn = null): MaintenanceLog
    {
        return $this->maintenance->open($this->bike, 'Oil change and new brake pads', $this->staff, $startedOn ? Carbon::parse($startedOn) : null, '850');
    }

    private function assertRefused(callable $action, string $message): void
    {
        try {
            $action();
        } catch (MaintenanceException $e) {
            $this->assertSame($message, $e->getMessage());

            return;
        }

        $this->fail('Expected the action to be refused with: '.$message);
    }

    public function test_opening_a_log_puts_the_motorcycle_in_maintenance(): void
    {
        $log = $this->open();

        $this->assertTrue($log->isOpen());
        $this->assertSame('2026-12-04', $log->started_on->toDateString());
        $this->assertSame('850.00', $log->cost);
        $this->assertSame($this->staff->id, $log->created_by);
        $this->assertSame(MotorcycleStatus::Maintenance, $this->bike->refresh()->status);
    }

    public function test_maintenance_can_be_backdated_but_not_future_dated(): void
    {
        $this->assertSame('2026-12-02', $this->open('2026-12-02')->started_on->toDateString());

        $other = Motorcycle::factory()->create();
        $this->assertRefused(
            fn () => $this->maintenance->open($other, 'Tyres', $this->staff, Carbon::parse('2026-12-05')),
            'The start date cannot be in the future.',
        );
    }

    public function test_maintenance_is_refused_while_on_rent(): void
    {
        $rental = Reservation::factory()->ongoing()->for($this->bike)->create(['start_date' => '2026-12-03', 'end_date' => '2026-12-05']);

        $this->assertRefused(fn () => $this->open(), "NAB 1234 is out on rent ({$rental->code}). Record the return before starting maintenance.");
        $this->assertSame(MotorcycleStatus::Available, $this->bike->refresh()->status);
    }

    public function test_maintenance_is_refused_with_a_confirmed_pick_up_today(): void
    {
        $pickUp = Reservation::factory()->for($this->bike)->create(['start_date' => '2026-12-04', 'end_date' => '2026-12-06']);

        $this->assertRefused(fn () => $this->open(), "NAB 1234 has a pick-up today ({$pickUp->code}). Cancel or move that booking before starting maintenance.");
    }

    public function test_future_bookings_do_not_block_maintenance(): void
    {
        Reservation::factory()->for($this->bike)->create(['start_date' => '2026-12-10', 'end_date' => '2026-12-12']);

        $this->open();

        $this->assertSame(MotorcycleStatus::Maintenance, $this->bike->refresh()->status);
    }

    public function test_a_motorcycle_already_in_maintenance_or_retired_is_refused(): void
    {
        $this->open();
        $this->assertRefused(fn () => $this->open(), 'NAB 1234 is already in maintenance.');

        $retired = Motorcycle::factory()->retired()->create(['plate_number' => 'OLD 0001']);
        $this->assertRefused(
            fn () => $this->maintenance->open($retired, 'Tyres', $this->staff),
            'OLD 0001 is retired, so it cannot go into maintenance.',
        );
    }

    public function test_closing_the_log_makes_the_motorcycle_available_again(): void
    {
        $log = $this->open('2026-12-02');

        $this->maintenance->close($log, $this->staff, Carbon::parse('2026-12-04'), '1200');

        $log->refresh();
        $this->assertFalse($log->isOpen());
        $this->assertSame('2026-12-04', $log->completed_on->toDateString());
        $this->assertSame('1200.00', $log->cost);
        $this->assertSame(MotorcycleStatus::Available, $this->bike->refresh()->status);
    }

    public function test_closing_keeps_the_cost_when_none_is_given(): void
    {
        $log = $this->open();

        $this->maintenance->close($log, $this->staff);

        $this->assertSame('850.00', $log->refresh()->cost);
        $this->assertSame('2026-12-04', $log->completed_on->toDateString());
    }

    public function test_completion_date_rules(): void
    {
        $log = $this->open('2026-12-02');

        $this->assertRefused(
            fn () => $this->maintenance->close($log, $this->staff, Carbon::parse('2026-12-01')),
            'The completion date cannot be before the start date (2 Dec 2026).',
        );
        $this->assertRefused(
            fn () => $this->maintenance->close($log, $this->staff, Carbon::parse('2026-12-05')),
            'The completion date cannot be in the future.',
        );
    }

    public function test_a_closed_log_cannot_be_closed_again(): void
    {
        $log = $this->open();
        $this->maintenance->close($log, $this->staff);

        $this->assertRefused(fn () => $this->maintenance->close($log->refresh(), $this->staff), 'This maintenance log is already closed.');
    }

    public function test_a_motorcycle_in_maintenance_cannot_be_retired_until_the_log_is_closed(): void
    {
        $this->open();

        $this->expectException(BusinessRuleException::class);
        $this->expectExceptionMessage('NAB 1234 is in maintenance. Close the maintenance log before retiring it.');

        app(MotorcycleService::class)->retire($this->bike);
    }

    public function test_cost_cannot_be_negative(): void
    {
        $this->assertRefused(
            fn () => $this->maintenance->open($this->bike, 'Tyres', $this->staff, null, '-1'),
            'The cost cannot be negative.',
        );
    }
}
