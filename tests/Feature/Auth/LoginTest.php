<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_is_shown_to_guests(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Sign in')
            ->assertSee(config('app.name'));
    }

    public function test_there_is_no_public_registration(): void
    {
        $this->get('/register')->assertNotFound();
    }

    public function test_staff_can_sign_in_with_valid_credentials(): void
    {
        $user = User::factory()->create(['email' => 'ana@example.test']);

        $this->post(route('login'), ['email' => 'ana@example.test', 'password' => 'password'])
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_email_is_matched_case_insensitively(): void
    {
        User::factory()->create(['email' => 'ana@example.test']);

        $this->post(route('login'), ['email' => 'ANA@example.test', 'password' => 'password'])
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticated();
    }

    public function test_wrong_password_is_refused(): void
    {
        User::factory()->create(['email' => 'ana@example.test']);

        $this->from(route('login'))
            ->post(route('login'), ['email' => 'ana@example.test', 'password' => 'wrong-password'])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors(['email' => 'That email and password do not match an active staff account.'])
            ->assertSessionHasInput('email', 'ana@example.test');

        $this->assertGuest();
    }

    public function test_email_and_password_are_required(): void
    {
        $this->post(route('login'), [])
            ->assertSessionHasErrors(['email', 'password']);
    }

    public function test_deactivated_staff_cannot_sign_in(): void
    {
        User::factory()->inactive()->create(['email' => 'old@example.test']);

        $this->post(route('login'), ['email' => 'old@example.test', 'password' => 'password'])
            ->assertSessionHasErrors(['email' => 'That email and password do not match an active staff account.']);

        $this->assertGuest();
    }

    public function test_sign_in_is_throttled_after_five_failed_attempts(): void
    {
        User::factory()->create(['email' => 'ana@example.test']);

        foreach (range(1, 5) as $attempt) {
            $this->post(route('login'), ['email' => 'ana@example.test', 'password' => 'wrong-password']);
        }

        $response = $this->post(route('login'), ['email' => 'ana@example.test', 'password' => 'password']);

        $response->assertSessionHasErrors('email');
        $this->assertStringStartsWith('Too many sign-in attempts.', session('errors')->first('email'));
        $this->assertGuest();
    }

    public function test_signed_in_staff_are_sent_from_the_login_page_to_the_dashboard(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('login'))
            ->assertRedirect(route('dashboard'));
    }

    public function test_staff_can_sign_out(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('logout'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }
}
