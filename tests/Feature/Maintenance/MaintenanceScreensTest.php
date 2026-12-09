<?php

declare(strict_types=1);

namespace Tests\Feature\Maintenance;

use App\Enums\MotorcycleStatus;
use App\Models\MaintenanceLog;
use App\Models\Motorcycle;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class MaintenanceScreensTest extends TestCase
{
    use RefreshDatabase;

    private User $staff;

    private Motorcycle $bike;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-04 10:00:00');
        $this->staff = User::factory()->create(['name' => 'Paolo Santos']);
        $this->bike = Motorcycle::factory()->create(['plate_number' => 'NAB 1234', 'brand' => 'Honda', 'model' => 'Click 125i']);
    }

    public function test_staff_start_maintenance_from_the_motorcycle_page(): void
    {
        Reservation::factory()->for($this->bike)->create(['start_date' => '2026-12-10', 'end_date' => '2026-12-11']);

        $this->actingAs($this->staff)
            ->get(route('motorcycles.show', $this->bike))
            ->assertSee('Start maintenance');

        $this->post(route('maintenance.store', $this->bike), [
            'description' => 'Oil change and new brake pads',
            'started_on' => '2026-12-04',
            'cost' => '850',
        ])
            ->assertRedirect(route('motorcycles.show', $this->bike))
            ->assertSessionHas('success', 'NAB 1234 is in maintenance. It has 1 upcoming booking, which cannot be checked out until the work is done.');

        $this->assertSame(MotorcycleStatus::Maintenance, $this->bike->refresh()->status);
        $this->get(route('motorcycles.show', $this->bike))
            ->assertSee('Oil change and new brake pads')
            ->assertSee('Mark as done')
            ->assertDontSee('Book this motorcycle');
    }

    public function test_start_maintenance_is_validated(): void
    {
        $this->actingAs($this->staff)
            ->post(route('maintenance.store', $this->bike), ['description' => '', 'started_on' => '2026-12-09', 'cost' => '-5'])
            ->assertSessionHasErrors([
                'description' => 'Describe the work, e.g. oil change and new brake pads.',
                'started_on' => 'The start date cannot be in the future.',
                'cost' => 'The cost cannot be negative.',
            ]);
    }

    public function test_a_refused_start_explains_why(): void
    {
        $rental = Reservation::factory()->ongoing()->for($this->bike)->create(['start_date' => '2026-12-03', 'end_date' => '2026-12-05']);

        $this->actingAs($this->staff)
            ->post(route('maintenance.store', $this->bike), ['description' => 'Tyres'])
            ->assertSessionHas('error', "NAB 1234 is out on rent ({$rental->code}). Record the return before starting maintenance.");
    }

    public function test_staff_mark_maintenance_as_done(): void
    {
        $this->bike->update(['status' => MotorcycleStatus::Maintenance]);
        $log = MaintenanceLog::factory()->for($this->bike)->create(['started_on' => '2026-12-02', 'cost' => 850]);

        $this->actingAs($this->staff)
            ->post(route('maintenance.complete', $log), ['completed_on' => '2026-12-04', 'cost' => '1200'])
            ->assertRedirect(route('motorcycles.show', $this->bike))
            ->assertSessionHas('success', 'NAB 1234 is back in service.');

        $this->assertSame(MotorcycleStatus::Available, $this->bike->refresh()->status);
        $this->assertSame('1200.00', $log->refresh()->cost);
    }

    public function test_motorcycle_page_lists_maintenance_history(): void
    {
        MaintenanceLog::factory()->for($this->bike)->completed()->create([
            'description' => 'Replaced rear tyre', 'started_on' => '2026-10-01', 'completed_on' => '2026-10-02', 'cost' => 1800,
        ]);

        $this->actingAs($this->staff)
            ->get(route('motorcycles.show', $this->bike))
            ->assertSee('Maintenance')
            ->assertSee('Replaced rear tyre')
            ->assertSee('₱1,800.00');
    }

    public function test_maintenance_list_shows_open_and_completed_work(): void
    {
        $this->bike->update(['status' => MotorcycleStatus::Maintenance]);
        MaintenanceLog::factory()->for($this->bike)->create(['description' => 'Engine noise check', 'started_on' => '2026-12-01', 'cost' => 0]);
        MaintenanceLog::factory()->completed()->create(['description' => 'Chain and sprocket', 'cost' => 2400]);

        $this->actingAs($this->staff);

        $this->get(route('maintenance.index'))
            ->assertOk()
            ->assertSee('Engine noise check')
            ->assertSee('Chain and sprocket')
            ->assertSee('₱2,400.00');

        $this->get(route('maintenance.index', ['status' => 'open']))
            ->assertSee('Engine noise check')
            ->assertSee('3 days')
            ->assertDontSee('Chain and sprocket');

        $this->get(route('maintenance.index', ['status' => 'completed']))
            ->assertDontSee('Engine noise check');

        $this->get(route('maintenance.index', ['q' => 'nab']))
            ->assertSee('Engine noise check')
            ->assertDontSee('Chain and sprocket');
    }

    public function test_open_work_comes_first_then_the_newest(): void
    {
        MaintenanceLog::factory()->completed()->create(['description' => 'Older tyre job', 'started_on' => '2026-10-01', 'completed_on' => '2026-10-02']);
        MaintenanceLog::factory()->completed()->create(['description' => 'Recent oil change', 'started_on' => '2026-11-28', 'completed_on' => '2026-11-28']);
        MaintenanceLog::factory()->create(['description' => 'Brake job in progress', 'started_on' => '2026-11-01']);

        $this->actingAs($this->staff)
            ->get(route('maintenance.index'))
            ->assertSeeInOrder(['Brake job in progress', 'Recent oil change', 'Older tyre job']);
    }

    public function test_guests_cannot_see_maintenance(): void
    {
        $this->get(route('maintenance.index'))->assertRedirect(route('login'));
    }
}
