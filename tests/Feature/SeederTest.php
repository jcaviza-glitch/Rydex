<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\StaffSeeder;
use Illuminate\Database\Seeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Tests\TestCase;

class SeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_seed_creates_an_admin_and_a_staff_account(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::where('email', 'admin@rydex.test')->firstOrFail();
        $staff = User::where('email', 'staff@rydex.test')->firstOrFail();

        $this->assertSame(UserRole::Admin, $admin->role);
        $this->assertSame(UserRole::Staff, $staff->role);
        $this->assertTrue($admin->is_active && $staff->is_active);
        $this->assertTrue(Hash::check('password', $admin->password));
    }

    public function test_seeding_twice_does_not_duplicate_accounts(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(2, User::count());
    }

    public function test_database_seeder_skips_demo_data_in_production(): void
    {
        $this->app['env'] = 'production';

        $this->runSeeder(DatabaseSeeder::class);

        $this->assertSame(0, User::count());
    }

    public function test_staff_seeder_refuses_to_run_in_production(): void
    {
        $this->app['env'] = 'production';

        $this->expectException(RuntimeException::class);

        $this->runSeeder(StaffSeeder::class);
    }

    /**
     * Runs a seeder class directly; `db:seed` would stop to ask for confirmation in production.
     *
     * @param  class-string<Seeder>  $class
     */
    private function runSeeder(string $class): void
    {
        $this->app->make($class)->setContainer($this->app)->__invoke();
    }
}
