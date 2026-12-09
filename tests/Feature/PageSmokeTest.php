<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\MaintenanceLog;
use App\Models\Motorcycle;
use App\Models\Payment;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Every page renders for an admin with realistic data present. Catches broken views that feature tests
 * aimed at behaviour might not open.
 */
class PageSmokeTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_staff_page_renders(): void
    {
        Carbon::setTestNow('2026-12-04 10:00:00');

        $admin = User::factory()->admin()->create();
        $staff = User::factory()->staff()->create();
        $bike = Motorcycle::factory()->create();
        $customer = Customer::factory()->create();
        $reservation = Reservation::factory()->for($bike)->for($customer)->ongoing()->create(['start_date' => '2026-12-03', 'end_date' => '2026-12-05']);
        Payment::factory()->for($reservation)->create();
        MaintenanceLog::factory()->completed()->for($bike)->create(['started_on' => '2026-10-01']);

        $pages = [
            route('dashboard'),
            route('motorcycles.index'), route('motorcycles.create'), route('motorcycles.show', $bike), route('motorcycles.edit', $bike),
            route('customers.index'), route('customers.create'), route('customers.show', $customer), route('customers.edit', $customer),
            route('reservations.index'), route('reservations.create'), route('reservations.create', ['walk_in' => 1]), route('reservations.show', $reservation),
            route('payments.index'), route('payments.index', ['type' => 'refunds']),
            route('maintenance.index'),
            route('reports.index'), route('reports.index', ['report' => 'rentals']),
            route('staff.index'), route('staff.create'), route('staff.edit', $staff), route('staff.edit', $admin),
        ];

        $this->actingAs($admin);

        foreach ($pages as $page) {
            $this->get($page)->assertOk();
        }
    }

    public function test_every_public_page_renders(): void
    {
        $bike = Motorcycle::factory()->create();

        $this->get(route('home'))->assertOk();
        $this->get(route('fleet.show', $bike))->assertOk();
        $this->get(route('login'))->assertOk();
    }
}
