<?php

declare(strict_types=1);

namespace Tests\Feature\Staff;

use App\Enums\UserRole;
use App\Exceptions\BusinessRuleException;
use App\Models\User;
use App\Services\StaffService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class StaffAccountsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create(['name' => 'Marisol Dizon', 'email' => 'marisol@rydex.test']);
    }

    // Access

    public function test_only_admins_manage_staff_accounts(): void
    {
        $this->get(route('staff.index'))->assertRedirect(route('login'));

        $this->actingAs(User::factory()->staff()->create())
            ->get(route('staff.index'))
            ->assertForbidden();

        $this->actingAs($this->admin)
            ->get(route('staff.index'))
            ->assertOk()
            ->assertSee('Marisol Dizon')
            ->assertSee('Admin');
    }

    public function test_create_and_edit_pages_render(): void
    {
        $staff = User::factory()->staff()->create(['name' => 'Paolo Santos']);

        $this->actingAs($this->admin);

        $this->get(route('staff.create'))->assertOk()->assertSee('Create account');
        $this->get(route('staff.edit', $staff))
            ->assertOk()
            ->assertSee('Paolo Santos')
            ->assertSee('name="role"', false)
            ->assertSee('Deactivate');
    }

    public function test_admins_editing_themselves_cannot_change_their_role_or_deactivate(): void
    {
        $this->actingAs($this->admin)
            ->get(route('staff.edit', $this->admin))
            ->assertOk()
            ->assertSee('Another admin must change your role.')
            ->assertDontSee(route('staff.deactivate', $this->admin));
    }

    // Create

    public function test_admin_creates_a_staff_account_that_can_sign_in(): void
    {
        $this->actingAs($this->admin)
            ->post(route('staff.store'), [
                'name' => 'Paolo Santos',
                'email' => 'Paolo@Rydex.test',
                'role' => 'staff',
                'password' => 'counter-2026',
                'password_confirmation' => 'counter-2026',
            ])
            ->assertRedirect(route('staff.index'))
            ->assertSessionHas('success', 'Account created for Paolo Santos. Share the password with them in person.');

        $user = User::where('email', 'paolo@rydex.test')->sole();
        $this->assertSame(UserRole::Staff, $user->role);
        $this->assertTrue($user->is_active);

        auth()->logout();
        $this->post(route('login'), ['email' => 'paolo@rydex.test', 'password' => 'counter-2026'])
            ->assertRedirect(route('dashboard'));
    }

    public function test_new_account_details_are_validated(): void
    {
        $this->actingAs($this->admin)
            ->post(route('staff.store'), [
                'name' => '',
                'email' => 'MARISOL@rydex.test',
                'role' => 'owner',
                'password' => 'short',
                'password_confirmation' => 'different',
            ])
            ->assertSessionHasErrors([
                'name' => 'Enter the person\'s name.',
                'email' => 'Another account already uses this email.',
                'role' => 'Choose a role.',
                'password' => 'The password must be at least 8 characters.',
            ]);
    }

    // Edit and roles

    public function test_admin_changes_name_email_and_role(): void
    {
        $staff = User::factory()->staff()->create(['email' => 'paolo@rydex.test']);

        $this->actingAs($this->admin)
            ->put(route('staff.update', $staff), ['name' => 'Paolo R. Santos', 'email' => 'paolo@rydex.test', 'role' => 'admin'])
            ->assertRedirect(route('staff.index'))
            ->assertSessionHas('success', 'Changes saved for Paolo R. Santos.');

        $staff->refresh();
        $this->assertSame('Paolo R. Santos', $staff->name);
        $this->assertTrue($staff->isAdmin());
    }

    public function test_an_admin_cannot_demote_themselves(): void
    {
        User::factory()->admin()->create();

        $this->actingAs($this->admin)
            ->put(route('staff.update', $this->admin), ['name' => 'Marisol Dizon', 'email' => 'marisol@rydex.test', 'role' => 'staff'])
            ->assertSessionHas('error', 'You cannot change your own role. Ask another admin to do it.');

        $this->assertTrue($this->admin->refresh()->isAdmin());
    }

    public function test_another_admin_can_be_demoted_while_one_remains(): void
    {
        $other = User::factory()->admin()->create(['email' => 'boss2@rydex.test']);

        $this->actingAs($this->admin)
            ->put(route('staff.update', $other), ['name' => $other->name, 'email' => 'boss2@rydex.test', 'role' => 'staff'])
            ->assertSessionHas('success');

        $this->assertFalse($other->refresh()->isAdmin());
    }

    public function test_the_last_active_admin_cannot_be_demoted_or_deactivated(): void
    {
        $formerAdmin = User::factory()->admin()->inactive()->create();
        $service = app(StaffService::class);

        try {
            $service->update($this->admin, ['name' => 'Marisol Dizon', 'email' => 'marisol@rydex.test', 'role' => 'staff'], $formerAdmin);
            $this->fail('Demoting the last active admin should be refused.');
        } catch (BusinessRuleException $e) {
            $this->assertSame('Marisol Dizon is the only active admin. Make someone else an admin first.', $e->getMessage());
        }

        $this->expectExceptionMessage('Marisol Dizon is the only active admin, so the account cannot be deactivated.');
        $service->deactivate($this->admin, $formerAdmin);
    }

    // Activation

    public function test_admin_deactivates_and_reactivates_an_account(): void
    {
        $staff = User::factory()->staff()->create(['name' => 'Paolo Santos']);

        $this->actingAs($this->admin)
            ->post(route('staff.deactivate', $staff))
            ->assertSessionHas('success', 'Paolo Santos can no longer sign in.');
        $this->assertFalse($staff->refresh()->is_active);

        $this->post(route('staff.reactivate', $staff))
            ->assertSessionHas('success', 'Paolo Santos can sign in again.');
        $this->assertTrue($staff->refresh()->is_active);
    }

    public function test_an_admin_cannot_deactivate_themselves(): void
    {
        User::factory()->admin()->create();

        $this->actingAs($this->admin)
            ->post(route('staff.deactivate', $this->admin))
            ->assertSessionHas('error', 'You cannot deactivate your own account.');

        $this->assertTrue($this->admin->refresh()->is_active);
    }

    public function test_a_deactivated_person_is_signed_out_on_their_next_request(): void
    {
        $staff = User::factory()->staff()->create();
        app(StaffService::class)->deactivate($staff, $this->admin);

        // A real next request loads the user from the database, so use the stored record.
        $this->actingAs($staff->fresh())->get(route('dashboard'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    // Password

    public function test_admin_sets_a_new_password(): void
    {
        $staff = User::factory()->staff()->create(['email' => 'paolo@rydex.test', 'name' => 'Paolo Santos']);

        $this->actingAs($this->admin)
            ->post(route('staff.password', $staff), ['password' => 'new-pass-2026', 'password_confirmation' => 'new-pass-2026'])
            ->assertSessionHas('success', 'New password set for Paolo Santos.');

        $this->assertTrue(Hash::check('new-pass-2026', $staff->refresh()->password));
    }

    public function test_new_password_must_be_confirmed(): void
    {
        $staff = User::factory()->staff()->create();

        $this->actingAs($this->admin)
            ->post(route('staff.password', $staff), ['password' => 'new-pass-2026', 'password_confirmation' => 'typo'])
            ->assertSessionHasErrors(['password' => 'The two passwords do not match.']);
    }
}
