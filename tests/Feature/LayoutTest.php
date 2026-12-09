<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LayoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_home_is_open_to_everyone(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee(config('app.name'))
            ->assertSee('How it works')
            ->assertSee(route('login'));
    }

    public function test_dashboard_renders_inside_the_admin_shell(): void
    {
        $user = User::factory()->staff()->create(['name' => 'Ana Reyes']);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Ana Reyes')
            ->assertSee('Staff')
            ->assertSee('aria-current="page"', false)
            ->assertSee('action="'.route('logout').'"', false)
            ->assertSee('Open menu');
    }

    public function test_an_empty_shop_shows_zeros_and_plain_empty_messages(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('₱0.00')
            ->assertSee('No pick-ups today.')
            ->assertSee('No rentals are late.')
            ->assertSee('No rentals yet this year.');
    }

    public function test_admin_section_of_the_nav_is_only_shown_to_admins(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get(route('dashboard'))
            ->assertSee('Staff accounts');

        $this->actingAs(User::factory()->staff()->create())
            ->get(route('dashboard'))
            ->assertDontSee('Staff accounts');
    }

    public function test_the_nav_has_no_dead_links(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get(route('dashboard'))
            ->assertDontSee('aria-disabled="true"', false)
            ->assertDontSee('href="#"', false)
            ->assertSee(route('reports.index'))
            ->assertSee(route('staff.index'));
    }
}
