<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\MotorcycleStatus;
use App\Enums\ReservationStatus;
use App\Models\Customer;
use App\Models\Motorcycle;
use App\Models\Reservation;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Runs the key steps of DEMO.md against the seeded shop, so the walkthrough stays true.
 */
class DemoWalkthroughTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-04 10:00:00');
        $this->seed(DatabaseSeeder::class);
        $this->admin = User::where('email', 'admin@rydex.test')->sole();
        $this->actingAs($this->admin);
    }

    private function rentalOf(string $customer, ?ReservationStatus $status = null): Reservation
    {
        return Reservation::whereRelation('customer', 'full_name', $customer)
            ->when($status, fn ($q) => $q->where('status', $status))
            ->orderByDesc('start_date')
            ->firstOrFail();
    }

    public function test_step_2_check_out_with_payments(): void
    {
        $danica = $this->rentalOf('Danica Flores', ReservationStatus::Confirmed);
        $this->assertSame('2400.00', $danica->total_amount);
        $this->assertSame(1600.0, $danica->balance());

        $this->post(route('reservations.payments.store', $danica), ['amount' => '5000', 'method' => 'cash'])
            ->assertSessionHas('error', '₱5,000.00 is more than the balance of ₱1,600.00.');

        $this->post(route('reservations.payments.store', $danica), ['amount' => '1600', 'method' => 'cash']);
        $this->post(route('reservations.check-out', $danica), ['odometer_out' => '9500'])
            ->assertSessionHas('success');
        $this->assertSame(ReservationStatus::Ongoing, $danica->refresh()->status);
    }

    public function test_step_3_licence_blocks_then_allows_check_out(): void
    {
        $hannah = $this->rentalOf('Hannah Lim', ReservationStatus::Confirmed);

        $this->get(route('reservations.show', $hannah))->assertSee('Check-out will be refused');
        $this->post(route('reservations.check-out', $hannah), ['odometer_out' => '100'])
            ->assertSessionHas('error');

        $hannah->customer->update(['license_expiry' => today()->addYear()]);
        $this->post(route('reservations.check-out', $hannah), ['odometer_out' => '100'])
            ->assertSessionHas('success');
    }

    public function test_step_4_returns(): void
    {
        $benjamin = $this->rentalOf('Benjamin Tan', ReservationStatus::Ongoing);
        $this->post(route('reservations.return', $benjamin), ['odometer_in' => $benjamin->odometer_out + 120])
            ->assertSessionHas('success', 'NCK 3307 is back. Total due: ₱2,200.00.');
        $this->assertSame(1200.0, $benjamin->refresh()->balance());

        $carlo = $this->rentalOf('Carlo Mendoza', ReservationStatus::Ongoing);
        $this->get(route('reservations.show', $carlo))->assertSee('Late fee if returned today (2 days)');
        $this->post(route('reservations.return', $carlo), ['odometer_in' => $carlo->odometer_out + 300, 'damage_fee' => '300', 'return_condition' => 'Scratched mirror']);
        $carlo->refresh();
        $this->assertSame('3450.00', $carlo->total_amount);
        $this->assertSame(1200.0, $carlo->balance());
    }

    public function test_step_5_and_6_no_show_and_pending_queue(): void
    {
        $isidro = $this->rentalOf('Isidro Navarro', ReservationStatus::Confirmed);
        $this->assertTrue($isidro->start_date->isYesterday());
        $this->post(route('reservations.no-show', $isidro))->assertSessionHas('success');

        $marco = $this->rentalOf('Marco Domingo', ReservationStatus::Pending);
        $this->assertSame('2100.00', $marco->total_amount);
        $this->post(route('reservations.confirm', $marco), ['from_list' => '1'])->assertSessionHas('success');
        $this->assertSame(3, Reservation::where('status', ReservationStatus::Pending)->count());
    }

    public function test_step_9_refund_with_a_kept_fee(): void
    {
        $lorraine = $this->rentalOf('Lorraine Gonzales', ReservationStatus::Confirmed);
        $this->post(route('reservations.cancel', $lorraine), ['cancelled_reason' => 'Changed plans']);
        $this->post(route('reservations.refunds.store', $lorraine), ['amount' => '700', 'method' => 'card', 'reason' => 'Cancellation fee of ₱300 kept'])
            ->assertSessionHas('success');
        $this->post(route('reservations.refunds.store', $lorraine), ['amount' => '500', 'method' => 'card', 'reason' => 'More'])
            ->assertSessionHas('error', '₱500.00 is more than the ₱300.00 paid and not yet refunded.');

        $this->get(route('reservations.show', $this->rentalOf('Tristan Rivera')))->assertSee('Refunded in full');
    }

    public function test_steps_10_and_11_maintenance_and_fleet_rules(): void
    {
        $mio = Motorcycle::where('plate_number', 'MIO 3390')->sole();
        $this->post(route('maintenance.complete', $mio->maintenanceLogs()->open()->sole()), ['cost' => '1350'])
            ->assertSessionHas('success', 'MIO 3390 is back in service.');
        $this->assertSame(MotorcycleStatus::Available, $mio->refresh()->status);

        $nck = Motorcycle::where('plate_number', 'NCK 2148')->sole();
        $this->post(route('maintenance.store', $nck), ['description' => 'Tyres'])
            ->assertSessionHas('error');

        $aerox = Motorcycle::where('plate_number', 'AEX 7719')->sole();
        $this->post(route('motorcycles.retire', $aerox))
            ->assertSessionHas('error', 'AEX 7719 has 1 upcoming booking. Cancel them or move them to another motorcycle before retiring it.');
    }

    public function test_step_12_and_15_licences_and_public_fleet(): void
    {
        $this->get(route('customers.index', ['licence' => 'expired']))
            ->assertSee('Francesca Aquino')->assertSee('Nicole Pascual')->assertSee('Ysabel Mercado');

        $response = $this->get(route('home'));
        $this->assertSame(12, $response->viewData('motorcycles')->total());
        $response->assertDontSee('TMX 125 Alpha')->assertDontSee('Mio i 125');
    }

    public function test_step_14_staff_permissions(): void
    {
        $this->actingAs(User::where('email', 'staff@rydex.test')->sole());

        $this->get(route('staff.index'))->assertForbidden();
        $this->get(route('motorcycles.edit', Motorcycle::first()))->assertSee('Only admins can change the daily rate.');
        $this->assertSame(30, Customer::count());
    }
}
