<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // A stand-in admin-only page until the real ones exist (staff accounts arrive in M6).
        Route::middleware(['web', 'auth', 'active', 'role:admin'])
            ->get('/admin/_admin-only', fn () => 'admin area');
    }

    public function test_guests_are_redirected_to_login_from_staff_pages(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }

    public function test_active_staff_can_open_the_dashboard(): void
    {
        $this->actingAs(User::factory()->staff()->create())
            ->get(route('dashboard'))
            ->assertOk();
    }

    public function test_deactivated_user_is_signed_out_on_their_next_request(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get(route('dashboard'))->assertOk();

        $user->update(['is_active' => false]);

        $this->get(route('dashboard'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('error', 'Your account has been deactivated. Ask an admin if you need access again.');

        $this->assertGuest();
    }

    public function test_staff_get_forbidden_on_admin_routes(): void
    {
        $this->actingAs(User::factory()->staff()->create())
            ->get('/admin/_admin-only')
            ->assertForbidden();
    }

    public function test_admins_can_open_admin_routes(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get('/admin/_admin-only')
            ->assertOk()
            ->assertSee('admin area');
    }

    public function test_guests_are_redirected_from_admin_routes(): void
    {
        $this->get('/admin/_admin-only')->assertRedirect(route('login'));
    }
}
