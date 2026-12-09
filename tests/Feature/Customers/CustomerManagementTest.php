<?php

declare(strict_types=1);

namespace Tests\Feature\Customers;

use App\Models\Customer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class CustomerManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $staff;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-04 10:00:00');
        $this->staff = User::factory()->staff()->create();
    }

    /**
     * @return array<string, mixed>
     */
    private function validData(array $overrides = []): array
    {
        return array_merge([
            'full_name' => 'Ana Reyes',
            'phone' => '0917 123 4567',
            'email' => 'ana@example.test',
            'address' => '12 Mabini St., Poblacion',
            'license_number' => 'N01-23-456789',
            'license_expiry' => '2029-06-30',
            'notes' => null,
        ], $overrides);
    }

    // List

    public function test_guests_cannot_see_customers(): void
    {
        $this->get(route('customers.index'))->assertRedirect(route('login'));
    }

    public function test_staff_see_the_customer_list(): void
    {
        Customer::factory()->create([
            'full_name' => 'Ana Reyes',
            'phone' => '09171234567',
            'license_number' => 'N01-23-456789',
            'license_expiry' => '2026-12-01',
        ]);

        $this->actingAs($this->staff)
            ->get(route('customers.index'))
            ->assertOk()
            ->assertSee('Ana Reyes')
            ->assertSee('0917 123 4567')
            ->assertSee('N01-23-456789')
            ->assertSee('Expired');
    }

    public function test_customers_can_be_searched_and_filtered_by_licence_status(): void
    {
        Customer::factory()->create(['full_name' => 'Ana Reyes', 'phone' => '09171234567', 'license_expiry' => '2029-01-01']);
        Customer::factory()->create(['full_name' => 'Benjie Cruz', 'phone' => '09998887777', 'license_expiry' => '2026-11-01']);

        $this->actingAs($this->staff)->get(route('customers.index', ['q' => '0999 888']))
            ->assertSee('Benjie Cruz')->assertDontSee('Ana Reyes');

        $this->get(route('customers.index', ['licence' => 'expired']))
            ->assertSee('Benjie Cruz')->assertDontSee('Ana Reyes');
    }

    public function test_customer_list_is_paginated_by_twenty(): void
    {
        Customer::factory()->count(23)->create();

        $response = $this->actingAs($this->staff)->get(route('customers.index'));

        $this->assertCount(20, $response->viewData('customers'));
    }

    // Create

    public function test_staff_can_add_a_customer(): void
    {
        $response = $this->actingAs($this->staff)->post(route('customers.store'), $this->validData([
            'phone' => '+63 917-123-4567',
            'license_number' => ' n01-23-456789 ',
        ]));

        $customer = Customer::sole();
        $response->assertRedirect(route('customers.show', $customer))
            ->assertSessionHas('success', 'Ana Reyes added.');

        $this->assertSame('09171234567', $customer->phone);
        $this->assertSame('N01-23-456789', $customer->license_number);
        $this->assertSame('2029-06-30', $customer->license_expiry->toDateString());
    }

    public function test_required_fields_have_plain_messages(): void
    {
        $this->actingAs($this->staff)
            ->post(route('customers.store'), [])
            ->assertSessionHasErrors([
                'full_name' => 'Enter the customer\'s full name.',
                'phone' => 'Enter a mobile number.',
                'license_number' => 'Enter the driver\'s licence number.',
                'license_expiry' => 'Enter the licence expiry date.',
            ]);
    }

    public function test_phone_must_be_a_philippine_mobile_number(): void
    {
        $this->actingAs($this->staff)
            ->post(route('customers.store'), $this->validData(['phone' => '12345']))
            ->assertSessionHasErrors(['phone' => 'Enter a Philippine mobile number, e.g. 0917 123 4567.']);
    }

    public function test_email_is_optional_but_must_be_valid(): void
    {
        $this->actingAs($this->staff)
            ->post(route('customers.store'), $this->validData(['email' => 'not-an-email']))
            ->assertSessionHasErrors(['email' => 'Enter a valid email address, or leave it blank.']);

        $this->post(route('customers.store'), $this->validData(['email' => '']))
            ->assertSessionHasNoErrors();
    }

    public function test_licence_number_must_be_unique_ignoring_case(): void
    {
        Customer::factory()->create(['license_number' => 'N01-23-456789']);

        $this->actingAs($this->staff)
            ->post(route('customers.store'), $this->validData(['license_number' => 'n01-23-456789']))
            ->assertSessionHasErrors(['license_number' => 'Another customer already has licence N01-23-456789.']);
    }

    public function test_a_customer_with_an_expired_licence_can_be_recorded(): void
    {
        $this->actingAs($this->staff)
            ->post(route('customers.store'), $this->validData(['license_expiry' => '2026-10-01']))
            ->assertSessionHasNoErrors();

        $this->assertSame(1, Customer::count());
    }

    // Show

    public function test_detail_page_shows_licence_status(): void
    {
        $valid = Customer::factory()->create(['license_expiry' => '2028-03-15']);
        $expiring = Customer::factory()->create(['license_expiry' => '2026-12-14']);
        $expired = Customer::factory()->create(['license_expiry' => '2026-11-20']);

        $this->actingAs($this->staff)->get(route('customers.show', $valid))
            ->assertOk()->assertSee('Valid')->assertSee('15 Mar 2028');

        $this->get(route('customers.show', $expiring))
            ->assertSee('Expiring soon')->assertSee('Expires in 10 days');

        $this->get(route('customers.show', $expired))
            ->assertSee('Expired')->assertSee('This licence expired on 20 Nov 2026');
    }

    // Update and delete

    public function test_staff_can_update_a_customer(): void
    {
        $customer = Customer::factory()->create(['license_number' => 'N01-23-456789']);

        $this->actingAs($this->staff)
            ->put(route('customers.update', $customer), $this->validData(['address' => '45 Rizal Ave.']))
            ->assertRedirect(route('customers.show', $customer))
            ->assertSessionHasNoErrors();

        $this->assertSame('45 Rizal Ave.', $customer->refresh()->address);
    }

    public function test_staff_can_delete_a_customer_without_history(): void
    {
        $customer = Customer::factory()->create(['full_name' => 'Ana Reyes']);

        $this->actingAs($this->staff)
            ->delete(route('customers.destroy', $customer))
            ->assertRedirect(route('customers.index'))
            ->assertSessionHas('success', 'Ana Reyes was deleted.');

        $this->assertModelMissing($customer);
    }
}
