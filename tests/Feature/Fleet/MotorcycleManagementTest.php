<?php

declare(strict_types=1);

namespace Tests\Feature\Fleet;

use App\Enums\MotorcycleStatus;
use App\Enums\MotorcycleType;
use App\Models\Motorcycle;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MotorcycleManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $staff;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->staff = User::factory()->staff()->create();
        $this->admin = User::factory()->admin()->create();
    }

    /**
     * @return array<string, mixed>
     */
    private function validData(array $overrides = []): array
    {
        return array_merge([
            'plate_number' => 'NAB 1234',
            'brand' => 'Honda',
            'model' => 'Click 125i',
            'year' => 2023,
            'type' => 'scooter',
            'color' => 'Pearl White',
            'engine_cc' => 125,
            'daily_rate' => '550.00',
            'notes' => 'New tyres, March.',
        ], $overrides);
    }

    // List

    public function test_guests_cannot_see_the_fleet(): void
    {
        $this->get(route('motorcycles.index'))->assertRedirect(route('login'));
    }

    public function test_staff_see_the_fleet_list(): void
    {
        Motorcycle::factory()->create(['plate_number' => 'NAB 1234', 'brand' => 'Honda', 'model' => 'Click 125i', 'daily_rate' => 550]);

        $this->actingAs($this->staff)
            ->get(route('motorcycles.index'))
            ->assertOk()
            ->assertSee('NAB 1234')
            ->assertSee('Honda Click 125i')
            ->assertSee('₱550.00')
            ->assertSee('Available');
    }

    public function test_fleet_list_can_be_searched_and_filtered(): void
    {
        Motorcycle::factory()->create(['plate_number' => 'NAB 1234', 'brand' => 'Honda', 'model' => 'Click 125i', 'type' => MotorcycleType::Scooter]);
        Motorcycle::factory()->create(['plate_number' => 'XYZ 9876', 'brand' => 'Suzuki', 'model' => 'Raider R150', 'type' => MotorcycleType::Underbone]);
        Motorcycle::factory()->retired()->create(['plate_number' => 'OLD 0001', 'brand' => 'Yamaha', 'model' => 'Mio i 125', 'type' => MotorcycleType::Scooter]);

        $this->actingAs($this->staff)->get(route('motorcycles.index', ['q' => 'raider']))
            ->assertSee('XYZ 9876')->assertDontSee('NAB 1234');

        $this->get(route('motorcycles.index', ['type' => 'scooter']))
            ->assertSee('NAB 1234')->assertSee('OLD 0001')->assertDontSee('XYZ 9876');

        $this->get(route('motorcycles.index', ['status' => 'retired']))
            ->assertSee('OLD 0001')->assertDontSee('NAB 1234');
    }

    public function test_bikes_out_with_customers_show_as_on_rent(): void
    {
        $out = Motorcycle::factory()->create(['plate_number' => 'OUT 0001']);
        Motorcycle::factory()->create(['plate_number' => 'IN 0001']);
        Reservation::factory()->ongoing()->for($out)->create(['start_date' => today()->subDay(), 'end_date' => today()->addDay()]);

        $this->actingAs($this->staff)->get(route('motorcycles.index'))->assertSee('On rent');

        $this->get(route('motorcycles.index', ['status' => 'on_rent']))
            ->assertSee('OUT 0001')->assertDontSee('IN 0001');

        $this->get(route('motorcycles.index', ['status' => 'available']))
            ->assertSee('IN 0001')->assertDontSee('OUT 0001');

        $this->get(route('motorcycles.show', $out))->assertSee('On rent');
    }

    public function test_fleet_list_is_paginated_by_twenty(): void
    {
        Motorcycle::factory()->count(25)->create();

        $response = $this->actingAs($this->staff)->get(route('motorcycles.index'));

        $this->assertCount(20, $response->viewData('motorcycles'));
        $this->assertSame(25, $response->viewData('motorcycles')->total());
    }

    public function test_empty_search_explains_there_are_no_matches(): void
    {
        Motorcycle::factory()->create();

        $this->actingAs($this->staff)
            ->get(route('motorcycles.index', ['q' => 'no-such-bike']))
            ->assertSee('No motorcycles match');
    }

    // Create

    public function test_staff_can_add_a_motorcycle_with_a_photo(): void
    {
        $response = $this->actingAs($this->staff)->post(route('motorcycles.store'), $this->validData([
            'plate_number' => '  nab   1234 ',
            'photo' => UploadedFile::fake()->image('click.png', 1200, 800),
        ]));

        $bike = Motorcycle::sole();
        $response->assertRedirect(route('motorcycles.show', $bike))
            ->assertSessionHas('success', 'NAB 1234 added to the fleet.');

        $this->assertSame('NAB 1234', $bike->plate_number);
        $this->assertSame(MotorcycleStatus::Available, $bike->status);
        $this->assertSame('550.00', $bike->daily_rate);
        $this->assertNotNull($bike->photo_path);
        Storage::disk('public')->assertExists($bike->photo_path);
    }

    public function test_required_fields_have_plain_messages(): void
    {
        $this->actingAs($this->staff)
            ->post(route('motorcycles.store'), [])
            ->assertSessionHasErrors([
                'plate_number' => 'Enter the plate number.',
                'brand' => 'Enter the brand.',
                'daily_rate' => 'Enter the daily rate.',
                'type' => 'Choose a type.',
            ]);
    }

    public function test_plate_number_must_be_unique_ignoring_case_and_spacing(): void
    {
        Motorcycle::factory()->create(['plate_number' => 'NAB 1234']);

        $this->actingAs($this->staff)
            ->post(route('motorcycles.store'), $this->validData(['plate_number' => 'nab  1234']))
            ->assertSessionHasErrors(['plate_number' => 'Another motorcycle already has plate NAB 1234.']);

        $this->assertSame(1, Motorcycle::count());
    }

    public function test_numbers_are_checked(): void
    {
        $this->actingAs($this->staff)
            ->post(route('motorcycles.store'), $this->validData(['daily_rate' => '0', 'engine_cc' => '20', 'year' => '1980']))
            ->assertSessionHasErrors(['daily_rate', 'engine_cc', 'year']);
    }

    public function test_photo_must_be_an_image(): void
    {
        $this->actingAs($this->staff)
            ->post(route('motorcycles.store'), $this->validData([
                'photo' => UploadedFile::fake()->create('papers.pdf', 100, 'application/pdf'),
            ]))
            ->assertSessionHasErrors(['photo' => 'The photo must be a JPG, PNG or WebP image.']);
    }

    // Show

    public function test_detail_page_shows_a_designed_placeholder_without_a_photo(): void
    {
        $bike = Motorcycle::factory()->create(['brand' => 'Yamaha', 'model' => 'NMAX 155']);

        $this->actingAs($this->staff)
            ->get(route('motorcycles.show', $bike))
            ->assertOk()
            ->assertSee('Yamaha NMAX 155')
            ->assertSee('No photo yet')
            ->assertDontSee('<img', false);
    }

    public function test_detail_page_shows_the_photo_when_there_is_one(): void
    {
        $bike = Motorcycle::factory()->create(['photo_path' => 'motorcycles/abc.jpg']);

        $this->actingAs($this->staff)
            ->get(route('motorcycles.show', $bike))
            ->assertSee('motorcycles/abc.jpg');
    }

    // Update

    public function test_staff_can_edit_details_but_not_the_daily_rate(): void
    {
        $bike = Motorcycle::factory()->create(['plate_number' => 'NAB 1234', 'daily_rate' => 550, 'color' => 'Pearl White']);

        $this->actingAs($this->staff)
            ->put(route('motorcycles.update', $bike), $this->validData(['color' => 'Matte Black', 'daily_rate' => '999.00']))
            ->assertRedirect(route('motorcycles.show', $bike));

        $bike->refresh();
        $this->assertSame('Matte Black', $bike->color);
        $this->assertSame('550.00', $bike->daily_rate);
    }

    public function test_staff_edit_form_shows_the_rate_as_read_only(): void
    {
        $bike = Motorcycle::factory()->create();

        $this->actingAs($this->staff)
            ->get(route('motorcycles.edit', $bike))
            ->assertOk()
            ->assertSee('Only admins can change the daily rate.')
            ->assertDontSee('name="daily_rate"', false);
    }

    public function test_admin_can_change_the_daily_rate(): void
    {
        $bike = Motorcycle::factory()->create(['plate_number' => 'NAB 1234', 'daily_rate' => 550]);

        $this->actingAs($this->admin)
            ->put(route('motorcycles.update', $bike), $this->validData(['daily_rate' => '600.00']));

        $this->assertSame('600.00', $bike->refresh()->daily_rate);
    }

    public function test_saving_without_changing_the_plate_passes_the_unique_check(): void
    {
        $bike = Motorcycle::factory()->create(['plate_number' => 'NAB 1234']);

        $this->actingAs($this->staff)
            ->put(route('motorcycles.update', $bike), $this->validData())
            ->assertSessionHasNoErrors();
    }

    public function test_replacing_the_photo_deletes_the_old_file(): void
    {
        $old = UploadedFile::fake()->image('old.png')->store('motorcycles', 'public');
        $bike = Motorcycle::factory()->create(['plate_number' => 'NAB 1234', 'photo_path' => $old]);

        $this->actingAs($this->staff)->put(route('motorcycles.update', $bike), $this->validData([
            'photo' => UploadedFile::fake()->image('new.png'),
        ]));

        $bike->refresh();
        Storage::disk('public')->assertMissing($old);
        Storage::disk('public')->assertExists($bike->photo_path);
    }

    public function test_photo_can_be_removed(): void
    {
        $old = UploadedFile::fake()->image('old.png')->store('motorcycles', 'public');
        $bike = Motorcycle::factory()->create(['plate_number' => 'NAB 1234', 'photo_path' => $old]);

        $this->actingAs($this->staff)->put(route('motorcycles.update', $bike), $this->validData(['remove_photo' => '1']));

        $this->assertNull($bike->refresh()->photo_path);
        Storage::disk('public')->assertMissing($old);
    }

    // Retire and reinstate

    public function test_staff_cannot_retire_a_motorcycle(): void
    {
        $bike = Motorcycle::factory()->create();

        $this->actingAs($this->staff)->post(route('motorcycles.retire', $bike))->assertForbidden();
        $this->assertSame(MotorcycleStatus::Available, $bike->refresh()->status);
    }

    public function test_admin_can_retire_and_reinstate_a_motorcycle(): void
    {
        $bike = Motorcycle::factory()->create(['plate_number' => 'NAB 1234']);

        $this->actingAs($this->admin)->post(route('motorcycles.retire', $bike))
            ->assertRedirect(route('motorcycles.show', $bike))
            ->assertSessionHas('success', 'NAB 1234 is retired and can no longer be booked.');
        $this->assertSame(MotorcycleStatus::Retired, $bike->refresh()->status);

        $this->post(route('motorcycles.reinstate', $bike))
            ->assertSessionHas('success', 'NAB 1234 is back in service.');
        $this->assertSame(MotorcycleStatus::Available, $bike->refresh()->status);
    }

    public function test_retiring_twice_explains_why_not(): void
    {
        $bike = Motorcycle::factory()->retired()->create(['plate_number' => 'NAB 1234']);

        $this->actingAs($this->admin)->post(route('motorcycles.retire', $bike))
            ->assertSessionHas('error', 'NAB 1234 is already retired.');
    }

    public function test_only_retired_motorcycles_can_be_reinstated(): void
    {
        $bike = Motorcycle::factory()->create(['plate_number' => 'NAB 1234']);

        $this->actingAs($this->admin)->post(route('motorcycles.reinstate', $bike))
            ->assertSessionHas('error', 'NAB 1234 is not retired.');
    }

    public function test_admin_actions_are_hidden_from_staff(): void
    {
        $bike = Motorcycle::factory()->create();

        $this->actingAs($this->staff)->get(route('motorcycles.show', $bike))
            ->assertDontSee(route('motorcycles.retire', $bike))
            ->assertDontSee('name="_method" value="DELETE"', false);

        $this->actingAs($this->admin)->get(route('motorcycles.show', $bike))
            ->assertSee(route('motorcycles.retire', $bike))
            ->assertSee('name="_method" value="DELETE"', false);
    }

    // Delete

    public function test_staff_cannot_delete_a_motorcycle(): void
    {
        $bike = Motorcycle::factory()->create();

        $this->actingAs($this->staff)->delete(route('motorcycles.destroy', $bike))->assertForbidden();
        $this->assertModelExists($bike);
    }

    public function test_admin_can_delete_a_motorcycle_without_history(): void
    {
        $photo = UploadedFile::fake()->image('bike.png')->store('motorcycles', 'public');
        $bike = Motorcycle::factory()->create(['plate_number' => 'NAB 1234', 'photo_path' => $photo]);

        $this->actingAs($this->admin)->delete(route('motorcycles.destroy', $bike))
            ->assertRedirect(route('motorcycles.index'))
            ->assertSessionHas('success', 'NAB 1234 was deleted.');

        $this->assertModelMissing($bike);
        Storage::disk('public')->assertMissing($photo);
    }
}
