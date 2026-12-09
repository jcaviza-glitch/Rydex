<?php

declare(strict_types=1);

namespace Tests\Feature\Reservations;

use App\Enums\MotorcycleStatus;
use App\Models\Customer;
use App\Models\Motorcycle;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class HistoryProtectionTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Motorcycle $bike;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-04 10:00:00');
        $this->admin = User::factory()->admin()->create();
        $this->bike = Motorcycle::factory()->create(['plate_number' => 'NAB 1234']);
    }

    public function test_a_motorcycle_with_reservations_cannot_be_deleted(): void
    {
        Reservation::factory()->completed()->for($this->bike)->create(['start_date' => '2026-10-01', 'end_date' => '2026-10-02']);

        $this->actingAs($this->admin)
            ->from(route('motorcycles.show', $this->bike))
            ->delete(route('motorcycles.destroy', $this->bike))
            ->assertRedirect(route('motorcycles.show', $this->bike))
            ->assertSessionHas('error', 'NAB 1234 has bookings on record, so it cannot be deleted. Retire it instead.');

        $this->assertModelExists($this->bike);
    }

    public function test_a_customer_with_reservations_cannot_be_deleted(): void
    {
        $customer = Customer::factory()->create(['full_name' => 'Ana Reyes']);
        Reservation::factory()->cancelled()->for($customer)->create();

        $this->actingAs($this->admin)
            ->from(route('customers.show', $customer))
            ->delete(route('customers.destroy', $customer))
            ->assertSessionHas('error', 'Ana Reyes has bookings on record, so the customer cannot be deleted.');

        $this->assertModelExists($customer);
    }

    public function test_retiring_is_refused_while_upcoming_bookings_exist(): void
    {
        Reservation::factory()->pending()->for($this->bike)->create(['start_date' => '2026-12-10', 'end_date' => '2026-12-11']);
        Reservation::factory()->for($this->bike)->create(['start_date' => '2026-12-20', 'end_date' => '2026-12-21']);

        $this->actingAs($this->admin)
            ->post(route('motorcycles.retire', $this->bike))
            ->assertSessionHas('error', 'NAB 1234 has 2 upcoming bookings. Cancel them or move them to another motorcycle before retiring it.');

        $this->assertSame(MotorcycleStatus::Available, $this->bike->refresh()->status);
    }

    public function test_retiring_is_refused_while_on_rent(): void
    {
        $rental = Reservation::factory()->ongoing()->for($this->bike)->create(['start_date' => '2026-12-03', 'end_date' => '2026-12-05']);

        $this->actingAs($this->admin)
            ->post(route('motorcycles.retire', $this->bike))
            ->assertSessionHas('error', "NAB 1234 is out on rent ({$rental->code}). Record the return before retiring it.");
    }

    public function test_past_history_does_not_block_retiring(): void
    {
        Reservation::factory()->completed()->for($this->bike)->create(['start_date' => '2026-10-01', 'end_date' => '2026-10-02']);

        $this->actingAs($this->admin)->post(route('motorcycles.retire', $this->bike))->assertSessionHas('success');

        $this->assertSame(MotorcycleStatus::Retired, $this->bike->refresh()->status);
    }
}
