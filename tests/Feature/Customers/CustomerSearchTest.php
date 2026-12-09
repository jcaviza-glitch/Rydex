<?php

declare(strict_types=1);

namespace Tests\Feature\Customers;

use App\Models\Customer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class CustomerSearchTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-04 10:00:00');
    }

    public function test_guests_cannot_search_customers(): void
    {
        $this->getJson(route('customers.search', ['q' => 'ana']))->assertUnauthorized();
    }

    public function test_search_returns_matching_customers_for_the_picker(): void
    {
        Customer::factory()->create([
            'full_name' => 'Ana Reyes', 'phone' => '09171234567', 'license_number' => 'N01-23-456789', 'license_expiry' => '2026-12-20',
        ]);
        Customer::factory()->create(['full_name' => 'Benjie Cruz']);

        $this->actingAs(User::factory()->create())
            ->getJson(route('customers.search', ['q' => 'reyes']))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Ana Reyes')
            ->assertJsonPath('data.0.phone', '0917 123 4567')
            ->assertJsonPath('data.0.licence', 'N01-23-456789')
            ->assertJsonPath('data.0.expiry', '2026-12-20')
            ->assertJsonPath('data.0.licenceStatus', 'Expiring soon');
    }

    public function test_search_by_phone_ignores_spaces(): void
    {
        Customer::factory()->create(['full_name' => 'Ana Reyes', 'phone' => '09171234567']);

        $this->actingAs(User::factory()->create())
            ->getJson(route('customers.search', ['q' => '0917 123']))
            ->assertJsonPath('data.0.name', 'Ana Reyes');
    }

    public function test_search_returns_at_most_ten_results(): void
    {
        Customer::factory()->count(15)->create(['full_name' => 'Santos Family Member']);

        $this->actingAs(User::factory()->create())
            ->getJson(route('customers.search', ['q' => 'santos']))
            ->assertJsonCount(10, 'data');
    }

    public function test_booking_form_does_not_load_every_customer(): void
    {
        Customer::factory()->create(['full_name' => 'Ana Reyes']);
        $chosen = Customer::factory()->create(['full_name' => 'Benjie Cruz']);

        $this->actingAs(User::factory()->create())
            ->get(route('reservations.create', ['customer' => $chosen->id]))
            ->assertOk()
            ->assertSee('Benjie Cruz')
            ->assertDontSee('Ana Reyes');
    }
}
